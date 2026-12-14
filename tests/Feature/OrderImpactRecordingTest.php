<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\GoodsReceipt;
use App\Models\ImpactFactor;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\ShipmentManifest;
use App\Models\User;
use App\Services\Impact\OrderImpactRecorder;
use App\Services\ImpactFactor\ImpactFactorService;
use App\Services\OrderStateMachine;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

#[Group('SYM-7')]
class OrderImpactRecordingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_goods_receipt_records_impact_at_completion_using_the_accepted_weight(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);
        $shipment = $this->arrivedShipment($factor->category, OrderStatus::DALAM_PENGIRIMAN);
        $order = $shipment->purchaseOrder;
        $buyer = User::factory()->buyer($order->buyer)->create();

        $this->actingAs($buyer)->post(route('goods-receipts.store'), [
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '5000.00',
            'berat_ditolak_kg' => '100.00',
            'kondisi' => 'Sesuai spesifikasi',
        ])->assertRedirect();

        $this->assertSame(OrderStatus::SELESAI, $order->refresh()->status);
        $log = $order->impactLogs()->sole();
        $this->assertSame($factor->versi, $log->versi_faktor);
        $this->assertSame('5.000', $log->tonase_ton);
        $this->assertSame('3750000.00', $log->hemat_seller_rp);
        $this->assertSame('4500000.00', $log->hemat_buyer_rp);
        $this->assertSame('5350.00', $log->co2e_dihindari_kg);
        $this->assertSame('60.00', $log->co2e_angkutan_kg);
        $this->assertSame('5290.00', $log->co2e_net_kg);
    }

    public function test_factor_activation_and_retries_preserve_existing_order_snapshot(): void
    {
        $firstFactor = ImpactFactor::factory()->create(['aktif' => true]);
        $firstOrder = $this->prepareReceipt($firstFactor->category)->shipmentManifest->purchaseOrder;
        OrderStateMachine::transition($firstOrder, OrderStatus::SELESAI);
        $firstLog = $firstOrder->impactLogs()->sole();

        $secondFactor = ImpactFactor::factory()->create([
            'categories_id_categories' => $firstFactor->categories_id_categories,
            'versi' => 2,
            'ef_buang' => '0.6000',
        ]);
        app(ImpactFactorService::class)->activate($secondFactor);
        $retry = app(OrderImpactRecorder::class)->record($firstOrder);

        $secondOrder = $this->prepareReceipt($secondFactor->category)->shipmentManifest->purchaseOrder;
        OrderStateMachine::transition($secondOrder, OrderStatus::SELESAI);

        $this->assertSame($firstLog->getKey(), $retry?->getKey());
        $this->assertSame(1, $firstOrder->impactLogs()->count());
        $this->assertSame(1, $firstLog->fresh()->versi_faktor);
        $this->assertSame('5290.00', $firstLog->fresh()->co2e_net_kg);
        $secondLog = $secondOrder->impactLogs()->sole();
        $this->assertSame(2, $secondLog->versi_faktor);
        $this->assertSame('5790.00', $secondLog->co2e_net_kg);
    }

    public function test_receipt_correction_preserves_the_snapshot_taken_at_completion(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);
        $receipt = $this->prepareReceipt($factor->category);
        $order = $receipt->shipmentManifest->purchaseOrder;
        $buyer = User::factory()->buyer($order->buyer)->create();
        OrderStateMachine::transition($order, OrderStatus::SELESAI);
        $snapshot = $order->impactLogs()->sole()->getAttributes();

        $this->actingAs($buyer)->put(route('goods-receipts.update', $receipt), [
            'berat_diterima_kg' => '5050.00',
            'berat_ditolak_kg' => '0.00',
            'kondisi' => 'Berat diterima dikoreksi',
        ])->assertRedirect(route('goods-receipts.show', $receipt));

        $this->assertSame('5050.00', $receipt->fresh()->berat_diterima_kg);
        $this->assertSame($snapshot, $order->impactLogs()->sole()->getAttributes());
    }

    public function test_disputed_order_records_impact_when_it_transitions_to_finished(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);
        $shipment = $this->arrivedShipment($factor->category, OrderStatus::SENGKETA);
        $receipt = GoodsReceipt::factory()->diLuarToleransi()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
        ]);
        $order = $shipment->purchaseOrder;

        $this->assertNull(app(OrderImpactRecorder::class)->record($order));
        $this->assertFalse($order->impactLogs()->exists());

        OrderStateMachine::transition($order, OrderStatus::SELESAI);

        $log = $order->impactLogs()->sole();
        $this->assertSame($factor->versi, $log->versi_faktor);
        $this->assertSame('1.700', $log->tonase_ton);
        $this->assertSame('1700.00', $receipt->berat_diterima_kg);
    }

    #[DataProvider('unavailableImpactInputs')]
    public function test_order_can_complete_when_impact_cannot_be_recorded(?string $distance, ?string $disposalCost): void
    {
        $category = Category::factory()->create();

        if ($disposalCost !== null) {
            ImpactFactor::factory()->create([
                'categories_id_categories' => $category->id_categories,
                'aktif' => true,
                'biaya_buang_ref' => $disposalCost,
            ]);
        }

        $order = $this->prepareReceipt($category, $distance)->shipmentManifest->purchaseOrder;
        OrderStateMachine::transition($order, OrderStatus::SELESAI);

        $this->assertSame(OrderStatus::SELESAI, $order->refresh()->status);
        $this->assertFalse($order->impactLogs()->exists());
    }

    /** @return array<string, array{string|null, string|null}> */
    public static function unavailableImpactInputs(): array
    {
        return [
            'distance missing' => [null, '150.00'],
            'active factor missing' => ['120.00', null],
            'result outside storage range' => ['120.00', '9999999999.99'],
        ];
    }

    public function test_impact_log_rolls_back_if_order_completion_rolls_back(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);
        $order = $this->prepareReceipt($factor->category)->shipmentManifest->purchaseOrder;

        try {
            DB::transaction(function () use ($order): void {
                OrderStateMachine::transition($order, OrderStatus::SELESAI);
                $this->assertTrue($order->impactLogs()->exists());

                throw new RuntimeException('Rollback penyelesaian uji');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback penyelesaian uji', $exception->getMessage());
        }

        $this->assertSame(OrderStatus::DITERIMA, $order->refresh()->status);
        $this->assertFalse($order->impactLogs()->exists());
    }

    private function prepareReceipt(Category $category, ?string $distance = '120.00'): GoodsReceipt
    {
        $shipment = $this->arrivedShipment($category, OrderStatus::DITERIMA, $distance);

        return GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '5000.00',
        ]);
    }

    private function arrivedShipment(Category $category, OrderStatus $status, ?string $distance = '120.00'): ShipmentManifest
    {
        $order = PurchaseOrder::factory()->create([
            'status' => $status,
            'volume_kg' => '5100.00',
            'harga_per_kg' => '600.00',
            'jarak_km' => $distance,
            'kadar_air_maks_persen' => null,
            'rfq_contracts_id_rfq_contract' => RfqContract::factory()->disepakati(5100, 600)->state([
                'listings_id_listings' => Listing::factory()->state(['categories_id_categories' => $category->id_categories]),
            ]),
        ]);

        return ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '5100.00',
        ]);
    }
}
