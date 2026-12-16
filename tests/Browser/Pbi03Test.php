<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\ImpactFactor;
use App\Models\ImpactLog;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\KeepsDuskViewport;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('SYM-7')]
class Pbi03Test extends DuskTestCase
{
    use KeepsDuskViewport;

    public function test_dsk_pbi03_002_new_version_is_saved_without_replacing_the_active_version(): void
    {
        $admin = User::factory()->admin()->create();
        $active = ImpactFactor::factory()->create(['versi' => 1, 'aktif' => true]);

        $this->browse(function (Browser $browser) use ($admin, $active): void {
            $browser->loginAs($admin);
            $this->fillParameters($browser, $active->category);
            $browser->press('Simpan sebagai Versi Baru')
                ->waitForText('Versi v2 disimpan sebagai Nonaktif.');

            $next = $active->category->impactFactors()->where('versi', 2)->sole();
            $browser->visitRoute('admin.impact-factors.show', $next)
                ->waitForText('Aktifkan Versi v2')
                ->refresh()
                ->assertSee('Aktifkan Versi v2');

            $this->assertFalse($next->aktif);
            $this->assertTrue($active->fresh()->aktif);
        });
    }

    public function test_dsk_pbi03_090_preview_with_zero_distance_has_no_transport_emissions(): void
    {
        $admin = User::factory()->admin()->create();
        $active = ImpactFactor::factory()->create(['aktif' => true]);
        $factorsBefore = ImpactFactor::count();
        $logsBefore = ImpactLog::count();

        $this->browse(function (Browser $browser) use ($admin, $active): void {
            $browser->loginAs($admin);
            $this->fillParameters($browser, $active->category);
            $browser->type('#sample_weight', '5000')
                ->type('#sample_distance', '0')
                ->type('#sample_price', '600')
                ->press('Hitung Pratinjau')
                ->waitForText('10.000,00 kg CO₂e')
                ->assertRouteIs('admin.impact-factors.create');
        });

        $this->assertSame($factorsBefore, ImpactFactor::count());
        $this->assertSame($logsBefore, ImpactLog::count());
    }

    public function test_dsk_pbi03_091_guest_cannot_open_the_admin_page(): void
    {
        $privateValue = ImpactFactor::factory()->create()->category->nama;

        $this->browse(function (Browser $browser) use ($privateValue): void {
            $browser->logout()
                ->visitRoute('admin.impact-factors.index')
                ->assertRouteIs('login')
                ->assertDontSee($privateValue);
        });
    }

