<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Company;
use App\Models\DemandRequest;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-18')]
class Pbi14Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi14_001_one_time_demand_reaches_seller_board(): void
    {
        $buyer = $this->makeActor('BUYER', Company::factory()->buyer()->create(['alamat' => 'Kota Bandung']));
        $seller = $this->makeActor('SELLER');
        $category = Category::factory()->create(['spec_schema' => [
            ['nama' => 'warna', 'tipe' => 'text', 'wajib' => true],
        ]]);
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $this->browse(function (Browser $browser) use ($buyer, $category, $tomorrow): void {
            $this->signInActor($browser, $buyer);
            $browser->visitRoute('buyer.demands.create')
                ->select('#categories_id_categories', (string) $category->getKey())
                ->waitFor('#specs-fields input[name="spesifikasi_min[warna]"]')
                ->type('#specs-fields input', 'biru')->type('#volume_kg', '100')
                ->type('#harga_maks', '2000')->select('#frekuensi', 'SEKALI')
                ->value('#berlaku_sampai', $tomorrow);
            $browser->click('#demand-form button[value="publish"]')->waitForLocation('/buyer/kebutuhan')
                ->assertSee($category->nama)->refresh()->assertSee($category->nama);
        });

        $demand = DemandRequest::where('companies_id_company', $buyer['user']->id_company)->sole();
        $this->assertSame('TERBUKA', $demand->status->value);
        $this->assertSame('SEKALI', $demand->frekuensi->value);
        $this->assertSame('biru', $demand->spesifikasi_min['warna']);
        $this->assertSame($tomorrow, $demand->berlaku_sampai->toDateString());

        $this->browse(function (Browser $browser) use ($seller, $category, $demand): void {
            $this->signInActor($browser, $seller);
            $card = 'section[data-card]:has(a[href="'.route('seller.demands.show', $demand).'"])';
            $browser->visitRoute('seller.demands.index')
                ->assertSeeIn($card, $category->nama)
                ->assertSeeIn($card, 'Sekali');
        });
    }

    public function test_dsk_pbi14_010_b3_is_excluded_from_category_options(): void
    {
        $buyer = $this->makeActor('BUYER');
        $allowed = Category::factory()->create();
        $blocked = Category::factory()->b3()->create();

        $this->browse(function (Browser $browser) use ($buyer, $allowed, $blocked): void {
            $this->signInActor($browser, $buyer);
            $browser->visitRoute('buyer.demands.create')
                ->assertSelectHasOption('#categories_id_categories', (string) $allowed->getKey())
                ->assertSelectMissingOption('#categories_id_categories', (string) $blocked->getKey());
        });
    }
}
