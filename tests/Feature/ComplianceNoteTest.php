<?php

namespace Tests\Feature;

use App\Enums\ComplianceNoteKind;
use App\Enums\ComplianceNoteStatus;
use App\Models\Company;
use App\Models\ComplianceNote;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-24')]
class ComplianceNoteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_dapat_mencatat_temuan_baru(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->seller()->create();
        $dueDate = now('Asia/Jakarta')->addDays(7)->toDateString();

        $response = $this->actingAs($admin)->post(route('admin.compliance-notes.store'), [
            'companies_id_company' => $company->id_company,
            'jenis' => ComplianceNoteKind::TEMUAN->value,
            'deskripsi' => 'Perbarui lampiran pernyataan non-B3 pada gudang penyimpanan utama.',
            'tenggat' => $dueDate,
        ]);

        $response->assertRedirect(route('admin.compliance-notes.index'));
        $this->assertDatabaseHas('compliance_notes', [
            'companies_id_company' => $company->id_company,
            'users_id_user' => $admin->id_user,
            'jenis' => ComplianceNoteKind::TEMUAN->value,
            'status_tindak_lanjut' => ComplianceNoteStatus::TEMUAN->value,
            'tenggat' => $dueDate,
        ]);
    }

    public function test_admin_dapat_mencatat_peringatan_baru_dengan_status_awal_peringatan(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->buyer()->create();
        $dueDate = now('Asia/Jakarta')->addDays(3)->toDateString();

        $response = $this->actingAs($admin)->post(route('admin.compliance-notes.store'), [
            'companies_id_company' => $company->id_company,
            'jenis' => ComplianceNoteKind::PERINGATAN->value,
            'deskripsi' => 'Peringatan tertulis atas keterlambatan pembaruan izin lingkungan.',
            'tenggat' => $dueDate,
        ]);

        $response->assertRedirect(route('admin.compliance-notes.index'));
        $this->assertDatabaseHas('compliance_notes', [
            'companies_id_company' => $company->id_company,
            'users_id_user' => $admin->id_user,
            'jenis' => ComplianceNoteKind::PERINGATAN->value,
            'status_tindak_lanjut' => ComplianceNoteStatus::PERINGATAN->value,
        ]);
    }

    public function test_pencatatan_ditolak_bila_validasi_gagal(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.compliance-notes.store'), [
            'companies_id_company' => 999999,
            'jenis' => 'SANKSI_ASING',
            'deskripsi' => '',
            'tenggat' => '31-12-2026',
        ]);

        $response->assertSessionHasErrors([
            'companies_id_company',
            'jenis',
            'deskripsi',
            'tenggat',
        ]);
    }

    public function test_deskripsi_panjang_513_karakter_tersimpan_utuh(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->seller()->create();
        $longText = str_repeat('A', 513);

        $this->actingAs($admin)->post(route('admin.compliance-notes.store'), [
            'companies_id_company' => $company->id_company,
            'jenis' => ComplianceNoteKind::TEMUAN->value,
            'deskripsi' => $longText,
            'tenggat' => now('Asia/Jakarta')->addDays(5)->toDateString(),
        ])->assertRedirect(route('admin.compliance-notes.index'));

        $note = ComplianceNote::query()
            ->where('companies_id_company', $company->id_company)
            ->where('users_id_user', $admin->id_user)
            ->latest('id_compliance_note')
            ->first();

        $this->assertNotNull($note);
        $this->assertSame(513, mb_strlen((string) $note->deskripsi));
        $this->assertSame($longText, $note->deskripsi);
    }

    public function test_admin_dapat_memperbarui_status_tindak_lanjut(): void
    {
        $admin = User::factory()->admin()->create();
        $note = ComplianceNote::factory()->temuan()->createdBy($admin)->create();

        foreach ([
            ComplianceNoteStatus::PERINGATAN,
            ComplianceNoteStatus::DITINDAKLANJUTI,
            ComplianceNoteStatus::SELESAI,
        ] as $nextStatus) {
            $response = $this->actingAs($admin)->patch(
                route('admin.compliance-notes.update-status', $note),
                ['status_tindak_lanjut' => $nextStatus->value]
            );

            $response->assertRedirect(route('admin.compliance-notes.show', $note));
            $this->assertSame($nextStatus, $note->fresh()?->status_tindak_lanjut);
        }
    }

    public function test_pembaruan_status_ditolak_bila_nilai_enum_tidak_valid(): void
    {
        $admin = User::factory()->admin()->create();
        $note = ComplianceNote::factory()->temuan()->createdBy($admin)->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.compliance-notes.update-status', $note),
            ['status_tindak_lanjut' => 'STATUS_TIDAK_ADA']
        );

        $response->assertSessionHasErrors('status_tindak_lanjut');
        $this->assertSame(ComplianceNoteStatus::TEMUAN, $note->fresh()?->status_tindak_lanjut);
    }

    public function test_admin_dapat_menyaring_daftar_berdasarkan_perusahaan_status_dan_pencarian(): void
    {
        $admin = User::factory()->admin()->create();
        $companyA = Company::factory()->seller()->create(['nama' => 'PT Sirkular Alpha Unik']);
        $companyB = Company::factory()->buyer()->create(['nama' => 'PT Daur Beta Unik']);

        $noteA1 = ComplianceNote::factory()->temuan()->forCompany($companyA)->createdBy($admin)->create([
            'deskripsi' => 'Temuan Alpha Pertama',
        ]);
        $noteA2 = ComplianceNote::factory()->peringatan()->forCompany($companyA)->createdBy($admin)->create([
            'deskripsi' => 'Peringatan Alpha Kedua',
        ]);
        $noteB1 = ComplianceNote::factory()->temuan()->forCompany($companyB)->createdBy($admin)->create([
            'deskripsi' => 'Temuan Beta Ketiga',
        ]);

        // Filter perusahaan A
        $this->actingAs($admin)
            ->get(route('admin.compliance-notes.index', ['company_id' => $companyA->id_company]))
            ->assertOk()
            ->assertSee($noteA1->deskripsi)
            ->assertSee($noteA2->deskripsi)
            ->assertDontSee($noteB1->deskripsi);

        // Gabungan filter perusahaan A + status PERINGATAN
        $this->actingAs($admin)
            ->get(route('admin.compliance-notes.index', [
                'company_id' => $companyA->id_company,
                'status' => ComplianceNoteStatus::PERINGATAN->value,
            ]))
            ->assertOk()
            ->assertSee($noteA2->deskripsi)
            ->assertDontSee($noteA1->deskripsi)
            ->assertDontSee($noteB1->deskripsi);

        // Pencarian nama perusahaan
        $this->actingAs($admin)
            ->get(route('admin.compliance-notes.index', ['search' => 'Daur Beta Unik']))
            ->assertOk()
            ->assertSee($noteB1->deskripsi)
            ->assertDontSee($noteA1->deskripsi);
    }
}