    public function test_dsk_pbi03_092_seller_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->seller()->create());
    }

    public function test_dsk_pbi03_093_buyer_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->buyer()->create());
    }

    public function test_dsk_pbi03_094_inspector_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->inspector()->create());
    }

    private function assertAdminPageForbidden(User $user): void
    {
        $privateValue = ImpactFactor::factory()->create()->category->nama;

        $this->browse(function (Browser $browser) use ($user, $privateValue): void {
            $browser->loginAs($user)
                ->visitRoute('admin.impact-factors.index')
                ->assertRouteIs('admin.impact-factors.index')
                ->assertSee('403')
                ->assertDontSee($privateValue)
                ->assertMissing('a[href="'.route('admin.impact-factors.create').'"]');
        });
    }

    public function test_dsk_pbi03_003_activation_replaces_only_the_active_version_for_the_same_category(): void
    {
        $admin = User::factory()->admin()->create();
        $old = ImpactFactor::factory()->create(['aktif' => true]);
        $next = ImpactFactor::factory()->create([
            'categories_id_categories' => $old->categories_id_categories,
            'versi' => 2,
        ]);
        $unrelated = ImpactFactor::factory()->create(['aktif' => true]);

        $this->browse(function (Browser $browser) use ($admin, $old, $next, $unrelated): void {
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');

            $browser->visitRoute('admin.impact-factors.show', $next)
                ->press('Aktifkan Versi v2')
                ->waitForText('Versi v2 sekarang aktif.')
                ->refresh()
                ->waitForText('Versi ini aktif untuk kategori '.$next->category->nama)
                ->visitRoute('admin.impact-factors.show', $old)
                ->waitForText('Versi yang lebih baru sudah aktif untuk kategori ini.')
                ->visitRoute('admin.impact-factors.show', $unrelated)
                ->waitForText('Versi ini aktif untuk kategori '.$unrelated->category->nama);
        });

        $active = $next->category->impactFactors()->where('aktif', true)->sole();
        $this->assertTrue($next->is($active));
        $this->assertFalse($old->fresh()->aktif);
        $this->assertTrue($unrelated->fresh()->aktif);
    }

    public function test_dsk_pbi03_085_future_version_cannot_be_activated_from_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $current = ImpactFactor::factory()->create(['aktif' => true]);
        $future = ImpactFactor::factory()->create([
            'categories_id_categories' => $current->categories_id_categories,
            'versi' => 3,
            'berlaku_dari' => now('Asia/Jakarta')->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($admin, $future): void {
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');
            $browser->visitRoute('admin.impact-factors.show', $future)
                ->waitForText('Versi hanya bisa diaktifkan mulai tanggal berlaku.')
                ->refresh()
                ->waitForText('Versi hanya bisa diaktifkan mulai tanggal berlaku.')
                ->assertMissing('form[action="'.route('admin.impact-factors.activate', $future).'"]');
        });

        $active = $current->category->impactFactors()->where('aktif', true)->sole();
        $this->assertTrue($current->is($active));
        $this->assertFalse($future->fresh()->aktif);
    }

    public function test_dsk_pbi03_001_preview_calculates_impact_without_saving_a_version_or_log(): void
    {
        $admin = User::factory()->admin()->create();
        $active = ImpactFactor::factory()->create(['aktif' => true]);
        $factorsBefore = ImpactFactor::count();
        $logsBefore = ImpactLog::count();

        $this->browse(function (Browser $browser) use ($admin, $active): void {
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');
            $this->fillParameters($browser, $active->category);

            $browser->type('#sample_weight', '5000')
                ->type('#sample_distance', '120')
                ->type('#sample_price', '600')
                ->press('Hitung Pratinjau')
                ->waitForText('9.940,00 kg CO₂e')
                ->assertSee('Rp 3.500.000,00')
                ->assertSee('Rp 2.000.000,00')
                ->assertRouteIs('admin.impact-factors.create');
        });

        $this->assertSame($factorsBefore, ImpactFactor::count());
        $this->assertSame($logsBefore, ImpactLog::count());
        $this->assertTrue($active->fresh()->aktif);
    }

    public function test_dsk_pbi03_064_preview_rejects_zero_weight_without_persisting_data(): void
    {
        $admin = User::factory()->admin()->create();
        $active = ImpactFactor::factory()->create(['aktif' => true]);
        $factorsBefore = ImpactFactor::count();
        $logsBefore = ImpactLog::count();

        $this->browse(function (Browser $browser) use ($admin, $active): void {
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');
            $this->fillParameters($browser, $active->category);

            $browser->type('#sample_weight', '0')
                ->type('#sample_distance', '120')
                ->type('#sample_price', '600')
                ->press('Hitung Pratinjau')
                ->waitFor('#sample_weight-error')
                ->assertDontSee('9.940,00 kg CO₂e')
                ->assertRouteIs('admin.impact-factors.create');
        });

        $this->assertSame($factorsBefore, ImpactFactor::count());
        $this->assertSame($logsBefore, ImpactLog::count());
    }

    private function fillParameters(Browser $browser, Category $category): void
    {
        $browser->visitRoute('admin.impact-factors.create')
            ->waitFor('#categories_id_categories')
            ->select('#categories_id_categories', (string) $category->id_categories)
            ->type('#ef_buang', '1')
            ->type('#ef_virgin', '2')
            ->type('#ef_proses', '0.5')
            ->type('#ef_trans', '0.1')
            ->type('#substitution_rate', '0.75')
            ->type('#harga_virgin_ref', '1000')
            ->type('#biaya_buang_ref', '100');
    }
}
