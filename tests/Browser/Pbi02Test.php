<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('SYM-6')]
class Pbi02Test extends DuskTestCase
{
    public function test_dsk_pbi02_057_category_with_a_published_listing_cannot_be_archived_from_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $listing = Listing::factory()->create(['categories_id_categories' => $category->id_categories]);
        $archiveForm = 'form[action="'.route('admin.categories.archive', $category).'"]';

        $this->browse(function (Browser $browser) use ($admin, $category, $archiveForm): void {
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');
            $browser->visitRoute('admin.categories.show', $category)
                ->waitForText('Kategori belum bisa diarsipkan')
                ->assertSee('Kategori masih digunakan oleh 1 listing material aktif.')
                ->assertMissing($archiveForm)
                ->refresh()
                ->waitForText('Kategori belum bisa diarsipkan')
                ->assertMissing($archiveForm);
        });

        $this->assertDatabaseHas('categories', ['id_categories' => $category->id_categories, 'status' => 'AKTIF']);
        $this->assertDatabaseHas('listings', [
            'id_listings' => $listing->id_listings,
            'categories_id_categories' => $category->id_categories,
            'status' => 'PUBLISHED',
        ]);
    }

    public function test_dsk_pbi02_002_admin_creates_a_subcategory_under_an_active_parent(): void
    {
        $admin = User::factory()->admin()->create();
        $parent = Category::factory()->create();
        $name = 'Katun '.Str::upper(Str::random(8));

        $this->browse(function (Browser $browser) use ($admin, $parent, $name): void {
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');
            $browser->visitRoute('admin.categories.create')
                ->waitFor('#category-form')
                ->type('#nama', $name)
                ->select('#categories_id_categories', (string) $parent->id_categories)
                ->type('#toleransi_susut_persen', '5')
                ->type('#kadar_air_maks_persen', '20')
                ->type('#toleransi_kadar_air_poin', '2')
                ->select('#tingkat_risiko', 'RENDAH')
                ->click('#category-form button[type="submit"]')
                ->waitForText("Kategori '{$name}' berhasil ditambahkan.")
                ->clickLink($name)
                ->waitForText('Templat spesifikasi')
                ->refresh()
                ->waitForText($name)
                ->clickLink('Edit Kategori')
                ->waitFor('#category-form')
                ->assertSelected('#categories_id_categories', (string) $parent->id_categories);
        });

        $child = Category::query()->where('nama', $name)->sole();
        $this->assertEquals($parent->id_categories, $child->categories_id_categories);
    }
}
