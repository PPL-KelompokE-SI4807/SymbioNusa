<?php

namespace Tests\Browser;

use App\Enums\RfqStatus;
use App\Models\Listing;
use App\Models\RfqContract;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-8')]
class Pbi04Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi04_001_buyer_submits_rfq(): void
    {
        $this->submitOffer(true);
    }

    public function test_dsk_pbi04_058_buyer_cannot_accept_own_offer(): void
    {
        $this->submitOffer(false);
    }

    private function submitOffer(bool $checkSeller): void
    {
        $buyer = $this->makeActor('BUYER');
        $seller = $this->makeActor('SELLER');
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller['user']->id_company,
            'judul' => 'Kain '.uniqid(),
            'stok_kg' => 1000, 'volume_kg' => 1000, 'harga_per_kg' => 600,
        ]);
        $this->browse(function (Browser $b) use ($buyer, $seller, $listing, $checkSeller) {
            $this->signInActor($b, $buyer);
            $b->visit('/rfq/create')->select('#listings_id_listings', (string) $listing->getKey())
                ->waitFor('#volume_kg')->assertQueryStringHas('listing_id', (string) $listing->getKey())
                ->type('#volume_kg', '800')->type('#harga_per_kg', '600')->select('#tenggat_hari', '3')
                ->type('#catatan', 'Kering')->click('form[action$="/rfq"] button[type=submit]')
                ->waitForText('Pengajuan RFQ berhasil');
            $rfq = RfqContract::where('listings_id_listings', $listing->getKey())->sole();
            $path = '/rfq/'.$rfq->getKey();
            $b->assertPathIs($path)->refresh()->assertSee('Kering');
            $this->assertSame(RfqStatus::TERBUKA, $rfq->status);
            $this->assertSame($buyer['user']->id_company, $rfq->companies_id_company);
            $this->assertEqualsWithDelta(now()->addDays(3)->timestamp, $rfq->tenggat->timestamp, 60);
            $offer = $rfq->offers()->sole();
            $this->assertEquals(800, $offer->volume_kg);
            $this->assertEquals(600, $offer->harga_per_kg);
            $accept = 'form[action="'.$b->driver->getCurrentURL().'/accept"]';
            if (! $checkSeller) {
                $b->assertPresent('form[action$="/withdraw"]')->assertNotPresent($accept)->screenshot('DSK-PBI04-058');

                return;
            }
            foreach ([$buyer, $seller] as $actor) {
                $this->signInActor($b, $actor);
                $b->visit('/rfq')->click('[data-table] a[href$="'.$path.'"]')->waitForLocation($path)->assertSee('Kering');
            }
            $b->assertPresent($accept)->screenshot('DSK-PBI04-001');
        });
    }
}
