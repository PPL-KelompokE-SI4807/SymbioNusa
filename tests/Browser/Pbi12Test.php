<?php

namespace Tests\Browser;

use App\Enums\AdjustmentStatus;
use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use App\Enums\OrderStatus;
use App\Enums\ToleranceStatus;
use App\Models\Dispute;
use App\Models\GoodsReceipt;
use App\Models\ShipmentManifest;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

/**
 * Tes browser PBI-12 (SYM-16): Penerimaan Barang & Realisasi Tonase — skenario prioritas P0.
 */
#[Group('SYM-16')]
class Pbi12Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi12_001_buyer_dapat_mencatat_penerimaan_normal_dalam_toleransi(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::DITERIMA]
        );
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $shipment): void {
            $this->signInActor($browser, $buyer);

            $browser->visitRoute('goods-receipts.create')
                ->select('#shipments_manifests_id_shipment_manifest', (string) $shipment->id_shipment_manifest)
                ->clear('#berat_diterima_kg')
                ->type('#berat_diterima_kg', '1000')
                ->clear('#berat_ditolak_kg')
                ->type('#berat_ditolak_kg', '0')
                ->clear('#kadar_air_persen')
                ->type('#kadar_air_persen', '10')
                ->select('#kondisi', 'Sesuai spesifikasi')
                ->click('form[action$="/penerimaan"] button[type="submit"]')
                ->waitUntil('window.location.pathname.match(/^\/penerimaan\/\d+$/) !== null')
                ->refresh()
                ->waitForText('Penerimaan berada dalam batas toleransi PO.')
                ->assertSee('Selesai')
                ->assertSee('Rp 0');
        });

        $order->refresh();
        $receipt = GoodsReceipt::query()
            ->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)
            ->sole();

        $this->assertSame(OrderStatus::SELESAI, $order->status);
        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(AdjustmentStatus::TIDAK_ADA, $receipt->status_penyesuaian);
        $this->assertSame(0, Dispute::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->count());
    }

    public function test_dsk_pbi12_008_buyer_dapat_koreksi_penerimaan_menarik_tiket_otomatis(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::SENGKETA]
        );
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);
        $receipt = GoodsReceipt::factory()->diLuarToleransi()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '949.00',
            'berat_ditolak_kg' => '0.00',
            'kadar_air_persen' => '10.00',
            'selisih_persen' => '-5.10',
            'kondisi' => 'Sebagian ditolak',
            // Umur < 24 jam (23 jam 55 menit) agar jendela koreksi tetap valid di proses server HTTP.
            'waktu' => now()->subHours(23)->subMinutes(55),
        ]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $buyer['user']->id_company,
            'jenis' => DisputeType::SELISIH_TONASE,
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $receipt): void {
            $this->signInActor($browser, $buyer);

            $browser->visitRoute('goods-receipts.edit', $receipt)
                ->clear('#berat_diterima_kg')
                ->type('#berat_diterima_kg', '960')
                ->clear('#berat_ditolak_kg')
                ->type('#berat_ditolak_kg', '0')
                ->select('#kondisi', 'Sesuai spesifikasi')
                ->click("form[action$=\"/penerimaan/{$receipt->id_good_receipt}\"] button[type=\"submit\"]")
                ->waitForLocation("/penerimaan/{$receipt->id_good_receipt}")
                ->refresh()
                ->waitForText('Penerimaan berada dalam batas toleransi PO.')
                ->assertSee('-Rp 80.000')
                ->assertSee('Selesai');
        });

        $order->refresh();
        $receipt->refresh();
        $dispute->refresh();

        $this->assertSame(OrderStatus::SELESAI, $order->status);
        $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
        $this->assertSame(-80000.0, (float) $receipt->nilai_penyesuaian_rp);
        $this->assertSame(DisputeStatus::DITARIK, $dispute->status);
    }

    public function test_dsk_pbi12_017_batas_tonase_0_kg_memicu_sengketa(): void
    {
        $this->assertTonaseBoundary('0', false, null, null, '1020');
    }

    public function test_dsk_pbi12_018_batas_tonase_949_99_kg_memicu_sengketa(): void
    {
        $this->assertTonaseBoundary('949.99', false, null);
    }

    public function test_dsk_pbi12_019_batas_tonase_950_kg_selesai_nota_negatif(): void
    {
        $this->assertTonaseBoundary('950', true, -100000.0, '-Rp 100.000');
    }

    public function test_dsk_pbi12_020_batas_tonase_950_01_kg_selesai_nota_negatif(): void
    {
        $this->assertTonaseBoundary('950.01', true, -99980.0, '-Rp 99.980');
    }

    public function test_dsk_pbi12_021_batas_tonase_1049_99_kg_selesai_nota_positif(): void
    {
        $this->assertTonaseBoundary('1049.99', true, 99980.0, '+Rp 99.980');
    }

    public function test_dsk_pbi12_022_batas_tonase_1050_kg_selesai_nota_positif(): void
    {
        $this->assertTonaseBoundary('1050', true, 100000.0, '+Rp 100.000');
    }

    public function test_dsk_pbi12_023_batas_tonase_1050_01_kg_memicu_sengketa(): void
    {
        $this->assertTonaseBoundary('1050.01', false, null);
    }

    private function assertTonaseBoundary(
        string $acceptedInput,
        bool $expectWithinTolerance,
        ?float $expectedAdjustmentRp,
        ?string $expectedNotaText = null,
        string $rejectedInput = '0',
    ): void {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::DITERIMA]
        );
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1020.00',
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $shipment, $acceptedInput, $rejectedInput, $expectWithinTolerance, $expectedNotaText): void {
            $this->signInActor($browser, $buyer);

            $browser->visitRoute('goods-receipts.create')
                ->select('#shipments_manifests_id_shipment_manifest', (string) $shipment->id_shipment_manifest)
                ->clear('#berat_diterima_kg')
                ->type('#berat_diterima_kg', $acceptedInput)
                ->clear('#berat_ditolak_kg')
                ->type('#berat_ditolak_kg', $rejectedInput)
                ->clear('#kadar_air_persen')
                ->type('#kadar_air_persen', '10')
                ->select('#kondisi', $expectWithinTolerance ? 'Sesuai spesifikasi' : 'Sebagian ditolak')
                ->click('form[action$="/penerimaan"] button[type="submit"]')
                ->waitUntil('window.location.pathname.match(/^\/penerimaan\/\d+$/) !== null')
                ->refresh();

            if ($expectWithinTolerance) {
                $browser->waitForText('Penerimaan berada dalam batas toleransi PO.')
                    ->assertSee('Selesai');
                if ($expectedNotaText !== null) {
                    $browser->assertSee($expectedNotaText);
                }
            } else {
                $browser->waitForText('Penerimaan di luar toleransi.')
                    ->assertSee('Selisih tonase')
                    ->assertSee('Sengketa');
            }
        });

        $order->refresh();
        $receipt = GoodsReceipt::query()
            ->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)
            ->sole();

        if ($expectWithinTolerance) {
            $this->assertSame(OrderStatus::SELESAI, $order->status);
            $this->assertSame(ToleranceStatus::DALAM, $receipt->status_toleransi);
            $this->assertEqualsWithDelta($expectedAdjustmentRp ?? 0.0, (float) $receipt->nilai_penyesuaian_rp, 0.01);
            $this->assertSame(0, Dispute::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->count());
        } else {
            $this->assertSame(OrderStatus::SENGKETA, $order->status);
            $this->assertSame(ToleranceStatus::DI_LUAR, $receipt->status_toleransi);
            $dispute = Dispute::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->sole();
            $this->assertSame(DisputeType::SELISIH_TONASE, $dispute->jenis);
        }
    }
}
