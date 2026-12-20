<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentVerificationStatus;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

#[Group('SYM-11')]
class PaymentTest extends TestCase
{
    use DatabaseTransactions;

    protected User $buyer;

    protected User $seller;

    protected Company $buyerCompany;

    protected Company $sellerCompany;

    protected PurchaseOrder $purchaseOrder;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->buyerCompany = Company::factory()->buyer()->create();
        $this->sellerCompany = Company::factory()->seller()->create();

        $this->buyer = User::factory()->buyer($this->buyerCompany)->create();
        $this->seller = User::factory()->seller($this->sellerCompany)->create();

        $contract = RfqContract::factory()->create([
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->purchaseOrder = PurchaseOrder::factory()->create([
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'status' => OrderStatus::INVOICED,
        ]);

        $this->invoice = Invoice::factory()->create([
            'purchase_orders_id_purchase_order' => $this->purchaseOrder->id_purchase_order,
            'total' => 15000000.00,
            'status' => 'TERBIT',
        ]);
    }

    /**
     * AC 1: Buyer dapat mengakses formulir unggah bukti pembayaran.
     */
    public function test_buyer_dapat_melihat_halaman_unggah_bukti_pembayaran(): void
    {
        $response = $this->actingAs($this->buyer)
            ->get(route('buyer.invoices.pay', $this->invoice));

        $response->assertOk()
            ->assertSee('Unggah Bukti Pembayaran')
            ->assertSee($this->invoice->nomor);
    }

    public function test_gagal_menyimpan_bukti_mengembalikan_buyer_ke_form_tanpa_payment(): void
    {
        $disk = Mockery::mock();
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);
        $disk->shouldReceive('putFileAs')->once()->andReturnFalse();
        $disk->shouldReceive('delete')->once()->andReturnFalse();

        $this->actingAs($this->buyer)
            ->from(route('buyer.invoices.pay', $this->invoice))
            ->post(route('buyer.invoices.store', $this->invoice), [
                'tgl_transfer' => now()->toDateString(),
                'nominal' => 15000000,
                'bank_asal' => 'BCA',
                'nomor_rekening_asal' => '1234567890',
                'nama_rekening_asal' => 'PT Pembeli Sukses',
                'bukti' => UploadedFile::fake()->create('bukti.jpg', 200, 'image/jpeg'),
            ])
            ->assertRedirectBack()
            ->assertSessionHasErrors(['bukti' => 'Bukti transfer gagal disimpan di server. Pilih ulang berkas dan coba lagi. Jika masih gagal, hubungi admin.']);

        $this->assertSame(0, $this->invoice->payments()->count());
    }

