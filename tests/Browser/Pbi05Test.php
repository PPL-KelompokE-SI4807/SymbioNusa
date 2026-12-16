<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-9')]
class Pbi05Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi05_001_draft_copies_tolerances_without_reserving_stock(): void
    {
        $this->createDraft(false);
    }

    public function test_dsk_pbi05_029_sent_order_cannot_be_deleted(): void
    {
        $this->createDraft(true);
    }

    private function createDraft(bool $send): void
    {
        $buyer = $this->makeActor('BUYER');
        $category = Category::factory()->create(['toleransi_susut_persen' => 5, 'kadar_air_maks_persen' => 20, 'toleransi_kadar_air_poin' => 2]);
        $listing = Listing::factory()->create(['judul' => 'Kain '.uniqid(), 'stok_kg' => 1000, 'volume_kg' => 1000, 'harga_per_kg' => 600, 'categories_id_categories' => $category->getKey()]);
        $rfq = RfqContract::factory()->disepakati(800, 600)->create(['listings_id_listings' => $listing->getKey(), 'companies_id_company' => $buyer['user']->id_company]);
        $this->browse(function (Browser $b) use ($buyer, $listing, $rfq, $send) {
            $this->signInActor($b, $buyer);
            $b->visit('/po/create')->select('#rfq_contracts_id_rfq_contract', (string) $rfq->getKey())
                ->waitForText('480.000')->assertSee('800')->assertSee('600')->type('#jarak_km', '25.5')
                ->click('button[name=action][value=draft]')->waitForText('berhasil disimpan sebagai draf');
            $po = PurchaseOrder::where('rfq_contracts_id_rfq_contract', $rfq->getKey())->sole();
            $path = '/po/'.$po->getKey();
            $b->assertPathIs($path)->refresh()->assertSee('480.000')->assertSee('Hapus Draf PO');
            $this->assertSame(OrderStatus::DRAFT, $po->status);
            $this->assertEquals(480000, $po->totalNominal());
            $this->assertEquals(25.5, $po->jarak_km);
            $this->assertEquals(5, $po->toleransi_persen);
            $this->assertEquals(20, $po->kadar_air_maks_persen);
            $this->assertEquals(2, $po->toleransi_kadar_air_poin);
            if ($send) {
                $b->click('form[action$="/send"] button')->waitForText('berhasil dikirim ke Seller')
                    ->refresh()->assertSee('Menunggu Konfirmasi')->assertDontSee('Hapus Draf PO')
                    ->assertNotPresent('form[action$="'.$path.'"] input[value="DELETE"]')->screenshot('DSK-PBI05-029');
                $this->assertSame(OrderStatus::MENUNGGU_KONFIRMASI, $po->refresh()->status);
            } else {
                $b->screenshot('DSK-PBI05-001');
            }
            $this->assertEquals(1000, $listing->refresh()->stok_kg);
        });
    }
}
