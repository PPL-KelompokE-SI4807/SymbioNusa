<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\ImpactFactor;
use App\Models\ImpactLog;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactModelsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_impact_factor_retains_its_category_and_parameter_precision(): void
    {
        $factor = ImpactFactor::factory()->create()->refresh();

        $this->assertSame($factor->categories_id_categories, $factor->category->id_categories);
        $this->assertSame($factor->id_impact_factor, $factor->category->impactFactors()->sole()->id_impact_factor);
        $this->assertSame(1, $factor->versi);
        $this->assertFalse($factor->aktif);
        $this->assertSame('0.5000', $factor->ef_buang);
        $this->assertSame('0.60', $factor->substitution_rate);
        $this->assertSame('1500.00', $factor->harga_virgin_ref);
    }

    public function test_impact_log_retains_its_order_factor_version_and_result_precision(): void
    {
        $order = PurchaseOrder::factory()->create(['status' => OrderStatus::SELESAI]);
        $log = ImpactLog::create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'versi_faktor' => 2,
            'tonase_ton' => '5.001',
            'hemat_seller_rp' => '3750000.25',
            'hemat_buyer_rp' => '4500000.75',
            'co2e_dihindari_kg' => '5350.15',
            'co2e_angkutan_kg' => '60.02',
            'co2e_net_kg' => '5290.13',
        ])->refresh();

        $this->assertSame($order->id_purchase_order, $log->purchaseOrder->id_purchase_order);
        $this->assertSame(2, $log->versi_faktor);
        $this->assertSame('5.001', $log->tonase_ton);
        $this->assertSame('3750000.25', $log->hemat_seller_rp);
        $this->assertSame('4500000.75', $log->hemat_buyer_rp);
        $this->assertSame('5350.15', $log->co2e_dihindari_kg);
        $this->assertSame('60.02', $log->co2e_angkutan_kg);
        $this->assertSame('5290.13', $log->co2e_net_kg);
    }
}
