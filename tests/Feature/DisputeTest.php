<?php

namespace Tests\Feature;

use App\Enums\AdjustmentStatus;
use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use App\Enums\OrderStatus;
use App\Enums\ToleranceStatus;
use App\Models\Company;
use App\Models\Dispute;
use App\Models\GoodsReceipt;
use App\Models\ImpactFactor;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\ShipmentManifest;
use App\Models\User;
use App\Services\Dispute\DisputeService;
use App\Services\ImpactFactor\ImpactFactorService;
use App\Services\OrderStateMachine;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** PBI-13 (SYM-17): Sengketa & Klaim Ketidaksesuaian. */
#[Group('SYM-17')]
class DisputeTest extends TestCase
{
    use DatabaseTransactions;

    private Company $sellerCompany;

    private Company $buyerCompany;

    private User $seller;

    private User $buyer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sellerCompany = Company::factory()->seller()->create();
        $this->buyerCompany = Company::factory()->buyer()->create();
        $this->seller = User::factory()->seller($this->sellerCompany)->create();
        $this->buyer = User::factory()->buyer($this->buyerCompany)->create();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $poOverrides
     */
    private function createOrder(array $poOverrides = [], float $listingStokKg = 3000.00, ?int $categoryId = null): PurchaseOrder
    {
        $listingAttributes = [
            'companies_id_company' => $this->sellerCompany->id_company,
            'volume_kg' => '5000.00',
            'stok_kg' => number_format($listingStokKg, 2, '.', ''),
        ];
        if ($categoryId !== null) {
            $listingAttributes['categories_id_categories'] = $categoryId;
        }

        $listing = Listing::factory()->create($listingAttributes);

        $rfq = RfqContract::factory()->disepakati(2000.0, 5000.0)->create([
            'listings_id_listings' => $listing->id_listings,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        return PurchaseOrder::factory()->create([
            'rfq_contracts_id_rfq_contract' => $rfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'volume_kg' => '2000.00',
            'harga_per_kg' => '5000.00',
            'toleransi_persen' => '5.00',
            'status' => OrderStatus::DITERIMA,
            ...$poOverrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $receiptOverrides
     */
    private function attachReceipt(PurchaseOrder $order, array $receiptOverrides = []): GoodsReceipt
    {
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
        ]);

        return GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'waktu' => now()->subDay(),
            ...$receiptOverrides,
        ]);
    }

    public function test_buyer_dapat_membuka_tiket_sengketa_manual_dengan_bukti_pdf(): void
    {
        Storage::fake(DisputeService::DISK);
        $order = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $this->attachReceipt($order);
        $file = UploadedFile::fake()->create('bukti-klaim.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->buyer)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'jenis' => DisputeType::MUTU->value,
            'deskripsi' => 'Terdapat kontaminasi plastik PVC pada 3 karung.',
            'bukti' => $file,
        ]);

        $dispute = Dispute::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->firstOrFail();

        $response->assertRedirect(route('disputes.show', $dispute));

        $this->assertSame(DisputeType::MUTU, $dispute->jenis);
        $this->assertSame(DisputeStatus::DIBUKA, $dispute->status);
        $this->assertSame($this->buyerCompany->id_company, $dispute->companies_id_company);
        $this->assertNotNull($dispute->bukti_url);
        Storage::disk(DisputeService::DISK)->assertExists($dispute->bukti_url);

        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'dari' => OrderStatus::DITERIMA->value,
            'ke' => OrderStatus::SENGKETA->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->seller->id_user,
            'jenis' => 'DISPUTE_OPENED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->admin->id_user,
            'jenis' => 'DISPUTE_OPENED',
        ]);

        $download = $this->actingAs($this->seller)
            ->get(route('disputes.evidence', $dispute))
            ->assertOk();

        $download->assertHeader('content-disposition');
        $this->assertStringContainsString($dispute->evidenceFileName(), (string) $download->headers->get('content-disposition'));
        $this->assertSame(
            Storage::disk(DisputeService::DISK)->get($dispute->bukti_url),
            $download->streamedContent(),
        );
    }

    public function test_klaim_pada_po_selesai_diizinkan_dalam_3_hari_dan_ditolak_jika_lewat(): void
    {
        $orderRecent = $this->createOrder(['status' => OrderStatus::SELESAI]);
        $shipmentRecent = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $orderRecent->id_purchase_order,
        ]);
        GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipmentRecent->id_shipment_manifest,
            'waktu' => now()->subDays(2),
        ]);

        $this->actingAs($this->buyer)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $orderRecent->id_purchase_order,
            'jenis' => DisputeType::LAINNYA->value,
            'deskripsi' => 'Selisih timbang ulang di gudang pasca penerimaan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('disputes', [
            'purchase_orders_id_purchase_order' => $orderRecent->id_purchase_order,
            'status' => DisputeStatus::DIBUKA->value,
        ]);
        $this->assertSame(OrderStatus::SELESAI, $orderRecent->fresh()->status);

        $orderExpired = $this->createOrder(['status' => OrderStatus::SELESAI]);
        $shipmentExpired = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $orderExpired->id_purchase_order,
        ]);
        GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipmentExpired->id_shipment_manifest,
            'waktu' => now()->subDays(4),
        ]);

        $this->actingAs($this->buyer)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $orderExpired->id_purchase_order,
            'jenis' => DisputeType::MUTU->value,
            'deskripsi' => 'Klaim melewati batas 3 hari.',
        ])->assertSessionHasErrors('purchase_orders_id_purchase_order');
    }

    public function test_tidak_boleh_ada_dua_tiket_aktif_pada_po_yang_sama(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->actingAs($this->seller)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'jenis' => DisputeType::LAINNYA->value,
            'deskripsi' => 'Mencoba buka tiket ganda.',
        ])->assertSessionHasErrors('purchase_orders_id_purchase_order');
    }

    public function test_pihak_lawan_dapat_menanggapi_tiket_dan_status_berubah_ke_diproses(): void
    {
        Storage::fake(DisputeService::DISK);
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->actingAs($this->buyer)->post(route('disputes.respond', $dispute), [
            'tanggapan' => 'Pelapor tidak boleh menanggapi tiket sendiri.',
        ])->assertForbidden();

        $responseFile = UploadedFile::fake()->create('nota-timbang-seller.pdf', 80, 'application/pdf');
        $this->actingAs($this->seller)->post(route('disputes.respond', $dispute), [
            'tanggapan' => 'Kami lampirkan hasil timbang ulang sebelum armada berangkat.',
            'bukti' => $responseFile,
        ])->assertRedirect(route('disputes.show', $dispute));

        $dispute->refresh();
        $this->assertSame(DisputeStatus::DIPROSES, $dispute->status);
        $this->assertTrue($dispute->hasResponse());

        $auditId = (int) DB::table('audit_logs')
            ->where('auditable_type', 'disputes')
            ->where('auditable_id', $dispute->id_dispute)
            ->where('aksi', 'dispute.responded')
            ->value('id_audit_log');

        $this->assertGreaterThan(0, $auditId);
        $this->actingAs($this->buyer)
            ->get(route('disputes.response-evidence', [$dispute, $auditId]))
            ->assertOk();
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->buyer->id_user,
            'jenis' => 'DISPUTE_RESPONDED',
        ]);
    }

    public function test_pelapor_dapat_menarik_tiket_sebelum_ditanggapi_dan_ditolak_setelah_ditanggapi(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $this->attachReceipt($order);

        $this->actingAs($this->seller)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'jenis' => DisputeType::LAINNYA->value,
            'deskripsi' => 'Selisih waktu bongkar.',
        ])->assertRedirect();

        $dispute = Dispute::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->firstOrFail();
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);

        $this->actingAs($this->seller)->delete(route('disputes.withdraw', $dispute))
            ->assertRedirect(route('disputes.show', $dispute));

        $this->assertSame(DisputeStatus::DITARIK, $dispute->fresh()->status);
        $this->assertSame(OrderStatus::SELESAI, $order->fresh()->status);

        // Tiket yang sudah ditanggapi pihak lawan tidak boleh ditarik.
        $orderResponded = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $this->attachReceipt($orderResponded);
        $disputeResponded = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $orderResponded->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->actingAs($this->seller)->post(route('disputes.respond', $disputeResponded), [
            'tanggapan' => 'Sudah kami tanggapi.',
        ])->assertRedirect();

        $this->actingAs($this->buyer)->delete(route('disputes.withdraw', $disputeResponded))
            ->assertForbidden();
    }

    public function test_penarikan_tiket_pada_po_selesai_menjaga_status_po_selesai(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SELESAI]);
        $this->attachReceipt($order);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'jenis' => DisputeType::MUTU,
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->actingAs($this->buyer)->delete(route('disputes.withdraw', $dispute))
            ->assertRedirect(route('disputes.show', $dispute));

        $this->assertSame(DisputeStatus::DITARIK, $dispute->fresh()->status);
        $this->assertSame(OrderStatus::SELESAI, $order->fresh()->status);
    }

    public function test_admin_memutus_penyesuaian_harga_dan_pembatalan_transaksi_mengembalikan_stok(): void
    {
        // A. Penyesuaian harga
        $orderAdj = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $shipmentAdj = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $orderAdj->id_purchase_order,
        ]);
        $receiptAdj = GoodsReceipt::factory()->diLuarToleransi()->create([
            'shipments_manifests_id_shipment_manifest' => $shipmentAdj->id_shipment_manifest,
        ]);
        $disputeAdj = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $orderAdj->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->admin)->post(route('disputes.resolve', $disputeAdj), [
            'keputusan' => DisputeService::DECISION_ADJUSTMENT,
            'nilai_penyesuaian_rp' => '350000.00',
            'dasar_putusan' => 'Pengurangan tagihan sesuai selisih tonase terverifikasi.',
        ])->assertRedirect(route('disputes.show', $disputeAdj));

        $disputeAdj->refresh();
        $receiptAdj->refresh();
        $this->assertSame(DisputeStatus::SELESAI, $disputeAdj->status);
        $this->assertStringContainsString('Penyesuaian harga', (string) $disputeAdj->putusan);
        $this->assertSame(OrderStatus::SELESAI, $orderAdj->fresh()->status);
        $this->assertSame(AdjustmentStatus::SELESAI, $receiptAdj->status_penyesuaian);
        $this->assertSame('350000.00', $receiptAdj->nilai_penyesuaian_rp);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->buyer->id_user,
            'jenis' => 'DISPUTE_RESOLVED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->seller->id_user,
            'jenis' => 'DISPUTE_RESOLVED',
        ]);

        // B. Pembatalan transaksi mengembalikan stok listing
        $orderCancel = $this->createOrder(['status' => OrderStatus::SENGKETA, 'volume_kg' => '2000.00'], 3000.00);
        $disputeCancel = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $orderCancel->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->admin)->post(route('disputes.resolve', $disputeCancel), [
            'keputusan' => DisputeService::DECISION_CANCELLATION,
            'dasar_putusan' => 'Material tidak sesuai spesifikasi dan transaksi dibatalkan.',
        ])->assertRedirect(route('disputes.show', $disputeCancel));

        $this->assertSame(DisputeStatus::SELESAI, $disputeCancel->fresh()->status);
        $this->assertSame(OrderStatus::DIBATALKAN, $orderCancel->fresh()->status);
        $listing = $orderCancel->rfqContract->listing->fresh();
        $this->assertSame('5000.00', $listing->stok_kg);

        // C. Order yang sudah Selesai tidak boleh diputus Pembatalan transaksi
        $orderCompleted = $this->createOrder(['status' => OrderStatus::SELESAI]);
        $disputeCompleted = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $orderCompleted->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->admin)->post(route('disputes.resolve', $disputeCompleted), [
            'keputusan' => DisputeService::DECISION_CANCELLATION,
            'dasar_putusan' => 'Mencoba batalkan order selesai.',
        ])->assertSessionHasErrors('keputusan');
    }

    public function test_isolasi_perusahaan_dan_otorisasi_peran(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $otherBuyer = User::factory()->buyer()->create();
        $otherSeller = User::factory()->seller()->create();
        $inspector = User::factory()->inspector()->create();

        $this->actingAs($this->buyer)->get(route('disputes.index'))->assertOk();
        $this->actingAs($this->seller)->get(route('disputes.show', $dispute))->assertOk();
        $this->actingAs($this->admin)->get(route('disputes.show', $dispute))->assertOk();

        $this->actingAs($otherBuyer)->get(route('disputes.show', $dispute))->assertForbidden();
        $this->actingAs($otherSeller)->post(route('disputes.respond', $dispute), [
            'tanggapan' => 'Tidak berhak.',
        ])->assertForbidden();
        $this->actingAs($inspector)->get(route('disputes.index'))->assertForbidden();

        $this->actingAs($this->buyer)->post(route('disputes.resolve', $dispute), [
            'keputusan' => DisputeService::DECISION_ADJUSTMENT,
            'nilai_penyesuaian_rp' => '100000',
            'dasar_putusan' => 'Bukan admin.',
        ])->assertForbidden();

        $this->actingAs($this->admin)->get(route('disputes.create'))->assertForbidden();
    }

    public function test_halaman_sengketa_memakai_kaca_dan_validasi_form_gagal(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->admin)->get(route('disputes.index'))
            ->assertOk()
            ->assertSee('dash-kaca', false)
            ->assertSee('kaca-backdrop', false)
            ->assertSee($dispute->formattedNumber());

        $this->actingAs($this->buyer)->post(route('disputes.store'), [])
            ->assertSessionHasErrors(['purchase_orders_id_purchase_order', 'jenis', 'deskripsi']);

        $this->assertSame(ToleranceStatus::DALAM->value, 'DALAM');
    }

    public function test_po_sebelum_penerimaan_tidak_muncul_di_form_dan_ditolak_server(): void
    {
        $orderPaid = $this->createOrder(['status' => OrderStatus::DIBAYAR]);
        $orderConfirmed = $this->createOrder(['status' => OrderStatus::DIKONFIRMASI]);
        $orderShipped = $this->createOrder(['status' => OrderStatus::DALAM_PENGIRIMAN]);
        $orderReceivedNoReceipt = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $orderEligible = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $this->attachReceipt($orderEligible);

        $this->actingAs($this->buyer)->get(route('disputes.create'))
            ->assertOk()
            ->assertSee($orderEligible->formattedNumber())
            ->assertDontSee($orderPaid->formattedNumber())
            ->assertDontSee($orderConfirmed->formattedNumber())
            ->assertDontSee($orderShipped->formattedNumber())
            ->assertDontSee($orderReceivedNoReceipt->formattedNumber());

        foreach ([$orderPaid, $orderShipped, $orderReceivedNoReceipt] as $ineligible) {
            $originalStatus = $ineligible->status;

            $this->actingAs($this->buyer)->post(route('disputes.store'), [
                'purchase_orders_id_purchase_order' => $ineligible->id_purchase_order,
                'jenis' => DisputeType::MUTU->value,
                'deskripsi' => 'Mencoba klaim sebelum barang diterima tercatat.',
            ])->assertSessionHasErrors('purchase_orders_id_purchase_order');

            $this->assertSame($originalStatus, $ineligible->fresh()->status);
            $this->assertDatabaseMissing('disputes', [
                'purchase_orders_id_purchase_order' => $ineligible->id_purchase_order,
            ]);
            $this->assertDatabaseMissing('order_status_history', [
                'purchase_orders_id_purchase_order' => $ineligible->id_purchase_order,
                'ke' => OrderStatus::SENGKETA->value,
            ]);
        }
    }

    public function test_klaim_manual_pada_po_diterima_ditolak_bila_lewat_batas_3_hari(): void
    {
        $orderExpired = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $this->attachReceipt($orderExpired, ['waktu' => now()->subDays(4)]);

        $this->actingAs($this->buyer)->get(route('disputes.create'))
            ->assertOk()
            ->assertDontSee($orderExpired->formattedNumber());

        $this->actingAs($this->buyer)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $orderExpired->id_purchase_order,
            'jenis' => DisputeType::MUTU->value,
            'deskripsi' => 'Klaim pada PO Diterima melewati batas 3 hari kalender.',
        ])->assertSessionHasErrors('purchase_orders_id_purchase_order');

        $this->assertSame(OrderStatus::DITERIMA, $orderExpired->fresh()->status);
        $this->assertDatabaseMissing('disputes', [
            'purchase_orders_id_purchase_order' => $orderExpired->id_purchase_order,
        ]);
    }

    public function test_penarikan_tiket_otomatis_di_luar_toleransi_ditolak(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $this->attachReceipt($order, [
            'status_toleransi' => ToleranceStatus::DI_LUAR,
            'status_penyesuaian' => AdjustmentStatus::MENUNGGU,
        ]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'jenis' => DisputeType::SELISIH_TONASE,
            'status' => DisputeStatus::DIBUKA,
            'putusan' => null,
        ]);

        $this->actingAs($this->buyer)
            ->delete(route('disputes.withdraw', $dispute))
            ->assertSessionHasErrors('dispute');

        $this->assertSame(DisputeStatus::DIBUKA, $dispute->fresh()->status);
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);
    }

    public function test_penarikan_tiket_lama_tanpa_penerimaan_ditolak_dan_tidak_menyelesaikan_po(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'status' => DisputeStatus::DIBUKA,
            'putusan' => null,
        ]);

        $this->actingAs($this->buyer)
            ->delete(route('disputes.withdraw', $dispute))
            ->assertSessionHasErrors('dispute');

        $this->assertSame(DisputeStatus::DIBUKA, $dispute->fresh()->status);
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);
        $this->assertDatabaseMissing('order_status_history', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'ke' => OrderStatus::SELESAI->value,
        ]);
    }

    public function test_admin_ditolak_memutus_penggantian_barang_tanpa_mengubah_data(): void
    {
        $order = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $receipt = $this->attachReceipt($order, [
            'status_toleransi' => ToleranceStatus::DI_LUAR,
            'status_penyesuaian' => AdjustmentStatus::MENUNGGU,
            'nilai_penyesuaian_rp' => '-250000.00',
        ]);
        $dispute = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->admin)->get(route('disputes.show', $dispute))
            ->assertOk()
            ->assertSee('Penggantian barang (belum tersedia)');

        $this->actingAs($this->admin)->post(route('disputes.resolve', $dispute), [
            'keputusan' => DisputeService::DECISION_REPLACEMENT,
            'dasar_putusan' => 'Mencoba pilih penggantian barang sementara nonaktif.',
        ])->assertSessionHasErrors('keputusan');

        $this->assertSame(DisputeStatus::DIPROSES, $dispute->fresh()->status);
        $this->assertNull($dispute->fresh()->putusan);
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);
        $this->assertSame(AdjustmentStatus::MENUNGGU, $receipt->fresh()->status_penyesuaian);
        $this->assertSame('-250000.00', $receipt->fresh()->nilai_penyesuaian_rp);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => 'disputes',
            'auditable_id' => $dispute->id_dispute,
            'aksi' => 'dispute.resolved',
        ]);
    }

    public function test_tombol_bukti_panjang_terbatas_dan_judul_kartu_ter_escape_benar(): void
    {
        Storage::fake(DisputeService::DISK);
        $order = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $this->attachReceipt($order);

        $longReportFile = UploadedFile::fake()->create(
            'laporan-ketidaksesuaian-kontaminasi-material-polimer-batch-november-2026-lampiran-utama-verifikasi-panjang.pdf',
            120,
            'application/pdf'
        );
        $this->actingAs($this->buyer)->post(route('disputes.store'), [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'jenis' => DisputeType::MUTU->value,
            'deskripsi' => 'Laporan dengan nama berkas lampiran sangat panjang.',
            'bukti' => $longReportFile,
        ])->assertRedirect();

        $dispute = Dispute::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->firstOrFail();

        $longResponseFile = UploadedFile::fake()->create(
            'tanggapan-seller-hasil-timbang-ulang-dan-foto-segel-armada-ekspedisi-lintas-provinsi-2026-panjang.pdf',
            90,
            'application/pdf'
        );
        $this->actingAs($this->seller)->post(route('disputes.respond', $dispute), [
            'tanggapan' => 'Tanggapan dengan lampiran bernama panjang.',
            'bukti' => $longResponseFile,
        ])->assertRedirect();

        $this->actingAs($this->admin)->get(route('disputes.show', $dispute))
            ->assertOk()
            ->assertSee('Unduh bukti laporan')
            ->assertSee('Unduh bukti tanggapan')
            ->assertSee('max-w-full min-w-0', false)
            ->assertSee('Sengketa &amp; Klaim', false)
            ->assertSee('Info order &amp; para pihak', false)
            ->assertDontSee('&amp;amp;', false)
            ->assertDontSee('@js', false)
            ->assertSee("x-data=\"{ keputusan: 'PENYESUAIAN_HARGA' }\"", false);

        $orderForCreateForm = $this->createOrder(['status' => OrderStatus::DITERIMA]);
        $this->attachReceipt($orderForCreateForm);

        $this->actingAs($this->buyer)->get(route('disputes.create'))
            ->assertOk()
            ->assertSee('Formulir Sengketa &amp; Klaim', false)
            ->assertDontSee('&amp;amp;', false);
    }

    public function test_admin_ditolak_memutus_penyesuaian_harga_tanpa_penerimaan_atau_waktu_kosong(): void
    {
        // A. Tiket lama aktif pada PO SENGKETA tanpa catatan GoodsReceipt.
        $orderNoReceipt = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $disputeNoReceipt = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $orderNoReceipt->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'putusan' => null,
        ]);

        $this->actingAs($this->admin)
            ->from(route('disputes.show', $disputeNoReceipt))
            ->post(route('disputes.resolve', $disputeNoReceipt), [
                'keputusan' => DisputeService::DECISION_ADJUSTMENT,
                'nilai_penyesuaian_rp' => '250000.00',
                'dasar_putusan' => 'Mencoba penyesuaian harga sebelum barang diterima.',
            ])
            ->assertRedirect(route('disputes.show', $disputeNoReceipt))
            ->assertSessionHasErrors('keputusan');

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->from(route('disputes.show', $disputeNoReceipt))
            ->post(route('disputes.resolve', $disputeNoReceipt), [
                'keputusan' => DisputeService::DECISION_ADJUSTMENT,
                'nilai_penyesuaian_rp' => '250000.00',
                'dasar_putusan' => 'Mencoba penyesuaian harga sebelum barang diterima.',
            ])
            ->assertOk()
            ->assertSee('id="keputusan-error"', false)
            ->assertSee('Putusan Penyesuaian harga memerlukan catatan penerimaan barang yang sah.');

        $this->assertSame(DisputeStatus::DIPROSES, $disputeNoReceipt->fresh()->status);
        $this->assertNull($disputeNoReceipt->fresh()->putusan);
        $this->assertSame(OrderStatus::SENGKETA, $orderNoReceipt->fresh()->status);
        $this->assertDatabaseMissing('order_status_history', [
            'purchase_orders_id_purchase_order' => $orderNoReceipt->id_purchase_order,
            'ke' => OrderStatus::SELESAI->value,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => 'disputes',
            'auditable_id' => $disputeNoReceipt->id_dispute,
            'aksi' => 'dispute.resolved',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'users_id_user' => $this->buyer->id_user,
            'jenis' => 'DISPUTE_RESOLVED',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'users_id_user' => $this->seller->id_user,
            'jenis' => 'DISPUTE_RESOLVED',
        ]);

        // B. Tiket pada PO SENGKETA dengan GoodsReceipt yang belum memiliki waktu penerimaan.
        $orderNullTimestamp = $this->createOrder(['status' => OrderStatus::SENGKETA]);
        $receiptNullTimestamp = $this->attachReceipt($orderNullTimestamp, [
            'waktu' => null,
            'status_toleransi' => ToleranceStatus::DALAM,
            'status_penyesuaian' => AdjustmentStatus::TIDAK_ADA,
            'nilai_penyesuaian_rp' => '0.00',
        ]);
        $disputeNullTimestamp = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $orderNullTimestamp->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'putusan' => null,
        ]);

        $this->actingAs($this->admin)
            ->post(route('disputes.resolve', $disputeNullTimestamp), [
                'keputusan' => DisputeService::DECISION_ADJUSTMENT,
                'nilai_penyesuaian_rp' => '150000.00',
                'dasar_putusan' => 'Penerimaan belum memiliki timestamp sah.',
            ])
            ->assertSessionHasErrors('keputusan');

        $this->assertSame(DisputeStatus::DIPROSES, $disputeNullTimestamp->fresh()->status);
        $this->assertNull($disputeNullTimestamp->fresh()->putusan);
        $this->assertSame(OrderStatus::SENGKETA, $orderNullTimestamp->fresh()->status);
        $this->assertSame(AdjustmentStatus::TIDAK_ADA, $receiptNullTimestamp->fresh()->status_penyesuaian);
        $this->assertSame('0.00', $receiptNullTimestamp->fresh()->nilai_penyesuaian_rp);
        $this->assertDatabaseMissing('order_status_history', [
            'purchase_orders_id_purchase_order' => $orderNullTimestamp->id_purchase_order,
            'ke' => OrderStatus::SELESAI->value,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => 'disputes',
            'auditable_id' => $disputeNullTimestamp->id_dispute,
            'aksi' => 'dispute.resolved',
        ]);
    }

    public function test_putusan_penyesuaian_dan_penarikan_sengketa_mencatat_impact_log_otomatis(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);

        // A. Putusan Penyesuaian harga pada PO SENGKETA mencatat snapshot dampak pertama kali.
        $orderResolve = $this->createOrder([
            'status' => OrderStatus::SENGKETA,
            'volume_kg' => '5100.00',
            'harga_per_kg' => '600.00',
            'jarak_km' => '120.00',
        ], 5000.00, $factor->categories_id_categories);
        $this->attachReceipt($orderResolve, [
            'berat_diterima_kg' => '5000.00',
            'status_toleransi' => ToleranceStatus::DI_LUAR,
            'status_penyesuaian' => AdjustmentStatus::MENUNGGU,
        ]);
        $disputeResolve = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $orderResolve->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->admin)->post(route('disputes.resolve', $disputeResolve), [
            'keputusan' => DisputeService::DECISION_ADJUSTMENT,
            'nilai_penyesuaian_rp' => '60000.00',
            'dasar_putusan' => 'Penyesuaian harga sesuai realisasi diterima.',
        ])->assertRedirect(route('disputes.show', $disputeResolve));

        $this->assertSame(OrderStatus::SELESAI, $orderResolve->fresh()->status);
        $logResolve = $orderResolve->impactLogs()->sole();
        $this->assertSame($factor->versi, $logResolve->versi_faktor);
        $this->assertSame('5.000', $logResolve->tonase_ton);
        $this->assertSame('3750000.00', $logResolve->hemat_seller_rp);
        $this->assertSame('4500000.00', $logResolve->hemat_buyer_rp);
        $this->assertSame('5290.00', $logResolve->co2e_net_kg);

        // B. Klaim & putusan ulang pada PO yang sudah SELESAI mempertahankan snapshot dampak lama.
        $orderAlreadyDone = $this->createOrder([
            'status' => OrderStatus::DITERIMA,
            'volume_kg' => '5100.00',
            'harga_per_kg' => '600.00',
            'jarak_km' => '120.00',
        ], 5000.00, $factor->categories_id_categories);
        $this->attachReceipt($orderAlreadyDone, ['berat_diterima_kg' => '5000.00']);
        OrderStateMachine::transition($orderAlreadyDone, OrderStatus::SELESAI, $this->admin, 'Selesai awal.');
        $originalSnapshot = $orderAlreadyDone->impactLogs()->sole()->getAttributes();

        $newerFactor = ImpactFactor::factory()->create([
            'categories_id_categories' => $factor->categories_id_categories,
            'versi' => 2,
            'ef_buang' => '0.8000',
        ]);
        app(ImpactFactorService::class)->activate($newerFactor);

        $disputeAfterDone = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $orderAlreadyDone->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);
        $this->actingAs($this->admin)->post(route('disputes.resolve', $disputeAfterDone), [
            'keputusan' => DisputeService::DECISION_ADJUSTMENT,
            'nilai_penyesuaian_rp' => '50000.00',
            'dasar_putusan' => 'Penyesuaian lanjutan pasca penerimaan.',
        ])->assertRedirect();

        $this->assertSame(1, $orderAlreadyDone->impactLogs()->count());
        $this->assertSame($originalSnapshot, $orderAlreadyDone->impactLogs()->sole()->getAttributes());

        // C. Penarikan tiket manual yang sah (PO SENGKETA -> SELESAI) juga memicu snapshot dampak.
        $orderWithdraw = $this->createOrder([
            'status' => OrderStatus::SENGKETA,
            'volume_kg' => '5100.00',
            'harga_per_kg' => '600.00',
            'jarak_km' => '120.00',
        ], 5000.00, $factor->categories_id_categories);
        $this->attachReceipt($orderWithdraw, ['berat_diterima_kg' => '5000.00']);
        $disputeWithdraw = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $orderWithdraw->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->actingAs($this->buyer)->delete(route('disputes.withdraw', $disputeWithdraw))
            ->assertRedirect(route('disputes.show', $disputeWithdraw));

        $this->assertSame(OrderStatus::SELESAI, $orderWithdraw->fresh()->status);
        $logWithdraw = $orderWithdraw->impactLogs()->sole();
        $this->assertSame($newerFactor->versi, $logWithdraw->versi_faktor);
        $this->assertSame('5.000', $logWithdraw->tonase_ton);
    }
}
