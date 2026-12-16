<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Watchlist;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-20')]
class Pbi16Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi16_001_buyer_reopens_all_saved_criteria(): void
    {
        $buyer = $this->makeActor('BUYER');
        $category = Category::factory()->create();
        $criteria = ['kategori' => $category->getKey(), 'wilayah' => 'Bandung', 'volume_min' => 100, 'volume_max' => 200, 'harga_min' => 1000, 'harga_max' => 2000];

        $this->browse(function (Browser $browser) use ($buyer, $criteria): void {
            $this->signInActor($browser, $buyer);
            $browser->visitRoute('watchlists.create')->select('#kategori', (string) $criteria['kategori']);
            foreach (array_slice($criteria, 1) as $key => $value) {
                $browser->type('#'.$key, (string) $value);
            }
            $browser->check('#aktif')->press('Simpan Pantauan')->waitForText('Pantauan ditambahkan.');
            $watch = Watchlist::where('users_id_user', $buyer['user']->getKey())->sole();
            $this->assertTrue($watch->aktif);
            $this->assertEquals($criteria, $watch->kriteria);
            $browser->visitRoute('watchlists.edit', $watch)->refresh()->assertChecked('#aktif')
                ->assertSelected('#kategori', (string) $criteria['kategori']);
            foreach (array_slice($criteria, 1) as $key => $value) {
                $browser->assertValue('#'.$key, (string) $value);
            }
        });
    }

    public function test_dsk_pbi16_007_colleague_cannot_edit_private_watchlist(): void
    {
        $owner = $this->makeActor('BUYER')['user'];
        $colleague = $this->makeActor('BUYER', $owner->company);
        $watch = Watchlist::factory()->for($owner, 'user')->create();

        $this->browse(function (Browser $browser) use ($colleague, $watch): void {
            $this->signInActor($browser, $colleague);
            $browser->visitRoute('watchlists.edit', $watch)->assertSee('403')->assertMissing('#wilayah');
        });
    }
}
