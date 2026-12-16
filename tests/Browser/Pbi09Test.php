<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Company;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('SYM-13')]
class Pbi09Test extends DuskTestCase
{
    public function test_dsk_pbi09_002_verified_seller_publishes_listing_and_appears_in_catalog(): void
    {
        $company = Company::factory()->seller()->create();
        $seller = User::factory()->seller($company)->create();
        $buyerCompany = Company::factory()->buyer()->create();
        $buyer = User::factory()->buyer($buyerCompany)->create();
        $category = Category::factory()->create([
            'wajib_sertifikat_lab' => 0,
            'is_b3_prohibited' => 0,
        ]);

        $judul = 'Serbuk Kayu Uji '.Str::upper(Str::random(6));
        $pdf = __DIR__.'/fixtures/synthetic-certificate.pdf';

        $this->browse(function (Browser $browser) use ($seller, $buyer, $category, $judul, $pdf): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('seller.listings.create')
                ->waitFor('#judul')
                ->type('#judul', $judul)
                ->select('#categories_id_categories', (string) $category->id_categories)
                ->waitFor('input[name="spesifikasi[Kadar Air]"]')
                ->type('input[name="spesifikasi[Kadar Air]"]', '8')
                ->type('input[name="spesifikasi[Tingkat Kebersihan]"]', 'Bersih')
                ->type('#volume_kg', '1000')
                ->type('#harga_per_kg', '2000')
                ->type('#lokasi', 'Bandung, Jawa Barat')
                ->type('#metode_buang_sebelumnya', 'Landfill')
                ->type('#biaya_buang_per_kg', '50')
                ->attach('#surat_non_b3', $pdf)
                ->press('Publikasikan Listing')
                ->waitForLocation('/seller/listings')
                ->assertSee('Listing sisa produksi berhasil disimpan.')
                ->assertSee($judul);

            $listing = Listing::query()->where('judul', $judul)->sole();

            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($buyer->email, 'password');

            $browser->visitRoute('catalog.show', $listing)
                ->waitForText($judul)
                ->assertSee('1.000 kg')
                ->assertSee('Rp 2.000')
                ->refresh()
                ->waitForText($judul)
                ->assertSee('Bandung, Jawa Barat');
        });

        $this->assertDatabaseHas('listings', [
            'judul' => $judul,
            'companies_id_company' => $company->id_company,
            'status' => 'PUBLISHED',
        ]);
    }

    public function test_dsk_pbi09_003_b3_prohibited_category_blocks_submission_and_shows_warning(): void
    {
        $company = Company::factory()->seller()->create();
        $seller = User::factory()->seller($company)->create();
        $b3Category = Category::factory()->b3()->create();
        $initialCount = Listing::query()->count();

        $this->browse(function (Browser $browser) use ($seller, $b3Category): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('seller.listings.create')
                ->waitFor('#categories_id_categories')
                ->select('#categories_id_categories', (string) $b3Category->id_categories)
                ->waitForText('Kategori ini dilarang pada platform SymbioNusa!')
                ->assertDisabled('button[name="status"][value="DRAF"]')
                ->assertDisabled('button[name="status"][value="PUBLISHED"]');
        });

        $this->assertSame($initialCount, Listing::query()->count());
    }

    public function test_dsk_pbi09_007_publishing_without_non_b3_statement_is_rejected(): void
    {
        $company = Company::factory()->seller()->create();
        $seller = User::factory()->seller($company)->create();
        $category = Category::factory()->create([
            'wajib_sertifikat_lab' => 0,
            'is_b3_prohibited' => 0,
        ]);
        $judul = 'Serbuk Tanpa Surat '.Str::upper(Str::random(6));

        $this->browse(function (Browser $browser) use ($seller, $category, $judul): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('seller.listings.create')
                ->waitFor('#judul')
                ->type('#judul', $judul)
                ->select('#categories_id_categories', (string) $category->id_categories)
                ->waitFor('input[name="spesifikasi[Kadar Air]"]')
                ->type('input[name="spesifikasi[Kadar Air]"]', '8')
                ->type('input[name="spesifikasi[Tingkat Kebersihan]"]', 'Bersih')
                ->type('#volume_kg', '500')
                ->type('#harga_per_kg', '1500')
                ->type('#lokasi', 'Cimahi')
                ->press('Publikasikan Listing')
                ->waitForText('Surat pernyataan material non-B3 wajib diunggah untuk mempublikasikan listing.');
        });

        $this->assertDatabaseMissing('listings', ['judul' => $judul]);
    }

    public function test_dsk_pbi09_020_unverified_seller_cannot_access_create_listing_page(): void
    {
        $company = Company::factory()->seller()->pending()->create();
        $seller = User::factory()->seller($company)->create();

        $this->browse(function (Browser $browser) use ($seller): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('seller.listings.create')
                ->waitForText('403')
                ->assertMissing('#judul');
        });
    }
}
