<?php

namespace Tests\Browser;

use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use App\Enums\OrderStatus;
use App\Models\Dispute;
use App\Models\GoodsReceipt;
use App\Models\ImpactFactor;
use App\Models\ImpactLog;
use App\Models\ShipmentManifest;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

/**
 * Tes browser PBI-13 (SYM-17): Sengketa & Klaim Ketidaksesuaian — skenario prioritas P0.
 */
#[Group('SYM-17')]
class Pbi13Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi13_001_buyer_membuka_tiket_dengan_bukti_lalu_seller_dapat_melihatnya(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::SELESAI]
        );
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);
        GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '1000.00',
            'waktu' => now()->subDay()->setTime(10, 0),
        ]);

        $pdfPath = $this->makeTempPdf('sampel.pdf');
        $expectedPdfBytes = file_get_contents($pdfPath);
        $this->assertIsString($expectedPdfBytes);

        try {
            $this->browse(function (Browser $browser) use ($buyer, $seller, $order, $pdfPath, $expectedPdfBytes): void {
                $this->signInActor($browser, $buyer);

                $browser->visitRoute('disputes.create')
                    ->select('#purchase_orders_id_purchase_order', (string) $order->id_purchase_order)
                    ->select('#jenis', DisputeType::MUTU->value)
                    ->type('#deskripsi', 'Sampel berbeda')
                    ->attach('#bukti', $pdfPath)
                    ->click('form[action$="/sengketa"] button[type="submit"]')
                    ->waitUntil('window.location.pathname.match(/^\/sengketa\/\d+$/) !== null')
                    ->refresh()
                    ->waitForText('Sampel berbeda')
                    ->assertSee('Unduh bukti laporan')
                    ->assertSee('Dibuka');

                $dispute = Dispute::query()
                    ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
                    ->sole();

                $this->signInActor($browser, $seller);

                $evidenceSelector = "a[href$=\"/sengketa/{$dispute->id_dispute}/bukti\"]";

                $browser->visitRoute('disputes.show', $dispute)
                    ->waitForText('Sampel berbeda')
                    ->assertSee('Unduh bukti laporan')
                    ->assertSee($dispute->evidenceFileName())
                    ->assertPresent($evidenceSelector);

                // Ikuti href unduhan pada sesi Seller dan cocokkan nama serta isi berkas dengan fixture PDF asli.
                $downloaded = $browser->driver->executeAsyncScript(<<<'JS'
                    const selector = arguments[0];
                    const done = arguments[arguments.length - 1];
                    const link = document.querySelector(selector);
                    if (!link) {
                        done({ error: 'Link not found' });
                        return;
                    }
                    fetch(link.href, { credentials: 'same-origin' })
                        .then(async (res) => {
                            const buf = await res.arrayBuffer();
                            const bytes = new Uint8Array(buf);
                            let bin = '';
                            for (let i = 0; i < bytes.length; i++) {
                                bin += String.fromCharCode(bytes[i]);
                            }
                            done({
                                status: res.status,
                                disposition: res.headers.get('content-disposition') || '',
                                base64: btoa(bin),
                            });
                        })
                        .catch((err) => done({ error: String(err) }));
                JS, [$evidenceSelector]);

                $this->assertIsArray($downloaded);
                $this->assertArrayNotHasKey('error', $downloaded);
                $this->assertSame(200, $downloaded['status']);
                $this->assertStringContainsString($dispute->evidenceFileName(), $downloaded['disposition']);
                $this->assertSame($expectedPdfBytes, base64_decode($downloaded['base64'], true));
            });
        } finally {
            @unlink($pdfPath);
        }

        $dispute = Dispute::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->sole();

        $this->assertSame(DisputeStatus::DIBUKA, $dispute->status);
        $this->assertSame(DisputeType::MUTU, $dispute->jenis);
        $this->assertNotNull($dispute->bukti_url);
    }

    public function test_dsk_pbi13_009_seller_mengirim_tanggapan_lalu_buyer_melihat_diproses(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::SELESAI]
        );
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);
        GoodsReceipt::factory()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '1000.00',
            'waktu' => now()->subDay()->setTime(10, 0),
        ]);
        $dispute = Dispute::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $buyer['user']->id_company,
            'jenis' => DisputeType::MUTU,
            'deskripsi' => 'Sampel berbeda',
            'status' => DisputeStatus::DIBUKA,
        ]);

        $this->browse(function (Browser $browser) use ($seller, $buyer, $dispute): void {
            $this->signInActor($browser, $seller);

            $browser->visitRoute('disputes.show', $dispute)
                ->type('#tanggapan', 'Mohon periksa ulang')
                ->click("form[action$=\"/sengketa/{$dispute->id_dispute}/tanggapi\"] button[type=\"submit\"]")
                ->waitForLocation("/sengketa/{$dispute->id_dispute}")
                ->refresh()
                ->waitForText('Mohon periksa ulang')
                ->assertSee('Diproses');

            $this->signInActor($browser, $buyer);

            $browser->visitRoute('disputes.show', $dispute)
                ->waitForText('Mohon periksa ulang')
                ->assertSee('Diproses');
        });

        $dispute->refresh();
        $this->assertSame(DisputeStatus::DIPROSES, $dispute->status);
    }

    public function test_dsk_pbi13_016_admin_memutus_penyesuaian_harga_menyelesaikan_tiket_dan_po(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $admin = $this->makeActor('ADMIN');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::SENGKETA]
        );
        ImpactFactor::factory()->create([
            'categories_id_categories' => $order->rfqContract->listing->categories_id_categories,
            'aktif' => true,
        ]);
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);
        $receipt = GoodsReceipt::factory()->diLuarToleransi()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '940.00',
            'waktu' => now()->subDay()->setTime(10, 0),
        ]);
        $dispute = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $buyer['user']->id_company,
            'jenis' => DisputeType::SELISIH_TONASE,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $dispute): void {
            $this->signInActor($browser, $admin);

            $browser->visitRoute('disputes.show', $dispute)
                ->select('#keputusan', 'PENYESUAIAN_HARGA')
                ->clear('#nilai_penyesuaian_rp')
                ->type('#nilai_penyesuaian_rp', '50000')
                ->type('#dasar_putusan', 'Putusan penyesuaian berdasarkan berita acara.')
                ->click("form[action$=\"/sengketa/{$dispute->id_dispute}/putusan\"] button[type=\"submit\"]")
                ->waitForLocation("/sengketa/{$dispute->id_dispute}")
                ->refresh()
                ->waitForText('Putusan Admin')
                ->assertSee('Putusan penyesuaian berdasarkan berita acara.')
                ->assertSee('Selesai');
        });

        $dispute->refresh();
        $order->refresh();
        $receipt->refresh();

        $this->assertSame(DisputeStatus::SELESAI, $dispute->status);
        $this->assertSame(OrderStatus::SELESAI, $order->status);
        $this->assertSame(50000.0, (float) $receipt->nilai_penyesuaian_rp);
        $this->assertSame(1, ImpactLog::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->count());
    }

    public function test_dsk_pbi13_017_admin_memutus_pembatalan_mengembalikan_stok_sekali(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $admin = $this->makeActor('ADMIN');
        $order = $this->makeOrderWithVerification(
            $seller['user']->company,
            $buyer['user']->company,
            ['status' => OrderStatus::SENGKETA],
            listingStockKg: 500.00
        );
        $listing = $order->rfqContract->listing;
        $shipment = ShipmentManifest::factory()->tiba()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'berat_dikirim_kg' => '1000.00',
        ]);
        GoodsReceipt::factory()->diLuarToleransi()->create([
            'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
            'berat_diterima_kg' => '940.00',
            'waktu' => now()->subDay()->setTime(10, 0),
        ]);
        $dispute = Dispute::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'companies_id_company' => $buyer['user']->id_company,
            'jenis' => DisputeType::MUTU,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $dispute): void {
            $this->signInActor($browser, $admin);

            $browser->visitRoute('disputes.show', $dispute)
                ->select('#keputusan', 'PEMBATALAN_TRANSAKSI')
                ->waitUntilMissing('#nilai_penyesuaian_rp')
                ->type('#dasar_putusan', 'Transaksi dibatalkan sesuai berita acara.')
                ->click("form[action$=\"/sengketa/{$dispute->id_dispute}/putusan\"] button[type=\"submit\"]")
                ->waitForLocation("/sengketa/{$dispute->id_dispute}")
                ->refresh()
                ->waitForText('Putusan Admin')
                ->assertSee('Transaksi dibatalkan sesuai berita acara.')
                ->assertSee('Dibatalkan');
        });

        $dispute->refresh();
        $order->refresh();
        $listing->refresh();

        $this->assertSame(DisputeStatus::SELESAI, $dispute->status);
        $this->assertSame(OrderStatus::DIBATALKAN, $order->status);
        $this->assertEqualsWithDelta(1500.00, (float) $listing->stok_kg, 0.01);
    }
}
