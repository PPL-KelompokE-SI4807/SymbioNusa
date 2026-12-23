<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\KeepsDuskViewport;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('SYM-6')]
class Pbi02Test extends DuskTestCase
{
    use KeepsDuskViewport;

    public function test_dsk_pbi02_053_lab_certificate_requirement_persists_after_edit(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['wajib_sertifikat_lab' => false]);

        $this->browse(function (Browser $browser) use ($admin, $category): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.categories.edit', $category)
                ->check('#wajib_sertifikat_lab')
                ->press('Simpan Perubahan')
                ->waitForText("Kategori '{$category->nama}' berhasil diperbarui.")
                ->visitRoute('admin.categories.edit', $category)
                ->assertChecked('#wajib_sertifikat_lab');
        });

        $this->assertTrue($category->fresh()->wajib_sertifikat_lab);
    }

    public function test_dsk_pbi02_054_b3_category_disables_the_seller_listing_form(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->seller()->create();
        $category = Category::factory()->create(['is_b3_prohibited' => false]);
        $allowed = Category::factory()->create(['is_b3_prohibited' => false]);

        $this->browse(function (Browser $browser) use ($admin, $seller, $category, $allowed): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.categories.edit', $category)
                ->check('#is_b3_prohibited')
                ->press('Simpan Perubahan')
                ->waitForText("Kategori '{$category->nama}' berhasil diperbarui.")
                ->loginAs($seller)
                ->visitRoute('seller.listings.create')
                ->waitFor('#categories_id_categories')
                ->select('#categories_id_categories', (string) $allowed->getKey())
                ->assertEnabled('button[name="status"][value="DRAF"]')
                ->select('#categories_id_categories', (string) $category->getKey())
                ->waitForText('Kategori ini dilarang pada platform SymbioNusa!')
                ->assertDisabled('button[name="status"][value="DRAF"]')
                ->assertDisabled('button[name="status"][value="PUBLISHED"]');
        });

        $this->assertTrue($category->fresh()->is_b3_prohibited);
    }

    public function test_dsk_pbi02_055_archived_category_can_be_restored_and_filtered_as_active(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->archived()->create();

        $this->browse(function (Browser $browser) use ($admin, $category): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.categories.show', $category)
                ->press('Aktifkan Kembali')
                ->waitForText("Kategori '{$category->nama}' berhasil diaktifkan kembali.")
                ->visit(route('admin.categories.index', ['status' => 'AKTIF', 'q' => $category->nama]))
                ->assertSelected('#status-filter', 'AKTIF')
                ->assertSee($category->nama);
        });

        $this->assertSame('AKTIF', $category->fresh()->status);
    }

    public function test_dsk_pbi02_056_active_subcategory_blocks_archiving_its_parent(): void
    {
        $admin = User::factory()->admin()->create();
        $parent = Category::factory()->create();
        Category::factory()->create(['categories_id_categories' => $parent->getKey()]);

        $this->browse(function (Browser $browser) use ($admin, $parent): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.categories.show', $parent)
                ->waitForText('Kategori belum bisa diarsipkan')
                ->assertMissing('form[action="'.route('admin.categories.archive', $parent).'"]');
        });

        $this->assertSame('AKTIF', $parent->fresh()->status);
    }

    public function test_dsk_pbi02_058_unused_category_can_be_archived_and_filtered_as_archived(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->browse(function (Browser $browser) use ($admin, $category): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.categories.show', $category)
                ->press('Arsipkan')
                ->acceptDialog()
                ->waitForText("Kategori '{$category->nama}' berhasil diarsipkan.")
                ->visit(route('admin.categories.index', ['status' => 'ARSIP', 'q' => $category->nama]))
                ->assertSelected('#status-filter', 'ARSIP')
                ->assertSee($category->nama);
        });

        $this->assertSame('ARSIP', $category->fresh()->status);
    }

    public function test_dsk_pbi02_059_only_new_purchase_orders_copy_the_edited_tolerance(): void
    {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create();
        $category = Category::factory()->create(['toleransi_susut_persen' => '5.00']);
        $listing = Listing::factory()->create(['categories_id_categories' => $category->getKey()]);
        [$firstRfq, $nextRfq] = RfqContract::factory()->count(2)->disepakati(100)->create([
            'listings_id_listings' => $listing->getKey(),
            'companies_id_company' => $buyer->id_company,
        ])->all();

        $this->browse(function (Browser $browser) use ($admin, $buyer, $category, $firstRfq, $nextRfq): void {
            $browser->loginAs($buyer)
                ->visit(route('po.create', ['rfq_id' => $firstRfq->getKey()]))
                ->select('#rfq_contracts_id_rfq_contract', (string) $firstRfq->getKey())
                ->press('Simpan Draf')
                ->waitForText('Snapshot Toleransi Mutu & Tonase Kategori');

            $browser->loginAs($admin)
                ->visitRoute('admin.categories.edit', $category)
                ->type('#toleransi_susut_persen', '7')
                ->press('Simpan Perubahan')
                ->waitForText("Kategori '{$category->nama}' berhasil diperbarui.");

            $browser->loginAs($buyer)
                ->visit(route('po.create', ['rfq_id' => $nextRfq->getKey()]))
                ->select('#rfq_contracts_id_rfq_contract', (string) $nextRfq->getKey())
                ->press('Simpan Draf')
                ->waitForText('Snapshot Toleransi Mutu & Tonase Kategori')
                ->assertSee('7%');

            $firstOrder = PurchaseOrder::where('rfq_contracts_id_rfq_contract', $firstRfq->getKey())->sole();
            $browser->visitRoute('po.show', $firstOrder)->assertSee('5%');

            $this->assertSame('5.00', $firstOrder->toleransi_persen);
            $this->assertSame('7.00', PurchaseOrder::where('rfq_contracts_id_rfq_contract', $nextRfq->getKey())->sole()->toleransi_persen);
        });
    }

    public function test_dsk_pbi02_060_out_of_range_shrinkage_cannot_replace_saved_tolerance(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['toleransi_susut_persen' => '5.00']);

        $this->browse(function (Browser $browser) use ($admin, $category): void {
            $browser->loginAs($admin)
                ->visitRoute('admin.categories.edit', $category)
                ->type('#toleransi_susut_persen', '101')
                ->press('Simpan Perubahan')
                ->assertRouteIs('admin.categories.edit', $category)
                ->assertFocused('#toleransi_susut_persen');

            $this->assertSame([true], $browser->script('return document.querySelector("#toleransi_susut_persen").validity.rangeOverflow;'));
        });

        $this->assertSame('5.00', $category->fresh()->toleransi_susut_persen);
    }

    public function test_dsk_pbi02_061_guest_cannot_open_the_admin_page(): void
    {
        $privateValue = Category::factory()->create()->nama;

        $this->browse(function (Browser $browser) use ($privateValue): void {
            $browser->logout()
                ->visitRoute('admin.categories.index')
                ->assertRouteIs('login')
                ->assertDontSee($privateValue);
        });
    }

    public function test_dsk_pbi02_062_buyer_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->buyer()->create());
    }

    public function test_dsk_pbi02_063_seller_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->seller()->create());
    }

    public function test_dsk_pbi02_064_inspector_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->inspector()->create());
    }

    private function assertAdminPageForbidden(User $user): void
    {
        $privateValue = Category::factory()->create()->nama;

        $this->browse(function (Browser $browser) use ($user, $privateValue): void {
            $browser->loginAs($user)
                ->visitRoute('admin.categories.index')
                ->assertRouteIs('admin.categories.index')
                ->assertSee('403')
                ->assertDontSee($privateValue)
                ->assertMissing('a[href="'.route('admin.categories.create').'"]');
        });
    }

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
                ->visit(route('admin.categories.index', ['q' => $name]))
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
