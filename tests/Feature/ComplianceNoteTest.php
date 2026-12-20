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
use ZipArchive;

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

    public function test_admin_dapat_mengekspor_laporan_excel_tersaring_dan_menjaga_karakter_khusus(): void
    {
        $admin = User::factory()->admin()->create();
        $companyA = Company::factory()->seller()->create(['nama' => 'PT Ekspor Lestari & Co']);
        $companyB = Company::factory()->buyer()->create(['nama' => 'PT Lainnya Abadi']);

        $specialDesc = "Evaluasi résidu non-B3:\nBaris kedua dengan <simbol> & \"kutipan\"";
        $noteIncluded = ComplianceNote::factory()->temuan()->forCompany($companyA)->createdBy($admin)->create([
            'deskripsi' => $specialDesc,
        ]);
        $noteExcluded = ComplianceNote::factory()->peringatan()->forCompany($companyB)->createdBy($admin)->create([
            'deskripsi' => 'Catatan perusahaan lain tidak ikut ekspor tersaring',
        ]);

        // Ekspor tersaring untuk companyA + status TEMUAN
        $response = $this->actingAs($admin)->get(route('admin.compliance-notes.export', [
            'company_id' => $companyA->id_company,
            'status' => ComplianceNoteStatus::TEMUAN->value,
        ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );

        $file = $response->getFile();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file->getPathname()) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertIsString($sheetXml);
        $xml = simplexml_load_string($sheetXml);
        $this->assertNotFalse($xml);

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                $cells[] = (string) $cell->is->t;
            }
            $rows[] = $cells;
        }

        // Baris 1 = header, baris 2 = noteIncluded saja
        $this->assertCount(2, $rows);
        $this->assertSame('ID Catatan', $rows[0][0]);
        $this->assertSame((string) $noteIncluded->id_compliance_note, $rows[1][0]);
        $this->assertSame('PT Ekspor Lestari & Co', $rows[1][1]);
        $this->assertSame('Temuan', $rows[1][2]);
        $this->assertSame($specialDesc, $rows[1][3]);
        $this->assertStringNotContainsString((string) $noteExcluded->id_compliance_note, $sheetXml);
    }

    public function test_ekspor_mencakup_seluruh_halaman_tanpa_terpotong_paginasi(): void
    {
        $admin = User::factory()->admin()->create();
        $company = Company::factory()->seller()->create();

        $createdIds = ComplianceNote::factory()
            ->count(12)
            ->temuan()
            ->forCompany($company)
            ->createdBy($admin)
            ->create()
            ->pluck('id_compliance_note')
            ->map(fn ($id) => (string) $id)
            ->all();

        $response = $this->actingAs($admin)->get(route('admin.compliance-notes.export', [
            'company_id' => $company->id_company,
        ]));

        $response->assertOk();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $xml = simplexml_load_string($sheetXml);
        $this->assertNotFalse($xml);

        $exportedIds = [];
        foreach ($xml->sheetData->row as $index => $row) {
            if ((int) $row['r'] === 1) {
                continue;
            }
            $exportedIds[] = (string) $row->c[0]->is->t;
        }

        $this->assertCount(12, $exportedIds);
        $this->assertSame(array_values(array_unique($exportedIds)), $exportedIds);
        foreach ($createdIds as $id) {
            $this->assertContains($id, $exportedIds);
        }
    }

    public function test_admin_pembuat_dapat_menghapus_catatan_keliru(): void
    {
        $creator = User::factory()->admin()->create();
        $note = ComplianceNote::factory()->temuan()->createdBy($creator)->create();

        $response = $this->actingAs($creator)->delete(route('admin.compliance-notes.destroy', $note));

        $response->assertRedirect(route('admin.compliance-notes.index'));
        $this->assertDatabaseMissing('compliance_notes', [
            'id_compliance_note' => $note->id_compliance_note,
        ]);
    }

    public function test_admin_lain_tidak_dapat_menghapus_catatan_milik_admin_pembuat(): void
    {
        $creator = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $note = ComplianceNote::factory()->temuan()->createdBy($creator)->create();

        $this->actingAs($otherAdmin)
            ->delete(route('admin.compliance-notes.destroy', $note))
            ->assertForbidden();

        $this->assertDatabaseHas('compliance_notes', [
            'id_compliance_note' => $note->id_compliance_note,
        ]);
    }

    public function test_seller_dan_buyer_hanya_dapat_melihat_catatan_perusahaan_sendiri(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();

        $sellerNote = ComplianceNote::factory()->temuan()->createdBy($admin)->create([
            'companies_id_company' => $seller->id_company,
            'deskripsi' => 'Catatan khusus perusahaan Seller',
        ]);
        $buyerNote = ComplianceNote::factory()->peringatan()->createdBy($admin)->create([
            'companies_id_company' => $buyer->id_company,
            'deskripsi' => 'Catatan khusus perusahaan Buyer',
        ]);

        // Seller hanya melihat catatan miliknya dan ditolak untuk milik Buyer serta aksi Admin
        $this->actingAs($seller)
            ->get(route('compliance-notes.index'))
            ->assertOk()
            ->assertSee($sellerNote->deskripsi)
            ->assertDontSee($buyerNote->deskripsi);

        $this->actingAs($seller)->get(route('compliance-notes.show', $sellerNote))->assertOk();
        $this->actingAs($seller)->get(route('compliance-notes.show', $buyerNote))->assertForbidden();
        $this->actingAs($seller)->get(route('admin.compliance-notes.index'))->assertForbidden();
        $this->actingAs($seller)->post(route('admin.compliance-notes.store'), [])->assertForbidden();
        $this->actingAs($seller)->patch(route('admin.compliance-notes.update-status', $sellerNote), [
            'status_tindak_lanjut' => ComplianceNoteStatus::SELESAI->value,
        ])->assertForbidden();
        $this->actingAs($seller)->delete(route('admin.compliance-notes.destroy', $sellerNote))->assertForbidden();
        $this->actingAs($seller)->get(route('admin.compliance-notes.export'))->assertForbidden();

        // Buyer hanya melihat catatan miliknya dan ditolak untuk milik Seller serta aksi Admin
        $this->actingAs($buyer)
            ->get(route('compliance-notes.index'))
            ->assertOk()
            ->assertSee($buyerNote->deskripsi)
            ->assertDontSee($sellerNote->deskripsi);

        $this->actingAs($buyer)->get(route('compliance-notes.show', $buyerNote))->assertOk();
        $this->actingAs($buyer)->get(route('compliance-notes.show', $sellerNote))->assertForbidden();
        $this->actingAs($buyer)->get(route('admin.compliance-notes.index'))->assertForbidden();
        $this->actingAs($buyer)->get(route('admin.compliance-notes.export'))->assertForbidden();
    }

    public function test_inspector_ditolak_mengakses_pengawasan_dlh(): void
    {
        $inspector = User::factory()->inspector()->create();
        $note = ComplianceNote::factory()->create();

        $this->actingAs($inspector)->get(route('admin.compliance-notes.index'))->assertForbidden();
        $this->actingAs($inspector)->get(route('admin.compliance-notes.show', $note))->assertForbidden();
        $this->actingAs($inspector)->get(route('admin.compliance-notes.export'))->assertForbidden();
        $this->actingAs($inspector)->post(route('admin.compliance-notes.store'), [])->assertForbidden();
        $this->actingAs($inspector)->get(route('compliance-notes.index'))->assertForbidden();
        $this->actingAs($inspector)->get(route('compliance-notes.show', $note))->assertForbidden();
    }

    public function test_seller_dan_buyer_melihat_tautan_catatan_kepatuhan_di_profil_perusahaan_dan_membuka_daftar_sendiri(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();

        $sellerNote = ComplianceNote::factory()->temuan()->createdBy($admin)->create([
            'companies_id_company' => $seller->id_company,
            'deskripsi' => 'Catatan kepatuhan khusus Seller dari profil',
        ]);
        $buyerNote = ComplianceNote::factory()->peringatan()->createdBy($admin)->create([
            'companies_id_company' => $buyer->id_company,
            'deskripsi' => 'Catatan kepatuhan khusus Buyer dari profil',
        ]);

        $targetHref = 'href="'.route('compliance-notes.index').'"';

        // Seller membuka Profil Perusahaan, melihat tautan Catatan Kepatuhan tanpa ID perusahaan di URL, lalu membuka tujuannya
        $this->actingAs($seller)
            ->get(route('companies.edit'))
            ->assertOk()
            ->assertSee('Catatan Kepatuhan')
            ->assertSee($targetHref, false);

        $this->actingAs($seller)
            ->get(route('compliance-notes.index'))
            ->assertOk()
            ->assertSee($sellerNote->deskripsi)
            ->assertDontSee($buyerNote->deskripsi);

        // Buyer membuka Profil Perusahaan, melihat tautan Catatan Kepatuhan, lalu membuka tujuannya
        $this->actingAs($buyer)
            ->get(route('companies.edit'))
            ->assertOk()
            ->assertSee('Catatan Kepatuhan')
            ->assertSee($targetHref, false);

        $this->actingAs($buyer)
            ->get(route('compliance-notes.index'))
            ->assertOk()
            ->assertSee($buyerNote->deskripsi)
            ->assertDontSee($sellerNote->deskripsi);
    }

    public function test_tautan_catatan_kepatuhan_tidak_tampil_untuk_akun_tanpa_perusahaan_inspector_atau_admin(): void
    {
        $sellerWithoutCompany = User::factory()->seller()->create(['id_company' => null]);
        $buyerWithoutCompany = User::factory()->buyer()->create(['id_company' => null]);
        $inspector = User::factory()->inspector()->create();
        $admin = User::factory()->admin()->create();

        $targetUrl = route('compliance-notes.index');

        foreach ([$sellerWithoutCompany, $buyerWithoutCompany, $inspector, $admin] as $account) {
            $this->actingAs($account)
                ->get(route('companies.edit'))
                ->assertOk()
                ->assertDontSee($targetUrl, false);
        }

        // Akses langsung tetap ditolak oleh controller/Policy
        $this->actingAs($sellerWithoutCompany)->get(route('compliance-notes.index'))->assertForbidden();
        $this->actingAs($buyerWithoutCompany)->get(route('compliance-notes.index'))->assertForbidden();
    }

    public function test_dialog_hapus_catatan_di_daftar_dan_detail_menggunakan_native_dialog_show_modal(): void
    {
        $creator = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $note = ComplianceNote::factory()->temuan()->createdBy($creator)->create();

        $this->actingAs($creator)
            ->get(route('admin.compliance-notes.index'))
            ->assertOk()
            ->assertSee('<dialog', false)
            ->assertSee('dialog.showModal()', false)
            ->assertSee('Batal')
            ->assertSee('Ya, hapus catatan');

        $this->actingAs($creator)
            ->get(route('admin.compliance-notes.show', $note))
            ->assertOk()
            ->assertSee('<dialog', false)
            ->assertSee('dialog.showModal()', false)
            ->assertSee(route('admin.compliance-notes.destroy', $note), false)
            ->assertSee('Batal')
            ->assertSee('Ya, hapus catatan');

        // Admin lain tidak melihat tombol maupun dialog hapus pada halaman detail
        $this->actingAs($otherAdmin)
            ->get(route('admin.compliance-notes.show', $note))
            ->assertOk()
            ->assertDontSee('Hapus Catatan Keliru')
            ->assertDontSee('<dialog', false);
    }
}
