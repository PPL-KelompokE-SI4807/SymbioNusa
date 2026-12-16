<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\DocumentVerification;
use App\Models\OrderStatusHistory;
use App\Models\ShipmentManifest;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

/**
 * Tes browser PBI-11 (SYM-15): Pengiriman & Manifes Angkut — skenario prioritas P0.
 */
#[Group('SYM-15')]
class Pbi11Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi11_004_seller_dapat_menerbitkan_manifes_dari_draf(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification($seller['user']->company, $buyer['user']->company);

        $shipment = ShipmentManifest::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'armada' => 'Truk',
            'plat' => 'D 1234 ABC',
            'sopir' => 'Rudi',
            'rute' => 'Bandung–Bekasi',
            'berat_dikirim_kg' => '1000.00',
            'status' => ShipmentStatus::DRAF,
            'no_manifes' => null,
        ]);

        $this->browse(function (Browser $browser) use ($seller, $shipment): void {
            $this->signInActor($browser, $seller);

            $browser->visitRoute('shipments.show', $shipment)
                ->assertSee('Draf')
                ->click('form[action$="/terbitkan"] button[type="submit"]')
                ->acceptDialog()
                ->waitForLocation("/pengiriman/{$shipment->id_shipment_manifest}")
                ->refresh()
                ->waitForText('Dalam Perjalanan')
                ->assertSee('MNF-');
        });

        $shipment->refresh();
        $order->refresh();

        $this->assertSame(ShipmentStatus::DALAM_PERJALANAN, $shipment->status);
        $this->assertNotNull($shipment->no_manifes);
        $this->assertStringStartsWith('MNF-', $shipment->no_manifes);
        $this->assertSame(OrderStatus::DALAM_PENGIRIMAN, $order->status);

        $histories = OrderStatusHistory::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->where('ke', OrderStatus::DALAM_PENGIRIMAN->value)
            ->get();
        $this->assertCount(1, $histories);
        $this->assertSame(OrderStatus::DIBAYAR->value, $histories->first()->dari);
    }

    public function test_dsk_pbi11_005_seller_dapat_membuat_dan_menerbitkan_manifes_langsung(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification($seller['user']->company, $buyer['user']->company);
        $jadwal = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        $this->browse(function (Browser $browser) use ($seller, $order, $jadwal): void {
            $this->signInActor($browser, $seller);

            $browser->visitRoute('shipments.create')
                ->select('#purchase_orders_id_purchase_order', (string) $order->id_purchase_order)
                ->type('#armada', 'Truk')
                ->type('#plat', 'D 1234 ABC')
                ->type('#sopir', 'Rudi');

            $browser->script([
                "const el = document.querySelector('#jadwal'); el.value = '{$jadwal}'; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));",
            ]);

            $browser->type('#rute', 'Bandung–Bekasi')
                ->clear('#berat_dikirim_kg')
                ->type('#berat_dikirim_kg', '1000')
                ->click('button[name="aksi"][value="terbitkan"]')
                ->acceptDialog()
                ->waitUntil('window.location.pathname.match(/^\/pengiriman\/\d+$/) !== null')
                ->refresh()
                ->waitForText('Dalam Perjalanan')
                ->assertSee('MNF-')
                ->assertSee('D 1234 ABC');
        });

        $created = ShipmentManifest::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->sole();
        $this->assertSame(ShipmentStatus::DALAM_PERJALANAN, $created->status);
        $this->assertNotNull($created->no_manifes);
    }

    public function test_dsk_pbi11_006_po_belum_dibayar_tidak_tersedia_di_pilihan_pengiriman(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $readyOrder = $this->makeOrderWithVerification($seller['user']->company, $buyer['user']->company);
        $unpaidOrder = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::INVOICED]
        );

        $this->browse(function (Browser $browser) use ($seller, $readyOrder, $unpaidOrder): void {
            $this->signInActor($browser, $seller);

            $browser->visitRoute('shipments.create')
                ->assertPresent("#purchase_orders_id_purchase_order option[value=\"{$readyOrder->id_purchase_order}\"]")
                ->assertMissing("#purchase_orders_id_purchase_order option[value=\"{$unpaidOrder->id_purchase_order}\"]")
                ->assertDontSee($unpaidOrder->formattedNumber());
        });
    }

    public function test_dsk_pbi11_007_po_verifikasi_ditolak_tidak_tersedia_di_pilihan_pengiriman(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $readyOrder = $this->makeOrderWithVerification($seller['user']->company, $buyer['user']->company);
        $rejectedOrder = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::DIBAYAR],
            DocumentVerification::STATUS_DITOLAK
        );

        $this->browse(function (Browser $browser) use ($seller, $readyOrder, $rejectedOrder): void {
            $this->signInActor($browser, $seller);

            $browser->visitRoute('shipments.create')
                ->assertPresent("#purchase_orders_id_purchase_order option[value=\"{$readyOrder->id_purchase_order}\"]")
                ->assertMissing("#purchase_orders_id_purchase_order option[value=\"{$rejectedOrder->id_purchase_order}\"]")
                ->assertDontSee($rejectedOrder->formattedNumber());
        });
    }

    public function test_dsk_pbi11_015_buyer_dapat_membuka_manifes_angkut_terbit(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::DALAM_PENGIRIMAN]
        );
        $shipment = ShipmentManifest::factory()->dalamPerjalanan()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'armada' => 'Truk',
            'plat' => 'D 1234 ABC',
            'sopir' => 'Rudi',
            'rute' => 'Bandung–Bekasi',
            'berat_dikirim_kg' => '1000.00',
        ]);
        $listingTitle = $order->rfqContract->listing->judul;

        $this->browse(function (Browser $browser) use ($buyer, $seller, $shipment, $listingTitle): void {
            $this->signInActor($browser, $buyer);

            $manifestSelector = "a[href$=\"/pengiriman/{$shipment->id_shipment_manifest}/manifes\"]";

            $browser->visitRoute('shipments.show', $shipment)
                ->waitForText('Buka manifes angkut')
                ->assertPresent($manifestSelector);

            $originalWindow = $browser->driver->getWindowHandle();
            $beforeHandles = $browser->driver->getWindowHandles();

            // Klik tombol UI target="_blank" alih-alih mengunjungi route langsung agar href dan tab baru ikut teruji.
            $browser->click($manifestSelector)
                ->waitUsing(5, 100, fn () => count($browser->driver->getWindowHandles()) > count($beforeHandles));

            $afterHandles = $browser->driver->getWindowHandles();
            $openedHandles = array_values(array_diff($afterHandles, $beforeHandles));
            $this->assertNotEmpty($openedHandles);

            try {
                $browser->driver->switchTo()->window($openedHandles[0]);

                $browser->waitForText('Manifes Angkut')
                    ->assertPathIs("/pengiriman/{$shipment->id_shipment_manifest}/manifes")
                    ->assertSee($shipment->no_manifes)
                    ->assertSee($seller['user']->company->nama)
                    ->assertSee($buyer['user']->company->nama)
                    ->assertSee($listingTitle)
                    ->assertSee('1.000 kg')
                    ->assertSee('D 1234 ABC')
                    ->assertSee('Disetujui')
                    ->assertPresent('button[onclick*="window.print"]');

                // barryvdh/laravel-dompdf belum terpasang sehingga manifes berupa halaman cetak HTML (window.print()).
                // Uji hasil cetak PDF lewat endpoint W3C WebDriver (/session/:sessionId/print) pada tab manifes dari UI.
                $pdfBase64 = $browser->driver->executeCustomCommand('/session/:sessionId/print', 'POST', []);
                $this->assertIsString($pdfBase64);
                $pdfBinary = base64_decode($pdfBase64, true);
                $this->assertIsString($pdfBinary);
                $this->assertStringStartsWith('%PDF-', $pdfBinary);
                $this->assertGreaterThan(1024, strlen($pdfBinary));
            } finally {
                if (in_array($openedHandles[0], $browser->driver->getWindowHandles(), true)) {
                    $browser->driver->switchTo()->window($openedHandles[0]);
                    $browser->driver->close();
                }
                $browser->driver->switchTo()->window($originalWindow);
            }
        });
    }

    public function test_dsk_pbi11_021_seller_menandai_tiba_lalu_buyer_melihatnya_di_form_penerimaan(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::DALAM_PENGIRIMAN]
        );
        $shipment = ShipmentManifest::factory()->dalamPerjalanan()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);

        $this->browse(function (Browser $browser) use ($seller, $buyer, $shipment): void {
            $this->signInActor($browser, $seller);

            $browser->visitRoute('shipments.show', $shipment)
                ->click('form[action$="/tiba"] button[type="submit"]')
                ->acceptDialog()
                ->waitForLocation("/pengiriman/{$shipment->id_shipment_manifest}")
                ->refresh()
                ->waitForText('Tiba');

            $this->signInActor($browser, $buyer);

            $browser->visitRoute('goods-receipts.create')
                ->assertPresent("#shipments_manifests_id_shipment_manifest option[value=\"{$shipment->id_shipment_manifest}\"]");
        });

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::TIBA, $shipment->status);
    }
}
