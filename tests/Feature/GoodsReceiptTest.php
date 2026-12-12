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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** PBI-12 (SYM-16): Penerimaan Barang & Realisasi Tonase. PO factory: volume 2.000 kg, toleransi 5% → 1.900–2.100 kg. */
#[Group('SYM-16')]
class GoodsReceiptTest extends TestCase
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
    private function arrivedShipment(array $poOverrides = [], float $shippedKg = 2000.00): ShipmentManifest
    {
        $order = PurchaseOrder::factory()->create([
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'status' => OrderStatus::DALAM_PENGIRIMAN,
            'volume_kg' => '2000.00',
            'harga_per_kg' => '5000.00',
            'toleransi_persen' => '5.00',
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
            ...$poOverrides,
        ]);

        return ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => number_format($shippedKg, 2, '.', ''),
        ]);
    }

    public function test_buyer_dapat_mencatat_penerimaan_dalam_toleransi_hingga_order_selesai(): void
    {
        $shipment = $this->arrivedShipment();
        $order = $shipment->purchaseOrder;

        $response = $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '1950.00',
            'berat_ditolak_kg' => '50.00',
            'kondisi' => 'Sebagian ditolak',
            'catatan' => '50 kg kemasan lembap.',
        ]);

        $receipt = GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->firstOrFail();
        $response->assertRedirect(route('goods-receipts.show', $receipt));

        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(AdjustmentStatus::MENUNGGU, $receipt->status_penyesuaian);
        $this->assertSame('-2.50', $receipt->selisih_persen);
        $this->assertSame('-250000.00', $receipt->nilai_penyesuaian_rp);

        $order->refresh();
        $this->assertSame(OrderStatus::SELESAI, $order->status);

        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'dari' => OrderStatus::DALAM_PENGIRIMAN->value,
            'ke' => OrderStatus::DITERIMA->value,
        ]);
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'dari' => OrderStatus::DITERIMA->value,
            'ke' => OrderStatus::SELESAI->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->seller->id_user,
            'jenis' => 'GOODS_RECEIPT_COMPLETED',
        ]);
    }

    public function test_penerimaan_sesuai_volume_po_tanpa_penyesuaian(): void
    {
        $shipment = $this->arrivedShipment();

        $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '2000.00',
            'berat_ditolak_kg' => '0',
            'kondisi' => 'Sesuai spesifikasi',
        ])->assertRedirect();

        $receipt = GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->firstOrFail();

        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(AdjustmentStatus::TIDAK_ADA, $receipt->status_penyesuaian);
        $this->assertSame('0.00', $receipt->nilai_penyesuaian_rp);
        $this->assertSame(OrderStatus::SELESAI, $shipment->purchaseOrder->fresh()->status);
    }

    public function test_penerimaan_di_luar_toleransi_tonase_membuka_sengketa_otomatis(): void
    {
        $shipment = $this->arrivedShipment();
        $order = $shipment->purchaseOrder;

        $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '1800.00',
            'berat_ditolak_kg' => '200.00',
            'kondisi' => 'Kontaminasi material',
            'catatan' => 'Selisih berat di luar toleransi.',
        ])->assertRedirect();

        $receipt = GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->firstOrFail();

        $this->assertSame(ToleranceStatus::DI_LUAR, $receipt->status_toleransi);
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);

        $this->assertDatabaseHas('disputes', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
            'jenis' => DisputeType::SELISIH_TONASE->value,
            'status' => DisputeStatus::DIBUKA->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->seller->id_user,
            'jenis' => 'DISPUTE_OPENED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'users_id_user' => $this->admin->id_user,
            'jenis' => 'DISPUTE_OPENED',
        ]);
    }

    public function test_penerimaan_kadar_air_melebihi_batas_membuka_sengketa_kadar_air(): void
    {
        $shipment = $this->arrivedShipment([
            'kadar_air_maks_persen' => '10.00',
            'toleransi_kadar_air_poin' => '2.00',
        ]);
        $order = $shipment->purchaseOrder;

        $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '2000.00',
            'berat_ditolak_kg' => '0',
            'kadar_air_persen' => '13.50',
            'kondisi' => 'Kadar air tinggi',
        ])->assertRedirect();

        $receipt = GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->firstOrFail();

        $this->assertSame(ToleranceStatus::DI_LUAR, $receipt->status_toleransi);
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);
        $this->assertDatabaseHas('disputes', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'jenis' => DisputeType::KADAR_AIR->value,
            'status' => DisputeStatus::DIBUKA->value,
        ]);
    }

    public function test_validasi_gagal_bila_total_berat_melebihi_batas_atau_kadar_air_kosong(): void
    {
        $shipment = $this->arrivedShipment([
            'kadar_air_maks_persen' => '10.00',
            'toleransi_kadar_air_poin' => '2.00',
        ]);

        $response = $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '2000.00',
            'berat_ditolak_kg' => '200.00',
            'kondisi' => 'Sebagian ditolak',
        ]);

        $response->assertSessionHasErrors(['berat_diterima_kg', 'kadar_air_persen']);
        $this->assertDatabaseCount('goods_receipts', 0);
    }

    public function test_buyer_dapat_mengoreksi_dalam_24_jam_dan_menarik_sengketa_otomatis(): void
    {
        $shipment = $this->arrivedShipment();
        $order = $shipment->purchaseOrder;

        $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '1800.00',
            'berat_ditolak_kg' => '200.00',
            'kondisi' => 'Sebagian ditolak',
        ])->assertRedirect();

        $receipt = GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->firstOrFail();
        $this->assertSame(OrderStatus::SENGKETA, $order->fresh()->status);

        $this->actingAs($this->buyer)->put(route('goods-receipts.update', $receipt), [
            'berat_diterima_kg' => '1950.00',
            'berat_ditolak_kg' => '50.00',
            'kondisi' => 'Sesuai spesifikasi',
            'catatan' => 'Koreksi hasil timbang ulang.',
        ])->assertRedirect(route('goods-receipts.show', $receipt));

        $receipt->refresh();
        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(OrderStatus::SELESAI, $order->fresh()->status);
        $this->assertDatabaseHas('disputes', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'status' => DisputeStatus::DITARIK->value,
        ]);
    }

    public function test_koreksi_ditolak_setelah_24_jam_atau_sudah_ada_putusan(): void
    {
        $shipmentOld = $this->arrivedShipment();
        $receiptOld = GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipmentOld->id_shipment_manifest,
            'waktu' => now()->subHours(25),
        ]);

        $this->actingAs($this->buyer)->get(route('goods-receipts.edit', $receiptOld))->assertForbidden();
        $this->actingAs($this->buyer)->put(route('goods-receipts.update', $receiptOld), [
            'berat_diterima_kg' => '2000.00',
            'berat_ditolak_kg' => '0',
            'kondisi' => 'Sesuai spesifikasi',
        ])->assertForbidden();

        $shipmentDisputed = $this->arrivedShipment(['status' => OrderStatus::SENGKETA]);
        $receiptDisputed = GoodsReceipt::factory()->diLuarToleransi()->create([
            'shipments_manifests_id_shipment_manifest' => $shipmentDisputed->id_shipment_manifest,
            'waktu' => now()->subHour(),
        ]);
        Dispute::create([
            'jenis' => DisputeType::SELISIH_TONASE,
            'deskripsi' => 'Sengketa diputus',
            'status' => DisputeStatus::SELESAI,
            'putusan' => 'Penyesuaian harga disetujui.',
            'purchase_orders_id_purchase_order' => $shipmentDisputed->purchase_orders_id_purchase_order,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->buyer)->put(route('goods-receipts.update', $receiptDisputed), [
            'berat_diterima_kg' => '2000.00',
            'berat_ditolak_kg' => '0',
            'kondisi' => 'Sesuai spesifikasi',
        ])->assertForbidden();
    }

    public function test_koreksi_keluar_toleransi_pada_po_selesai_ditolak_dan_pratinjau_selaras(): void
    {
        $shipment = $this->arrivedShipment();
        $order = $shipment->purchaseOrder;
        $initialDisputeCount = Dispute::query()->count();

        $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '2050.00',
            'berat_ditolak_kg' => '0',
            'kondisi' => 'Sesuai spesifikasi',
        ])->assertRedirect();

        $receipt = GoodsReceipt::query()
            ->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)
            ->firstOrFail();

        $this->assertSame('2050.00', $receipt->berat_diterima_kg);
        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(OrderStatus::SELESAI, $order->fresh()->status);

        $editResponse = $this->actingAs($this->buyer)->get(route('goods-receipts.edit', $receipt));
        $editResponse->assertOk()
            ->assertSee('Order sudah berstatus Selesai dan tidak dapat diubah otomatis ke Sengketa lewat koreksi. Ajukan klaim melalui modul Sengketa.', false)
            ->assertSee('isOrderCompleted', false)
            ->assertSee("evalState === 'rejected_completed'", false);

        $updateResponse = $this->actingAs($this->buyer)->put(route('goods-receipts.update', $receipt), [
            'berat_diterima_kg' => '1850.00',
            'berat_ditolak_kg' => '0',
            'kondisi' => 'Sebagian ditolak',
            'catatan' => 'Coba koreksi keluar toleransi setelah selesai.',
        ]);

        $updateResponse->assertSessionHasErrors('berat_diterima_kg');

        $receipt->refresh();
        $this->assertSame('2050.00', $receipt->berat_diterima_kg);
        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(OrderStatus::SELESAI, $order->fresh()->status);
        $this->assertSame($initialDisputeCount, Dispute::query()->count());
        $this->assertDatabaseMissing('disputes', [
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
        ]);
    }

    public function test_isolasi_perusahaan_dan_otorisasi_peran(): void
    {
        $shipment = $this->arrivedShipment();
        $receipt = GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
        ]);

        $otherBuyer = User::factory()->buyer()->create();
        $inspector = User::factory()->inspector()->create();

        $this->actingAs($this->seller)->get(route('goods-receipts.index'))->assertOk();
        $this->actingAs($this->seller)->get(route('goods-receipts.show', $receipt))->assertOk();
        $this->actingAs($this->admin)->get(route('goods-receipts.show', $receipt))->assertOk();

        $this->actingAs($this->seller)->get(route('goods-receipts.create'))->assertForbidden();
        $this->actingAs($this->seller)->put(route('goods-receipts.update', $receipt), [
            'berat_diterima_kg' => '2000.00',
            'kondisi' => 'Sesuai spesifikasi',
        ])->assertForbidden();

        $this->actingAs($otherBuyer)->get(route('goods-receipts.show', $receipt))->assertForbidden();
        $this->actingAs($inspector)->get(route('goods-receipts.index'))->assertForbidden();
    }

    public function test_halaman_penerimaan_memakai_kaca_dan_menampilkan_pengiriman_tiba(): void
    {
        $shipment = $this->arrivedShipment();

        $response = $this->actingAs($this->buyer)->get(route('goods-receipts.index'));

        $response->assertOk()
            ->assertSee('dash-kaca', false)
            ->assertSee('kaca-backdrop', false)
            ->assertSee($shipment->displayNumber());
    }

    public function test_koreksi_penerimaan_ke_dalam_toleransi_mencatat_impact_log_otomatis(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);
        $listing = Listing::factory()->create([
            'companies_id_company' => $this->sellerCompany->id_company,
            'categories_id_categories' => $factor->categories_id_categories,
            'volume_kg' => '6000.00',
            'stok_kg' => '6000.00',
        ]);
        $rfq = RfqContract::factory()->disepakati(5100.0, 600.0)->create([
            'listings_id_listings' => $listing->id_listings,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);
        $order = PurchaseOrder::factory()->create([
            'rfq_contracts_id_rfq_contract' => $rfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'status' => OrderStatus::DALAM_PENGIRIMAN,
            'volume_kg' => '5100.00',
            'harga_per_kg' => '600.00',
            'toleransi_persen' => '5.00',
            'jarak_km' => '120.00',
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
        ]);
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '5100.00',
        ]);

        $this->actingAs($this->buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '4500.00',
            'berat_ditolak_kg' => '600.00',
            'kondisi' => 'Sementara di luar toleransi',
        ])->assertRedirect();

        $receipt = GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->firstOrFail();
        $this->assertFalse($order->impactLogs()->exists());

        $this->actingAs($this->buyer)->put(route('goods-receipts.update', $receipt), [
            'berat_diterima_kg' => '5000.00',
            'berat_ditolak_kg' => '100.00',
            'kondisi' => 'Dikoreksi ke dalam toleransi',
        ])->assertRedirect(route('goods-receipts.show', $receipt));

        $this->assertSame(OrderStatus::SELESAI, $order->fresh()->status);
        $log = $order->impactLogs()->sole();
        $this->assertSame($factor->versi, $log->versi_faktor);
        $this->assertSame('5.000', $log->tonase_ton);
        $this->assertSame('5290.00', $log->co2e_net_kg);
    }
}
