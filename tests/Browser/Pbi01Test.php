<?php

namespace Tests\Browser;

use App\Enums\InspectorStatus;
use App\Models\Category;
use App\Models\InspectorProfile;
use App\Models\User;
use App\Services\Inspector\InspectorService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\KeepsDuskViewport;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('SYM-5')]
class Pbi01Test extends DuskTestCase
{
    use KeepsDuskViewport;

    public function test_dsk_pbi01_056_guest_cannot_open_the_admin_page(): void
    {
        $privateValue = InspectorProfile::factory()->create()->no_sertifikat;

        $this->browse(function (Browser $browser) use ($privateValue): void {
            $browser->logout()
                ->visitRoute('admin.inspectors.index')
                ->assertRouteIs('login')
                ->assertDontSee($privateValue);
        });
    }

    public function test_dsk_pbi01_058_seller_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->seller()->create());
    }

    public function test_dsk_pbi01_059_inspector_cannot_open_the_admin_page(): void
    {
        $this->assertAdminPageForbidden(User::factory()->inspector()->create());
    }

    private function assertAdminPageForbidden(User $user): void
    {
        $privateValue = InspectorProfile::factory()->create()->no_sertifikat;

        $this->browse(function (Browser $browser) use ($user, $privateValue): void {
            $browser->loginAs($user)
                ->visitRoute('admin.inspectors.index')
                ->assertRouteIs('admin.inspectors.index')
                ->assertSee('403')
                ->assertDontSee($privateValue)
                ->assertMissing('a[href="'.route('admin.inspectors.create').'"]');
        });
    }

    public function test_dsk_pbi01_001_admin_registers_an_inspector_who_can_download_the_certificate(): void
    {
        $admin = User::factory()->admin()->create();
        $inspector = User::factory()->inspector()->create();
        $expertise = Category::factory()->create();
        $number = 'INS-'.Str::upper(Str::random(10));
        $expires = InspectorProfile::today()->addDays(30)->toDateString();
        $pdf = __DIR__.'/fixtures/synthetic-certificate.pdf';
        $profiles = InspectorProfile::query()->where('id_user', $inspector->id_user);

        try {
            $this->browse(function (Browser $browser) use ($admin, $inspector, $expertise, $number, $expires, $pdf, $profiles): void {
                $this->fillRegistration($browser, $admin, $inspector, $expertise, $number, $expires);
                $browser->attach('#sertifikat', $pdf)
                    ->press('Simpan Inspector')
                    ->waitForText("Inspector {$inspector->nama} berhasil didaftarkan.");

                $profile = $profiles->sole();
                $browser->assertRouteIs('admin.inspectors.show', $profile)
                    ->visitRoute('admin.inspectors.index')
                    ->type('#search-input', $number)
                    ->press('Terapkan')
                    ->waitForText($number)
                    ->click('a[aria-label="Lihat '.$inspector->nama.'"]')
                    ->waitForRoute('admin.inspectors.show', $profile)
                    ->refresh()
                    ->waitForText($number)
                    ->assertSee($expertise->nama)
                    ->assertSee('Jawa Barat')
                    ->assertSee('Sertifikat segera berakhir');

                $browser->driver->manage()->deleteAllCookies();
                $browser->visit(new LoginPage)->signIn($inspector->email, 'password');
                $browser->visitRoute('inspector.profile')
                    ->waitForText($number)
                    ->refresh()
                    ->waitForText($number)
                    ->assertSee($expertise->nama);

                $link = 'a[href="'.route('inspectors.certificate', $profile).'"]';
                $browser->assertVisible($link);

                // Ikuti tautan yang dirender dengan cookie sesi pemilik profil.
                $download = $browser->driver->executeAsyncScript(<<<'JS'
                    const link = document.querySelector(arguments[0]);
                    const done = arguments[arguments.length - 1];
                    fetch(link.href)
                        .then(async (response) => done({
                            status: response.status,
                            disposition: response.headers.get('content-disposition'),
                            body: await response.text(),
                        }))
                        .catch((error) => done({ error: String(error) }));
                    JS, [$link]);

                $this->assertIsArray($download);
                $this->assertArrayNotHasKey('error', $download);
                $this->assertSame(200, $download['status']);
                $this->assertStringContainsString('sertifikat-'.Str::slug($number).'.pdf', $download['disposition']);
                $this->assertSame(file_get_contents($pdf), $download['body']);

                $this->assertTrue($profile->status_aktif);
                $this->assertSame(InspectorStatus::SEGERA_BERAKHIR, $profile->status());
                $this->assertSame($number, $profile->no_sertifikat);
                $this->assertSame([$expertise->id_categories], $profile->bidang_keahlian);
                $this->assertSame('Jawa Barat', $profile->wilayah_tugas);
                $this->assertSame($expires, $profile->berlaku_sampai?->toDateString());
            });
        } finally {
            foreach ($profiles->whereNotNull('sertifikat_url')->pluck('sertifikat_url') as $path) {
                Storage::disk(InspectorService::DISK)->delete($path);
            }
        }
    }

    public function test_dsk_pbi01_057_buyer_cannot_open_the_inspector_registry(): void
    {
        $buyer = User::factory()->buyer()->create();
        $profile = InspectorProfile::factory()->create();

        $this->browse(function (Browser $browser) use ($buyer, $profile): void {
            $browser->visit(new LoginPage)->signIn($buyer->email, 'password');

            $browser->visitRoute('admin.inspectors.index')
                ->assertRouteIs('admin.inspectors.index')
                ->assertSee('403')
                ->assertDontSee($profile->no_sertifikat)
                ->assertMissing('a[href="'.route('admin.inspectors.create').'"]');
        });
    }

    public function test_dsk_pbi01_033_text_disguised_as_pdf_is_rejected_without_a_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $inspector = User::factory()->inspector()->create();
        $expertise = Category::factory()->create();
        $number = 'INS-'.Str::upper(Str::random(10));
        $expires = InspectorProfile::today()->addDays(30)->toDateString();
        $before = InspectorProfile::count();
        $profiles = InspectorProfile::query()->where('id_user', $inspector->id_user);

        try {
            $this->browse(function (Browser $browser) use ($admin, $inspector, $expertise, $number, $expires): void {
                $this->fillRegistration($browser, $admin, $inspector, $expertise, $number, $expires);
                $browser->attach('#sertifikat', __DIR__.'/fixtures/disguised-certificate.pdf')
                    ->press('Simpan Inspector')
                    ->waitForText('Berkas sertifikat harus PDF, JPG, atau PNG.')
                    ->assertRouteIs('admin.inspectors.create')
                    ->assertAttribute('#sertifikat', 'aria-invalid', 'true')
                    ->assertInputValue('#no_sertifikat', $number);
            });

            $this->assertSame($before, InspectorProfile::count());
            $this->assertFalse($profiles->exists());
        } finally {
            foreach ($profiles->whereNotNull('sertifikat_url')->pluck('sertifikat_url') as $path) {
                Storage::disk(InspectorService::DISK)->delete($path);
            }
        }
    }

    private function fillRegistration(Browser $browser, User $admin, User $inspector, Category $category, string $number, string $expires): void
    {
        $browser->visit(new LoginPage)->signIn($admin->email, 'password');

        $browser->visitRoute('admin.inspectors.index')
            ->clickLink('Daftarkan Inspector')
            ->waitFor('#id_user')
            ->select('#id_user', (string) $inspector->id_user)
            ->check('input[name="bidang_keahlian[]"][value="'.$category->id_categories.'"]')
            ->select('#wilayah_tugas', 'Jawa Barat')
            ->type('#no_sertifikat', $number);

        $browser->driver->executeScript(
            'document.querySelector("#berlaku_sampai").value = arguments[0];',
            [$expires],
        );

        $browser->assertInputValue('#berlaku_sampai', $expires);
    }
}
