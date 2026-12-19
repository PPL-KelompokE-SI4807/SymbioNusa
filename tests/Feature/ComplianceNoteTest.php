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
}
