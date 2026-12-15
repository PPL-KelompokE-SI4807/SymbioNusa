<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('dusk-pilot')]
class PilotTest extends DuskTestCase
{
    #[Group('SYM-1')]
    public function test_dsk_fnd01_001_admin_can_log_in_and_reload_dashboard(): void
    {
        $this->browse(function (Browser $browser): void {
            $admin = $this->signInAsAdmin($browser);

            $browser->assertSee($admin->nama)
                ->refresh()
                ->waitForText($admin->nama)
                ->assertRouteIs('dashboard')
                ->assertPresent('a[href="'.route('admin.categories.index').'"]');
        });
    }

    #[Group('SYM-6')]
    public function test_dsk_pbi02_001_admin_can_save_category_with_required_parameter(): void
    {
        $name = 'Kain Pilot '.Str::lower(Str::random(8));

        $this->browse(function (Browser $browser) use ($name): void {
            $this->signInAsAdmin($browser);
            $this->fillCategory($browser, $name);

            $browser->click('#category-form button[type="submit"]')
                ->waitForLocation('/admin/kategori')
                ->assertSee("Kategori '{$name}' berhasil ditambahkan.")
                ->clickLink($name)
                ->waitForText('Templat spesifikasi')
                ->refresh()
                ->waitForText($name)
                ->assertSee('5,00%')
                ->assertSee('20,00%')
                ->assertSee('2,00 poin')
                ->with('[data-table][aria-label="Parameter templat spesifikasi"]', function (Browser $table): void {
                    $table->assertSee('Ukuran')->assertSee('Angka')->assertSee('cm')->assertSee('Wajib');
                })
                ->clickLink('Edit Kategori')
                ->waitFor('#category-form')
                ->assertInputValue('#nama', $name)
                ->assertSelected('#categories_id_categories', '')
                ->assertInputValue('#param-nama-1', 'Ukuran');
        });

        $category = Category::query()->where('nama', $name)->sole();
        $this->assertNull($category->categories_id_categories);
        $this->assertEquals(5, $category->toleransi_susut_persen);
        $this->assertEquals(20, $category->kadar_air_maks_persen);
        $this->assertEquals(2, $category->toleransi_kadar_air_poin);
        $this->assertEquals([
            ['nama' => 'Ukuran', 'tipe' => 'number', 'satuan' => 'cm', 'wajib' => true],
        ], $category->spec_schema);
    }

    #[Group('SYM-6')]
    public function test_dsk_pbi02_004_empty_name_is_blocked_without_saving(): void
    {
        $before = Category::query()->count();

        $this->browse(function (Browser $browser): void {
            $this->signInAsAdmin($browser);
            $this->fillCategory($browser, '');

            $browser->click('#category-form button[type="submit"]')
                ->assertRouteIs('admin.categories.create')
                ->assertFocused('#nama')
                ->assertScript('document.querySelector("#nama").validity.valueMissing', true);
        });

        $this->assertSame($before, Category::query()->count());
    }

    private function signInAsAdmin(Browser $browser): User
    {
        $password = Str::random(24);
        $admin = User::query()->create([
            'nama' => 'Admin Pilot '.Str::upper(Str::random(6)),
            'email' => Str::lower(Str::random(12)).'@example.test',
            'role' => 'ADMIN',
            'password_hash' => Hash::make($password),
            'status' => 'AKTIF',
        ]);

        $browser->visit(new LoginPage)->signIn($admin->email, $password);

        return $admin;
    }

    private function fillCategory(Browser $browser, string $name): void
    {
        $browser->visitRoute('admin.categories.create')
            ->assertVisible('#category-form')
            ->type('#nama', $name)
            ->type('#toleransi_susut_persen', '5')
            ->type('#kadar_air_maks_persen', '20')
            ->type('#toleransi_kadar_air_poin', '2')
            ->select('#tingkat_risiko', 'RENDAH');

        // Form baru memuat tiga contoh. Pilot menyimpan satu parameter saja.
        foreach ([1, 2, 3] as $row) {
            $browser->click("#params-container .param-row:has(#param-nama-{$row}) .btn-remove-param");
        }

        $browser->waitFor('#params-empty')
            ->click('#btn-add-param')
            ->waitFor('#param-nama-4')
            ->type('#param-nama-4', 'Ukuran')
            ->select('#param-tipe-4', 'number')
            ->type('#param-satuan-4', 'cm')
            ->check('#params-container .param-wajib');
    }
}