    /**
     * AC 1 & AC 2: Buyer dapat mengunggah bukti transfer yang valid dengan nominal sesuai.
     */
    public function test_buyer_dapat_mengunggah_bukti_transfer_dengan_data_valid(): void
    {
        $file = UploadedFile::fake()->create('bukti_transfer.jpg', 200, 'image/jpeg');

        $payload = [
            'tgl_transfer' => now()->toDateString(),
            'nominal' => 15000000.00,
            'bank_asal' => 'BCA',
            'nomor_rekening_asal' => '1234567890',
            'nama_rekening_asal' => 'PT Pembeli Sukses',
            'bukti' => $file,
        ];

        $response = $this->actingAs($this->buyer)
            ->post(route('buyer.invoices.store', $this->invoice), $payload);

        $response->assertRedirect(route('buyer.invoices.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('payments', [
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'nominal' => 15000000.00,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU->value,
        ]);

        $payment = Payment::where('invoices_id_invoice', $this->invoice->id_invoice)->first();
        $this->assertNotNull($payment);
        $this->assertNotNull($payment->bukti_url);
        Storage::disk('local')->assertExists($payment->bukti_url);
        $this->assertSame(1, $this->invoice->payments()->count());
        $this->assertSame([$payment->bukti_url], Storage::disk('local')->allFiles('payments'));

        // Notifikasi ke Seller tercatat
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->seller->id_user,
            'jenis' => 'pembayaran.diunggah',
        ]);
    }

    public function test_bukti_parsial_dihapus_saat_adapter_melempar_runtime_exception(): void
    {
        $disk = Storage::disk('local');
        $adapter = Mockery::mock($disk);
        Storage::shouldReceive('disk')->with('local')->andReturn($adapter);
        $failure = new RuntimeException('Penulisan bukti terputus.');
        $adapter->shouldReceive('putFileAs')->once()->andReturnUsing(
            function (string $directory, UploadedFile $file, string $filename) use ($disk, $failure): never {
                $path = $directory.'/'.$filename;
                $this->assertTrue($disk->put($path, 'parsial'));
                $disk->assertExists($path);

                throw $failure;
            }
        );

        try {
            app(PaymentService::class)->createPayment(
                $this->invoice,
                ['tgl_transfer' => now()->toDateString(), 'nominal' => 15000000],
                UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
                $this->buyer,
            );
            $this->fail('Penulisan seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertSame(0, $this->invoice->payments()->count());
        $this->assertSame([], $disk->allFiles('payments'));
    }

    public function test_file_dihapus_saat_transaksi_unggah_gagal_setelah_file_dan_record_dibuat(): void
    {
        $failure = new RuntimeException('Kegagalan notifikasi sebelum commit.');
        $notification = $this->mock(NotificationService::class);
        $notification->shouldReceive('send')->once()->andReturnUsing(function () use ($failure): never {
            $payment = $this->invoice->payments()->sole();
            Storage::disk('local')->assertExists($payment->bukti_url);

            throw $failure;
        });

        try {
            app(PaymentService::class)->createPayment(
                $this->invoice,
                ['tgl_transfer' => now()->toDateString(), 'nominal' => 15000000],
                UploadedFile::fake()->create('bukti_gagal.jpg', 100, 'image/jpeg'),
                $this->buyer,
            );
            $this->fail('Transaksi seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertSame([], Storage::disk('local')->allFiles('payments'));
        $this->assertSame(0, $this->invoice->payments()->count());
        $this->assertSame('TERBIT', $this->invoice->refresh()->status);
        $this->assertSame(OrderStatus::INVOICED, $this->purchaseOrder->refresh()->status);
    }

    public function test_retry_unggah_hanya_menyisakan_file_dari_percobaan_yang_berhasil(): void
    {
        $manager = DB::getFacadeRoot();
        $connection = DB::connection();
        $firstPath = null;
        $failure = new RuntimeException('Simulasi kegagalan tepat sebelum commit.');

        // Test memakai transaksi induk. Simulasikan retry Laravel dengan dua transaksi
        // nyata di dalamnya, dan paksa rollback pertama setelah callback selesai.
        $database = Mockery::mock($manager);
        $database->shouldReceive('transaction')->once()->andReturnUsing(
            function (callable $callback, int $attempts) use ($connection, $failure, &$firstPath): Payment {
                $this->assertSame(3, $attempts);

                try {
                    $connection->transaction(function () use ($callback, $failure, &$firstPath): never {
                        $firstPayment = $callback();
                        $firstPath = $firstPayment->bukti_url;
                        Storage::disk('local')->assertExists($firstPath);

                        throw $failure;
                    });
                } catch (RuntimeException $exception) {
                    $this->assertSame($failure, $exception);
                }

                $this->assertSame(0, $this->invoice->payments()->count());

                return $connection->transaction($callback);
            }
        );

        DB::swap($database);
        try {
            $payment = app(PaymentService::class)->createPayment(
                $this->invoice,
                ['tgl_transfer' => now()->toDateString(), 'nominal' => 15000000],
                UploadedFile::fake()->create('bukti_retry.jpg', 100, 'image/jpeg'),
                $this->buyer,
            );
        } finally {
            DB::swap($manager);
        }

        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertMissing($firstPath);
        $this->assertSame($payment->getKey(), $this->invoice->payments()->sole()->getKey());
        Storage::disk('local')->assertExists($payment->bukti_url);
        $this->assertSame([$payment->bukti_url], Storage::disk('local')->allFiles('payments'));
    }

    /**
     * AC 2: Nominal transfer wajib sama persis dengan total tagihan invoice.
     */
    public function test_unggah_bukti_ditolak_jika_nominal_tidak_sama_dengan_invoice(): void
    {
        $file = UploadedFile::fake()->create('bukti_transfer.png', 150, 'image/png');

        $payload = [
            'tgl_transfer' => now()->toDateString(),
            'nominal' => 10000000.00, // Berbeda dari total invoice (15.000.000)
            'bank_asal' => 'Mandiri',
            'nomor_rekening_asal' => '9876543210',
            'nama_rekening_asal' => 'PT Pembeli Sukses',
            'bukti' => $file,
        ];

        $response = $this->actingAs($this->buyer)
            ->post(route('buyer.invoices.store', $this->invoice), $payload);

        $response->assertSessionHasErrors('nominal');
        $this->assertDatabaseMissing('payments', [
            'invoices_id_invoice' => $this->invoice->id_invoice,
        ]);
    }

    /**
     * AC 2: Bukti transfer harus berupa format PDF/JPG/PNG.
     */
    public function test_unggah_bukti_ditolak_jika_format_file_bukan_gambar_atau_pdf(): void
    {
        $file = UploadedFile::fake()->create('dokumen.txt', 50, 'text/plain');

        $payload = [
            'tgl_transfer' => now()->toDateString(),
            'nominal' => 15000000.00,
            'bank_asal' => 'BNI',
            'nomor_rekening_asal' => '5555666677',
            'nama_rekening_asal' => 'PT Pembeli Sukses',
            'bukti' => $file,
        ];

        $response = $this->actingAs($this->buyer)
            ->post(route('buyer.invoices.store', $this->invoice), $payload);

        $response->assertSessionHasErrors('bukti');
    }

    /**
     * AC 3: Buyer dapat mengganti bukti transfer yang masih berstatus MENUNGGU atau DITOLAK.
     */
    public function test_buyer_dapat_mengganti_bukti_sebelum_diverifikasi_valid(): void
    {
        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $this->assertTrue($this->buyer->can('update', $payment));

        // Tetapi jika sudah VALID, tidak dapat diubah
        $payment->status_verifikasi = PaymentVerificationStatus::VALID;
        $payment->save();

        $this->assertFalse($this->buyer->can('update', $payment));
        $this->assertFalse($this->buyer->can('create', [Payment::class, $this->invoice]));
    }

    /**
     * AC 4: Seller dapat melihat antrean dan detail verifikasi pembayaran.
     */
    public function test_seller_dapat_melihat_antrean_dan_halaman_verifikasi_pembayaran(): void
    {
        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'nominal' => 15000000.00,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $response = $this->actingAs($this->seller)
            ->get(route('seller.payments.verify', $payment));

        $response->assertOk()
            ->assertSee('Verifikasi Bukti Pembayaran')
            ->assertSee($this->invoice->nomor)
            ->assertSee('Komparasi Nominal');
    }

    /**
     * AC 5: Seller memverifikasi VALID, status invoice dan purchase order menjadi DIBAYAR.
     */
    public function test_seller_dapat_memverifikasi_valid_dan_status_order_berubah_menjadi_dibayar(): void
    {
        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'nominal' => 15000000.00,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $response = $this->actingAs($this->seller)
            ->post(route('seller.payments.processVerify', $payment), [
                'status' => 'VALID',
            ]);

        $response->assertRedirect(route('seller.invoices.index'))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertEquals(PaymentVerificationStatus::VALID, $payment->status_verifikasi);

        $this->invoice->refresh();
        $this->assertEquals('DIBAYAR', $this->invoice->status);

        $this->purchaseOrder->refresh();
        $this->assertSame(OrderStatus::DIBAYAR, $this->purchaseOrder->status);

        // Riwayat status order tercatat
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $this->purchaseOrder->id_purchase_order,
            'ke' => 'DIBAYAR',
        ]);

        // Notifikasi ke Buyer tercatat
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->buyer->id_user,
            'jenis' => 'pembayaran.diverifikasi',
        ]);
    }

    /**
     * AC 6: Seller dapat menolak pembayaran dengan alasan penolakan.
     */
    public function test_seller_dapat_menolak_pembayaran_dengan_alasan(): void
    {
        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $response = $this->actingAs($this->seller)
            ->post(route('seller.payments.processVerify', $payment), [
                'status' => 'DITOLAK',
                'alasan_tolak' => 'Bukti mutasi bank tidak sesuai dan nama pengirim berbeda.',
            ]);

        $response->assertRedirect(route('seller.invoices.index'))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertEquals(PaymentVerificationStatus::DITOLAK, $payment->status_verifikasi);
        $this->assertEquals('Bukti mutasi bank tidak sesuai dan nama pengirim berbeda.', $payment->alasan_tolak);

        // Order PO tetap INVOICED
        $this->purchaseOrder->refresh();
        $this->assertSame(OrderStatus::INVOICED, $this->purchaseOrder->status);

        // Notifikasi penolakan ke Buyer
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->buyer->id_user,
            'jenis' => 'pembayaran.ditolak',
        ]);
    }

    /**
     * AC 6: Penolakan gagal jika alasan tolak tidak diisi.
     */
    public function test_penolakan_pembayaran_gagal_jika_alasan_tolak_kosong(): void
    {
        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $response = $this->actingAs($this->seller)
            ->post(route('seller.payments.processVerify', $payment), [
                'status' => 'DITOLAK',
                'alasan_tolak' => '',
            ]);

        $response->assertSessionHasErrors('alasan_tolak');
    }

    /**
     * AC 7: Buyer perusahaan lain tidak boleh mengakses formulir bayar invoice milik pihak lain (403).
     */
    public function test_buyer_perusahaan_lain_tidak_boleh_unggah_bukti_ke_invoice_pihak_lain(): void
    {
        $otherBuyerCompany = Company::factory()->buyer()->create();
        $otherBuyer = User::factory()->buyer($otherBuyerCompany)->create();

        $response = $this->actingAs($otherBuyer)
            ->get(route('buyer.invoices.pay', $this->invoice));

        $response->assertForbidden();
    }

    /**
     * AC 7: Seller perusahaan lain tidak boleh memverifikasi pembayaran pihak lain (403).
     */
    public function test_seller_perusahaan_lain_tidak_boleh_verifikasi_pembayaran_pihak_lain(): void
    {
        $otherSellerCompany = Company::factory()->seller()->create();
        $otherSeller = User::factory()->seller($otherSellerCompany)->create();

        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $response = $this->actingAs($otherSeller)
            ->get(route('seller.payments.verify', $payment));

        $response->assertForbidden();

        $responseAction = $this->actingAs($otherSeller)
            ->post(route('seller.payments.processVerify', $payment), [
                'status' => 'VALID',
            ]);

        $responseAction->assertForbidden();
    }

    /**
     * AC 7: Akses pratinjau/unduh berkas bukti transfer dilindungi policy.
     */
    public function test_pengguna_tanpa_hak_akses_tidak_bisa_unduh_berkas_bukti_transfer(): void
    {
        $fakeFile = UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg');
        $path = Storage::disk('local')->putFile('payments', $fakeFile);

        $payment = Payment::factory()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'bukti_url' => $path,
            'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
        ]);

        $unauthorizedUser = User::factory()->inspector()->create();

        // Inspector tidak berhak melihat bukti transfer pembayaran
        $response = $this->actingAs($unauthorizedUser)
            ->get(route('payments.proof', $payment));

        $response->assertForbidden();

        // Pihak Buyer pemilik order BERHAK melihat
        $responseBuyer = $this->actingAs($this->buyer)
            ->get(route('payments.proof', $payment));

        $responseBuyer->assertOk();

        // Pihak Seller pemilik order BERHAK melihat
        $responseSeller = $this->actingAs($this->seller)
            ->get(route('payments.proof', $payment));

        $responseSeller->assertOk();
    }

    /**
     * Regresi SYM-10/SYM-11: Unggah bukti pembayaran ditolak bila invoice sudah VOID (jalur HTTP & Service).
     */
    public function test_unggah_bukti_ditolak_bila_invoice_sudah_void_dan_berkas_tidak_disimpan(): void
    {
        $staleInvoice = clone $this->invoice;

        $this->invoice->status = 'VOID';
        $this->invoice->save();

        $file = UploadedFile::fake()->create('bukti_void.jpg', 150, 'image/jpeg');

        $payload = [
            'tgl_transfer' => now()->toDateString(),
            'nominal' => 15000000.00,
            'bank_asal' => 'BCA',
            'nomor_rekening_asal' => '1234567890',
            'nama_rekening_asal' => 'PT Pembeli Sukses',
            'bukti' => $file,
        ];

        // Jalur HTTP ditolak oleh Policy sebelum menyentuh storage
        $this->actingAs($this->buyer)
            ->get(route('buyer.invoices.pay', $this->invoice))
            ->assertForbidden();

        $this->actingAs($this->buyer)
            ->post(route('buyer.invoices.store', $this->invoice), $payload)
            ->assertForbidden();

        $this->assertSame([], Storage::disk('local')->allFiles('payments'));
        $this->assertDatabaseMissing('payments', [
            'invoices_id_invoice' => $this->invoice->id_invoice,
        ]);

        // Jalur Service (simulasi race condition: objek invoice masih TERBIT di memori, tetapi DB sudah VOID)
        try {
            app(PaymentService::class)->createPayment($staleInvoice, $payload, $file, $this->buyer);
            $this->fail('Seharusnya melempar ValidationException saat invoice di DB sudah VOID.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('invoice', $e->errors());
        }

        $this->assertSame([], Storage::disk('local')->allFiles('payments'));
        $this->assertDatabaseMissing('payments', [
            'invoices_id_invoice' => $this->invoice->id_invoice,
        ]);
    }

    /**
     * Regresi SYM-10/SYM-11: Verifikasi bukti pembayaran ditolak bila invoice sudah VOID (jalur HTTP & Service).
     */
    public function test_verifikasi_bukti_ditolak_bila_invoice_sudah_void(): void
    {
        $payment = Payment::factory()->menunggu()->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'nominal' => 15000000.00,
        ]);

        // Muat relasi awal di memori sebelum invoice di-VOID pada DB
        $stalePayment = Payment::with('invoice')->findOrFail($payment->id_payment);

        $this->invoice->status = 'VOID';
        $this->invoice->save();

        // Jalur HTTP ditolak oleh Policy
        $this->actingAs($this->seller)
            ->get(route('seller.payments.verify', $payment->refresh()))
            ->assertForbidden();

        $this->actingAs($this->seller)
            ->post(route('seller.payments.processVerify', $payment), ['status' => 'VALID'])
            ->assertForbidden();

        // Jalur Service (simulasi race condition dengan void di DB)
        try {
            app(PaymentService::class)->verifyPayment($stalePayment, 'VALID', null, $this->seller);
            $this->fail('Seharusnya melempar ValidationException saat invoice di DB sudah VOID.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('invoice', $e->errors());
        }

        $payment->refresh();
        $this->invoice->refresh();
        $this->purchaseOrder->refresh();

        $this->assertEquals(PaymentVerificationStatus::MENUNGGU, $payment->status_verifikasi);
        $this->assertEquals('VOID', $this->invoice->status);
        $this->assertSame(OrderStatus::INVOICED, $this->purchaseOrder->status);
        $this->assertDatabaseMissing('order_status_history', [
            'purchase_orders_id_purchase_order' => $this->purchaseOrder->id_purchase_order,
            'ke' => 'DIBAYAR',
        ]);
    }

    /**
     * Regresi SYM-11: Verifikasi melalui service ditolak bila status bukti tidak lagi MENUNGGU.
     */
    public function test_verifikasi_melalui_service_ditolak_bila_bukti_tidak_lagi_menunggu(): void
    {
        $payment = Payment::factory()->ditolak('Buram')->create([
            'invoices_id_invoice' => $this->invoice->id_invoice,
            'nominal' => 15000000.00,
        ]);

        try {
            app(PaymentService::class)->verifyPayment($payment, 'VALID', null, $this->seller);
            $this->fail('Seharusnya melempar ValidationException saat status bukti bukan MENUNGGU.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $payment->refresh();
        $this->invoice->refresh();
        $this->purchaseOrder->refresh();

        $this->assertEquals(PaymentVerificationStatus::DITOLAK, $payment->status_verifikasi);
        $this->assertEquals('TERBIT', $this->invoice->status);
        $this->assertSame(OrderStatus::INVOICED, $this->purchaseOrder->status);
    }
}
