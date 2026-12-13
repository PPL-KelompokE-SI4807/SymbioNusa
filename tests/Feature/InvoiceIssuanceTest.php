<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use App\Models\ShipmentManifest;
use App\Models\User;
use App\Services\Invoice\InvoiceNumberGenerator;
use App\Services\Invoice\InvoiceService;
use App\Services\Notification\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceIssuanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_menerbitkan_invoice_dengan_total_jatuh_tempo_dan_riwayat_po(): void
    {
        $po = PurchaseOrder::factory()->create([
            'status' => OrderStatus::LOLOS_INSPEKSI,
            'volume_kg' => '3.50',
            'harga_per_kg' => '1.23',
        ]);
        $seller = User::factory()->seller($po->seller)->create();

        $this->travelTo(CarbonImmutable::parse('2036-06-15 18:00:00', 'UTC'), function () use ($po, $seller): void {
            $invoice = app(InvoiceService::class)->issue($po, $seller)->refresh();

            $this->assertSame('INV-2036-0001', $invoice->nomor);
            $this->assertSame('4.31', $invoice->total);
            $this->assertSame('2036-06-19', $invoice->jatuh_tempo?->toDateString());
            $this->assertSame(InvoiceStatus::TERBIT, $invoice->invoiceStatus());
        });

        $this->assertSame(OrderStatus::INVOICED, $po->refresh()->status);
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'users_id_user' => $seller->id_user,
            'dari' => OrderStatus::LOLOS_INSPEKSI->value,
            'ke' => OrderStatus::INVOICED->value,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invoice untuk Purchase Order ini sudah diterbitkan.');
        app(InvoiceService::class)->issue($po, $seller);
    }

    public function test_nota_penyesuaian_penerimaan_tidak_mengubah_invoice_awal(): void
    {
        $po = PurchaseOrder::factory()->create([
            'status' => OrderStatus::DALAM_PENGIRIMAN,
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
        ]);
        $invoice = Invoice::factory()->dibayar()->for($po, 'purchaseOrder')->create(['total' => '7000000.00']);
        $shipment = ShipmentManifest::factory()->tiba()->for($po, 'purchaseOrder')->create();
        $buyer = User::factory()->buyer($po->buyer)->create();
        $before = $invoice->refresh()->getAttributes();

        $this->actingAs($buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '1950.00',
            'berat_ditolak_kg' => '50.00',
            'kondisi' => 'Sebagian ditolak',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::SELESAI, $po->refresh()->status);
        $this->assertDatabaseHas('goods_receipts', [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'nilai_penyesuaian_rp' => '-175000.00',
        ]);
        $this->assertSame($before, $invoice->refresh()->getAttributes());
    }

    public function test_service_menolak_po_yang_belum_lolos_inspeksi(): void
    {
        $po = PurchaseOrder::factory()->dikonfirmasi()->create();
        $seller = User::factory()->seller($po->seller)->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Purchase Order belum lolos inspeksi.');
        app(InvoiceService::class)->issue($po, $seller);
    }

    public function test_service_mencoba_nomor_baru_saat_indeks_unik_menolak_nomor_pertama(): void
    {
        Invoice::factory()->create(['nomor' => 'INV-2095-0001']);
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();
        $this->mock(InvoiceNumberGenerator::class, function (MockInterface $mock): void {
            $mock->shouldReceive('next')->twice()->andReturn('INV-2095-0001', 'INV-2095-0002');
        });

        $invoice = app(InvoiceService::class)->issue($po, $seller);

        $this->assertSame('INV-2095-0002', $invoice->nomor);
        $this->assertSame(1, $po->invoices()->count());
    }

    public function test_notifikasi_hanya_dikirim_ke_buyer_aktif_pada_perusahaan_po(): void
    {
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();
        User::factory()->buyer($po->buyer)->nonaktif()->create();
        User::factory()->buyer()->create();
        $buyers = User::factory()->buyer($po->buyer)->count(2)->create();

        $invoice = app(InvoiceService::class)->issue($po, $seller);

        $recipients = DB::table('notifications')
            ->where('jenis', 'invoice.diterbitkan')
            ->where('payload->id_invoice', $invoice->id_invoice)
            ->orderBy('users_id_user')
            ->pluck('users_id_user')
            ->all();

        $this->assertSame($buyers->modelKeys(), $recipients);
    }

    public function test_invoice_dan_status_po_dirollback_jika_notifikasi_gagal_disimpan(): void
    {
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();
        $buyer = User::factory()->buyer($po->buyer)->create();

        $this->mock(NotificationService::class, function (MockInterface $mock) use ($buyer): void {
            $mock->shouldReceive('send')->once()->with($buyer->id_user, 'invoice.diterbitkan', \Mockery::type('array'))
                ->andThrow(new RuntimeException('Notifikasi gagal disimpan.'));
        });

        try {
            app(InvoiceService::class)->issue($po, $seller);
            $this->fail('Kegagalan notifikasi harus membatalkan penerbitan.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Notifikasi gagal disimpan.', $exception->getMessage());
        }

        $this->assertSame(OrderStatus::LOLOS_INSPEKSI, $po->refresh()->status);
        $this->assertNull($po->invoice);
        $this->assertFalse($po->statusHistory()->exists());
    }

    public function test_invoice_dan_status_po_dirollback_jika_riwayat_gagal_disimpan(): void
    {
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();
        Event::listen('eloquent.creating: '.OrderStatusHistory::class, function (): never {
            throw new RuntimeException('Riwayat gagal disimpan.');
        });

        try {
            app(InvoiceService::class)->issue($po, $seller);
            $this->fail('Kegagalan riwayat harus membatalkan penerbitan.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Riwayat gagal disimpan.', $exception->getMessage());
        }

        $this->assertSame(OrderStatus::LOLOS_INSPEKSI, $po->refresh()->status);
        $this->assertNull($po->invoice);
    }
}
