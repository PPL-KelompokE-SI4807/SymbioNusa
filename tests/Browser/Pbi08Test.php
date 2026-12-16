<?php

namespace Tests\Browser;

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

#[Group('SYM-12')]
class Pbi08Test extends DuskTestCase
{
    public function test_dsk_pbi08_001_seller_saves_profile_and_persists_tos_acceptance(): void
    {
        $company = Company::factory()->seller()->pending()->create();
        $seller = User::factory()->seller($company)->create();
        $namaBaru = 'PT Sirkular '.Str::upper(Str::random(6));
        $nibBaru = (string) random_int(1000000000000, 9999999999999);
        $alamatBaru = 'Jalan Industri Uji No. 10, Bandung';
        $kontakBaru = '081234567890';

        $this->browse(function (Browser $browser) use ($seller, $namaBaru, $nibBaru, $alamatBaru, $kontakBaru): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('companies.edit')
                ->waitFor('#nama')
                ->clear('#nama')
                ->type('#nama', $namaBaru)
                ->clear('#nib')
                ->type('#nib', $nibBaru)
                ->select('#tipe', 'SELLER')
                ->clear('#kontak')
                ->type('#kontak', $kontakBaru)
                ->clear('#alamat')
                ->type('#alamat', $alamatBaru)
                ->clear('#lat')
                ->type('#lat', '-6.917464')
                ->clear('#lng')
                ->type('#lng', '107.619123')
                ->check('input[name="tos_accepted"]')
                ->press('Simpan Profil Perusahaan')
                ->waitForText('Profil perusahaan dan persetujuan Syarat & Ketentuan berhasil disimpan.')
                ->refresh()
                ->waitFor('#nama')
                ->assertInputValue('#nama', $namaBaru)
                ->assertInputValue('#nib', $nibBaru)
                ->assertSelected('#tipe', 'SELLER')
                ->assertInputValue('#kontak', $kontakBaru)
                ->assertInputValue('#alamat', $alamatBaru)
                ->assertChecked('input[name="tos_accepted"]');
        });

        $company->refresh();
        $this->assertSame($namaBaru, $company->nama);
        $this->assertSame($nibBaru, $company->nib);
        $this->assertSame('v1.0-2026', $company->tos_versi);
        $this->assertNotNull($company->tos_disetujui_pada);
    }

    public function test_dsk_pbi08_010_admin_approves_complete_seller_and_enables_listing_access(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->seller()->pending()->create();
        $seller = User::factory()->seller($company)->create();
        $expires = now('Asia/Jakarta')->addDays(30)->toDateString();

        foreach (['NIB', 'IZIN_LINGKUNGAN', 'SURAT_NON_B3'] as $jenis) {
            CompanyDocument::create([
                'jenis' => $jenis,
                'file_url' => 'company-documents/'.$company->id_company.'/'.strtolower($jenis).'.pdf',
                'berlaku_sampai' => $expires,
                'status' => CompanyDocument::STATUS_PENDING,
                'id_company' => $company->id_company,
            ]);
        }

        $this->browse(function (Browser $browser) use ($admin, $seller, $company): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');

            $browser->visitRoute('admin.companies.show', $company)
                ->waitForText($company->nama)
                ->assertDontSee('Belum bisa disetujui')
                ->press('Setujui')
                ->waitForText("Perusahaan {$company->nama} berhasil diverifikasi.");

            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('seller.listings.create')
                ->waitFor('#judul')
                ->assertRouteIs('seller.listings.create');
        });

        $this->assertDatabaseHas('companies', [
            'id_company' => $company->id_company,
            'status_verifikasi' => Company::STATUS_VERIFIED,
        ]);
    }

    public function test_dsk_pbi08_005_duplicate_nib_is_rejected_and_preserves_existing_profile(): void
    {
        $otherCompany = Company::factory()->seller()->create();
        $ownCompany = Company::factory()->seller()->pending()->create();
        $seller = User::factory()->seller($ownCompany)->create();
        $originalNib = $ownCompany->nib;

        $this->browse(function (Browser $browser) use ($seller, $otherCompany): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($seller->email, 'password');

            $browser->visitRoute('companies.edit')
                ->waitFor('#nib')
                ->clear('#nib')
                ->type('#nib', $otherCompany->nib)
                ->check('input[name="tos_accepted"]')
                ->press('Simpan Profil Perusahaan')
                ->waitForText('Nomor Induk Berusaha (NIB) tersebut sudah terdaftar pada perusahaan lain.');
        });

        $this->assertDatabaseHas('companies', [
            'id_company' => $ownCompany->id_company,
            'nib' => $originalNib,
        ]);
    }

    public function test_dsk_pbi08_022_admin_cannot_approve_seller_missing_required_nib_document(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->seller()->pending()->create();
        $expires = now('Asia/Jakarta')->addDays(30)->toDateString();

        foreach (['IZIN_LINGKUNGAN', 'SURAT_NON_B3'] as $jenis) {
            CompanyDocument::create([
                'jenis' => $jenis,
                'file_url' => 'company-documents/'.$company->id_company.'/'.strtolower($jenis).'.pdf',
                'berlaku_sampai' => $expires,
                'status' => CompanyDocument::STATUS_PENDING,
                'id_company' => $company->id_company,
            ]);
        }

        $this->browse(function (Browser $browser) use ($admin, $company): void {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(new LoginPage)->signIn($admin->email, 'password');

            $browser->visitRoute('admin.companies.show', $company)
                ->waitForText($company->nama)
                ->assertSee('Belum bisa disetujui: dokumen wajib belum lengkap atau kedaluwarsa.')
                ->assertDisabled('form[action="'.route('admin.companies.approve', $company).'"] button[type="submit"]');
        });

        $this->assertDatabaseHas('companies', [
            'id_company' => $company->id_company,
            'status_verifikasi' => Company::STATUS_PENDING,
        ]);
    }
}
