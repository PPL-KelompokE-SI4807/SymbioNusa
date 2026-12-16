<?php

namespace Tests\Feature;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\Listing;
use App\Models\ListingAttachment;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use App\Services\Inspector\InspectionEvaluator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

#[Group('SYM-23')]
class InspectionResultTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $inspector;

    protected User $otherInspector;

    protected User $seller;

    protected User $buyer;

    protected User $outsiderCompanyUser;

    protected Company $sellerCompany;

    protected Company $buyerCompany;

    protected Category $category;

    protected PurchaseOrder $purchaseOrder;

    protected Inspection $inspection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->inspector = User::factory()->inspector()->create();
        $this->otherInspector = User::factory()->inspector()->create();

        $this->sellerCompany = Company::factory()->seller()->create();
        $this->buyerCompany = Company::factory()->buyer()->create();
        $outsiderCompany = Company::factory()->buyer()->create();

        $this->seller = User::factory()->seller($this->sellerCompany)->create();
        $this->buyer = User::factory()->buyer($this->buyerCompany)->create();
        $this->outsiderCompanyUser = User::factory()->buyer($outsiderCompany)->create();

        $this->category = Category::factory()->create([
            'nama' => 'Plastik PP Uji Mutu',
            'kadar_air_maks_persen' => 5.00,
            'toleransi_kadar_air_poin' => 1.00,
            'spec_schema' => [
                ['nama' => 'Kadar Air', 'tipe' => 'number', 'satuan' => '%', 'wajib' => true],
                ['nama' => 'Warna', 'tipe' => 'text', 'satuan' => '', 'wajib' => true],
                ['nama' => 'Tingkat Kebersihan', 'tipe' => 'select', 'pilihan' => ['Bersih', 'Cukup Bersih', 'Kotor'], 'wajib' => false],
            ],
        ]);

        $listing = Listing::factory()->create([
            'companies_id_company' => $this->sellerCompany->id_company,
            'categories_id_categories' => $this->category->id_categories,
            'spesifikasi' => [
                'Kadar Air' => '4.5',
                'Warna' => 'Bening',
            ],
        ]);

        $contract = RfqContract::factory()->disepakati()->create([
            'companies_id_company' => $this->buyerCompany->id_company,
            'listings_id_listings' => $listing->id_listings,
        ]);

        $this->purchaseOrder = PurchaseOrder::factory()->create([
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'kadar_air_maks_persen' => '5.00',
            'toleransi_kadar_air_poin' => '1.00',
            'status' => OrderStatus::INSPEKSI,
        ]);

        $this->inspection = Inspection::factory()->desk()->create([
            'purchase_orders_id_purchase_order' => $this->purchaseOrder->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
            'status' => Inspection::STATUS_DITUGASKAN,
        ]);
    }

    public function test_inspector_dan_admin_dapat_melihat_daftar_laporan_mutu(): void
    {
        $otherPo = PurchaseOrder::factory()->create([
            'status' => OrderStatus::INSPEKSI,
        ]);
        Inspection::factory()->create([
            'purchase_orders_id_purchase_order' => $otherPo->id_purchase_order,
            'users_id_user' => $this->otherInspector->id_user,
        ]);

        $inspectorResponse = $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index'));

        $inspectorResponse->assertOk();
        $inspectorResponse->assertSee('Laporan Verifikasi Mutu');
        $inspectorResponse->assertSee('PO #'.$this->purchaseOrder->id_purchase_order);
        $inspectorResponse->assertDontSee('PO #'.$otherPo->id_purchase_order);

        $adminResponse = $this->actingAs($this->admin)
            ->get(route('inspector.reports.index'));

        $adminResponse->assertOk();
        $adminResponse->assertSee('PO #'.$this->purchaseOrder->id_purchase_order);
        $adminResponse->assertSee('PO #'.$otherPo->id_purchase_order);

        $this->actingAs($this->seller)
            ->get(route('inspector.reports.index'))
            ->assertForbidden();
    }

    public function test_inspector_dapat_menyimpan_dan_merevisi_draf_beserta_lampiran(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('hasil-awal.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => [
                'kadar_air' => '4.5',
                'warna' => '',
            ],
            'sumber_bukti_param' => [
                'kadar_air' => InspectionEvidenceSource::FOTO->value,
            ],
            'ringkasan' => 'Pengukuran awal dari foto sampel.',
            'lampiran' => $file,
        ]);

        $response->assertRedirect(route('inspector.reports.show', $this->inspection));

        $result = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $this->assertSame(InspectionResultStatus::DRAF, $result->status);
        $this->assertNull($result->hasil);
        $this->assertNotNull($result->lampiran_url);
        Storage::disk('local')->assertExists($result->lampiran_url);

        $this->assertSame(Inspection::STATUS_DIPROSES, $this->inspection->fresh()->status);
        $this->assertSame(OrderStatus::INSPEKSI, $this->purchaseOrder->fresh()->status);

        // Penilaian otomatis terlihat "Sebagian lolos" karena parameter wajib Warna belum diisi
        $showResponse = $this->actingAs($this->inspector)->get(route('inspector.reports.show', $this->inspection));
        $showResponse->assertOk();
        $showResponse->assertSee('Sebagian lolos');

        // Revisi draf sebelum finalisasi
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::LAB->value,
            'nilai' => [
                'kadar_air' => '4.2',
                'warna' => 'Bening bersih',
            ],
            'ringkasan' => 'Revisi nilai setelah sertifikat lab.',
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        $revised = $result->fresh();
        $this->assertSame(InspectionEvidenceSource::LAB, $revised->sumber_bukti);
        $this->assertSame('Revisi nilai setelah sertifikat lab.', $revised->summaryText());
    }

    public function test_finalisasi_lulus_mengubah_status_po_ke_lolos_inspeksi_dan_kirim_notifikasi(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::LAB->value,
            'nilai' => [
                'kadar_air' => '5.5', // maks 5.00 + toleransi 1.00 = 6.00 -> lulus
                'warna' => 'Bening',
                'tingkat_kebersihan' => 'Bersih',
            ],
            'ringkasan' => 'Seluruh parameter memenuhi ambang batas kategori.',
            'lampiran' => UploadedFile::fake()->create('laporan-mutu.pdf', 150, 'application/pdf'),
        ]);

        $response->assertRedirect(route('inspector.reports.show', $this->inspection));

        $result = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $this->assertSame(InspectionResultStatus::FINAL, $result->status);
        $this->assertSame(InspectionOutcome::LULUS, $result->hasil);
        $this->assertSame(Inspection::STATUS_SELESAI, $this->inspection->fresh()->status);
        $this->assertSame(OrderStatus::LOLOS_INSPEKSI, $this->purchaseOrder->fresh()->status);

        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $this->purchaseOrder->id_purchase_order,
            'dari' => OrderStatus::INSPEKSI->value,
            'ke' => OrderStatus::LOLOS_INSPEKSI->value,
            'users_id_user' => $this->inspector->id_user,
        ]);

        $this->assertGreaterThan(0, DB::table('notifications')
            ->where('users_id_user', $this->seller->id_user)
            ->where('jenis', 'INSPEKSI_LOLOS')
            ->count());
        $this->assertGreaterThan(0, DB::table('notifications')
            ->where('users_id_user', $this->buyer->id_user)
            ->where('jenis', 'INSPEKSI_LOLOS')
            ->count());

        // Laporan yang sudah FINAL tidak bisa diubah lagi
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => ['kadar_air' => '4.0', 'warna' => 'Bening'],
        ])->assertForbidden();
    }

    public function test_finalisasi_gagal_bila_kadar_air_melewati_ambang_toleransi(): void
    {
        $response = $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::LAPANGAN->value,
            'nilai' => [
                'kadar_air' => '7.5', // melebihi batas 6.00
                'warna' => 'Bening',
            ],
            'ringkasan' => 'Kadar air melebihi ambang maksimum kategori.',
        ]);

        $response->assertRedirect(route('inspector.reports.show', $this->inspection));

        $result = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $this->assertSame(InspectionResultStatus::FINAL, $result->status);
        $this->assertSame(InspectionOutcome::GAGAL, $result->hasil);
        $this->assertSame(OrderStatus::GAGAL_INSPEKSI, $this->purchaseOrder->fresh()->status);

        $this->assertGreaterThan(0, DB::table('notifications')
            ->where('users_id_user', $this->buyer->id_user)
            ->where('jenis', 'INSPEKSI_GAGAL')
            ->count());
    }

    public function test_validasi_gagal_bila_parameter_wajib_kosong_atau_lampiran_tidak_valid(): void
    {
        // Parameter wajib Warna dikosongkan saat finalisasi
        $missingRequired = $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => [
                'kadar_air' => '4.5',
                'warna' => '',
            ],
        ]);
        $missingRequired->assertSessionHasErrors(['nilai']);

        // Berkas bukan PDF/JPG/PNG ditolak
        $invalidFile = $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'lampiran' => UploadedFile::fake()->create('malware.exe', 50, 'application/octet-stream'),
        ]);
        $invalidFile->assertSessionHasErrors(['lampiran']);
    }

    public function test_otorisasi_baca_unduh_lampiran_dan_penolakan_perusahaan_atau_inspector_lain(): void
    {
        Storage::fake('local');
        $path = Storage::disk('local')->putFile(
            "inspections/{$this->inspection->id_inspection}",
            UploadedFile::fake()->create('lampiran-uji.pdf', 80, 'application/pdf')
        );

        // Saat masih DRAF: Seller/Buyer tidak boleh lihat/unduh, hanya Inspector terkait & Admin
        $result = InspectionResult::factory()->draf()->create([
            'inspections_id_inspection' => $this->inspection->id_inspection,
            'lampiran_url' => $path,
        ]);

        $this->actingAs($this->seller)->get(route('inspector.reports.show', $this->inspection))->assertForbidden();
        $this->actingAs($this->buyer)->get(route('inspector.reports.download', $this->inspection))->assertForbidden();
        $this->actingAs($this->otherInspector)->get(route('inspector.reports.show', $this->inspection))->assertForbidden();
        $this->actingAs($this->otherInspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
        ])->assertForbidden();

        // Ubah menjadi FINAL: Seller, Buyer, Admin boleh lihat & unduh; perusahaan luar tetap 403
        $result->update([
            'status' => InspectionResultStatus::FINAL,
            'hasil' => InspectionOutcome::LULUS,
        ]);

        $this->actingAs($this->seller)->get(route('inspector.reports.show', $this->inspection))->assertOk();
        $this->actingAs($this->buyer)->get(route('inspector.reports.show', $this->inspection))->assertOk();
        $this->actingAs($this->admin)->get(route('inspector.reports.show', $this->inspection))->assertOk();

        $this->actingAs($this->buyer)->get(route('inspector.reports.download', $this->inspection))->assertOk();
        $this->actingAs($this->seller)->get(route('inspector.reports.download', $this->inspection))->assertOk();

        $this->actingAs($this->outsiderCompanyUser)->get(route('inspector.reports.show', $this->inspection))->assertForbidden();
        $this->actingAs($this->outsiderCompanyUser)->get(route('inspector.reports.download', $this->inspection))->assertForbidden();
    }

    public function test_tautan_dan_status_laporan_mutu_tampil_di_tugas_inspector_dan_detail_admin(): void
    {
        $cancelledInspection = Inspection::factory()->dibatalkan()->create([
            'purchase_orders_id_purchase_order' => $this->purchaseOrder->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
        ]);

        // Inspector melihat tombol Isi Laporan untuk tugas aktif, tetapi tidak untuk yang dibatalkan
        $tasksResponse = $this->actingAs($this->inspector)->get(route('inspector.tasks.index'));
        $tasksResponse->assertOk();
        $tasksResponse->assertSee(route('inspector.reports.show', $this->inspection));
        $tasksResponse->assertSee('Isi Laporan');
        $tasksResponse->assertDontSee(route('inspector.reports.show', $cancelledInspection));

        // Setelah difinalisasi, tugas inspector & detail penugasan admin menampilkan status Final/Lolos dan tautan lihat laporan
        InspectionResult::factory()->lulus()->create([
            'inspections_id_inspection' => $this->inspection->id_inspection,
        ]);

        $updatedTasksResponse = $this->actingAs($this->inspector)->get(route('inspector.tasks.index'));
        $updatedTasksResponse->assertOk();
        $updatedTasksResponse->assertSee('Final');
        $updatedTasksResponse->assertSee('Lolos');
        $updatedTasksResponse->assertSee('Lihat Laporan');

        $adminDetailResponse = $this->actingAs($this->admin)->get(route('admin.inspections.show', $this->inspection));
        $adminDetailResponse->assertOk();
        $adminDetailResponse->assertSee('Laporan Verifikasi Mutu');
        $adminDetailResponse->assertSee('Final');
        $adminDetailResponse->assertSee('Lolos');
        $adminDetailResponse->assertSee(route('inspector.reports.show', $this->inspection));
        $adminDetailResponse->assertSee('Lihat Laporan Mutu');
    }

    public function test_simpan_dan_finalisasi_ditolak_bila_status_po_bukan_dikonfirmasi_atau_inspeksi(): void
    {
        $this->purchaseOrder->update(['status' => OrderStatus::DIBATALKAN]);

        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => ['kadar_air' => '4.5', 'warna' => 'Bening'],
        ])->assertForbidden();

        $this->expectException(ValidationException::class);

        app(InspectionEvaluator::class)->save(
            inspection: $this->inspection->fresh(),
            data: [
                'aksi' => 'final',
                'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
                'nilai' => ['kadar_air' => '4.5', 'warna' => 'Bening'],
            ],
            files: [],
            inspector: $this->inspector
        );
    }

    public function test_lampiran_lama_dihapus_saat_diganti_dan_lampiran_baru_dibersihkan_saat_validasi_gagal(): void
    {
        Storage::fake('local');

        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => ['kadar_air' => '4.5', 'warna' => 'Bening'],
            'lampiran' => UploadedFile::fake()->create('utama-v1.pdf', 100, 'application/pdf'),
            'lampiran_param' => [
                'kadar_air' => UploadedFile::fake()->create('param-v1.pdf', 80, 'application/pdf'),
            ],
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        $resultV1 = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $oldMainPath = $resultV1->lampiran_url;
        $oldParamPath = $resultV1->parameter_uji['items'][0]['lampiran_url'] ?? null;

        $this->assertIsString($oldMainPath);
        $this->assertIsString($oldParamPath);
        Storage::disk('local')->assertExists($oldMainPath);
        Storage::disk('local')->assertExists($oldParamPath);

        // Ganti lampiran utama dan lampiran parameter: berkas v1 harus terhapus
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::LAB->value,
            'nilai' => ['kadar_air' => '4.3', 'warna' => 'Bening'],
            'lampiran' => UploadedFile::fake()->create('utama-v2.pdf', 100, 'application/pdf'),
            'lampiran_param' => [
                'kadar_air' => UploadedFile::fake()->create('param-v2.pdf', 80, 'application/pdf'),
            ],
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        $resultV2 = $resultV1->fresh();
        $newMainPath = $resultV2->lampiran_url;
        $newParamPath = $resultV2->parameter_uji['items'][0]['lampiran_url'] ?? null;

        $this->assertNotSame($oldMainPath, $newMainPath);
        $this->assertNotSame($oldParamPath, $newParamPath);
        Storage::disk('local')->assertMissing($oldMainPath);
        Storage::disk('local')->assertMissing($oldParamPath);
        Storage::disk('local')->assertExists($newMainPath);
        Storage::disk('local')->assertExists($newParamPath);

        // Kirim finalisasi dengan parameter wajib Warna kosong + lampiran baru: transaksi gagal & file baru dibersihkan
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::LAB->value,
            'nilai' => ['kadar_air' => '4.3', 'warna' => ''],
            'lampiran' => UploadedFile::fake()->create('utama-gagal.pdf', 100, 'application/pdf'),
            'lampiran_param' => [
                'kadar_air' => UploadedFile::fake()->create('param-gagal.pdf', 80, 'application/pdf'),
            ],
        ])->assertSessionHasErrors(['nilai']);

        $filesInFolder = Storage::disk('local')->files("inspections/{$this->inspection->id_inspection}");
        $this->assertCount(2, $filesInFolder);
        Storage::disk('local')->assertExists($newMainPath);
        Storage::disk('local')->assertExists($newParamPath);
    }

    public function test_filter_status_daftar_laporan_mutu_berfungsi_untuk_belum_diisi_draf_dan_final(): void
    {
        $poDraft = PurchaseOrder::factory()->create(['status' => OrderStatus::INSPEKSI]);
        $insDraft = Inspection::factory()->diproses()->create([
            'purchase_orders_id_purchase_order' => $poDraft->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
        ]);
        InspectionResult::factory()->draf()->create([
            'inspections_id_inspection' => $insDraft->id_inspection,
        ]);

        $poFinal = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $insFinal = Inspection::factory()->selesai()->create([
            'purchase_orders_id_purchase_order' => $poFinal->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
        ]);
        InspectionResult::factory()->lulus()->create([
            'inspections_id_inspection' => $insFinal->id_inspection,
        ]);

        // Filter BELUM_DIISI hanya memuat PO inspeksi awal
        $belumDiisi = $this->actingAs($this->inspector)->get(route('inspector.reports.index', ['status' => 'BELUM_DIISI']));
        $belumDiisi->assertOk();
        $belumDiisi->assertSee('PO #'.$this->purchaseOrder->id_purchase_order);
        $belumDiisi->assertDontSee('PO #'.$poDraft->id_purchase_order);
        $belumDiisi->assertDontSee('PO #'.$poFinal->id_purchase_order);

        // Filter DRAF hanya memuat PO draf
        $draf = $this->actingAs($this->inspector)->get(route('inspector.reports.index', ['status' => 'DRAF']));
        $draf->assertOk();
        $draf->assertSee('PO #'.$poDraft->id_purchase_order);
        $draf->assertDontSee('PO #'.$this->purchaseOrder->id_purchase_order);
        $draf->assertDontSee('PO #'.$poFinal->id_purchase_order);

        // Filter FINAL hanya memuat PO final
        $final = $this->actingAs($this->inspector)->get(route('inspector.reports.index', ['status' => 'FINAL']));
        $final->assertOk();
        $final->assertSee('PO #'.$poFinal->id_purchase_order);
        $final->assertDontSee('PO #'.$this->purchaseOrder->id_purchase_order);
        $final->assertDontSee('PO #'.$poDraft->id_purchase_order);
    }

    public function test_evaluasi_parameter_select_tidak_sesuai_dan_fallback_tanpa_spec_schema(): void
    {
        // Pilihan select di luar daftar opsi kategori dinilai GAGAL saat finalisasi
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::LAPANGAN->value,
            'nilai' => [
                'kadar_air' => '4.0',
                'warna' => 'Bening',
                'tingkat_kebersihan' => 'Sangat Kotor',
            ],
            'ringkasan' => 'Tingkat kebersihan tidak sesuai opsi standar.',
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        $result = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $this->assertSame(InspectionOutcome::GAGAL, $result->hasil);
        $this->assertSame(OrderStatus::GAGAL_INSPEKSI, $this->purchaseOrder->fresh()->status);

        // Kategori tanpa spec_schema dan PO tanpa kadar_air_maks_persen memakai parameter fallback
        $plainCategory = Category::factory()->create([
            'nama' => 'Kategori Umum Tanpa Schema',
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
            'spec_schema' => null,
        ]);
        $plainListing = Listing::factory()->create([
            'companies_id_company' => $this->sellerCompany->id_company,
            'categories_id_categories' => $plainCategory->id_categories,
            'spesifikasi' => [],
        ]);
        $plainContract = RfqContract::factory()->disepakati()->create([
            'companies_id_company' => $this->buyerCompany->id_company,
            'listings_id_listings' => $plainListing->id_listings,
        ]);
        $plainPo = PurchaseOrder::factory()->create([
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $plainContract->id_rfq_contract,
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
            'status' => OrderStatus::INSPEKSI,
        ]);
        $plainInspection = Inspection::factory()->desk()->create([
            'purchase_orders_id_purchase_order' => $plainPo->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
            'status' => Inspection::STATUS_DITUGASKAN,
        ]);

        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.show', $plainInspection))
            ->assertOk()
            ->assertSee('Kesesuaian Spesifikasi Material');

        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $plainInspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => ['kesesuaian_spesifikasi' => 'Sesuai'],
        ])->assertRedirect(route('inspector.reports.show', $plainInspection));

        $plainResult = InspectionResult::where('inspections_id_inspection', $plainInspection->id_inspection)->firstOrFail();
        $this->assertSame(InspectionOutcome::LULUS, $plainResult->hasil);
        $this->assertSame(OrderStatus::LOLOS_INSPEKSI, $plainPo->fresh()->status);
    }

    public function test_finalisasi_dari_po_dikonfirmasi_mencatat_transisi_inspeksi_lalu_lolos_inspeksi(): void
    {
        $listing = Listing::factory()->create([
            'companies_id_company' => $this->sellerCompany->id_company,
            'categories_id_categories' => $this->category->id_categories,
        ]);
        $contract = RfqContract::factory()->disepakati()->create([
            'companies_id_company' => $this->buyerCompany->id_company,
            'listings_id_listings' => $listing->id_listings,
        ]);
        $confirmedPo = PurchaseOrder::factory()->dikonfirmasi()->create([
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'kadar_air_maks_persen' => '5.00',
            'toleransi_kadar_air_poin' => '1.00',
        ]);
        $inspection = Inspection::factory()->desk()->create([
            'purchase_orders_id_purchase_order' => $confirmedPo->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
            'status' => Inspection::STATUS_DITUGASKAN,
        ]);

        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $inspection), [
            'aksi' => 'final',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => [
                'kadar_air' => '4.8',
                'warna' => 'Bening',
            ],
        ])->assertRedirect(route('inspector.reports.show', $inspection));

        $this->assertSame(OrderStatus::LOLOS_INSPEKSI, $confirmedPo->fresh()->status);
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $confirmedPo->id_purchase_order,
            'dari' => OrderStatus::DIKONFIRMASI->value,
            'ke' => OrderStatus::INSPEKSI->value,
        ]);
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $confirmedPo->id_purchase_order,
            'dari' => OrderStatus::INSPEKSI->value,
            'ke' => OrderStatus::LOLOS_INSPEKSI->value,
        ]);
    }

    public function test_unduh_bukti_digital_listing_seller_terotorisasi_dan_tolak_akses_tidak_sah(): void
    {
        Storage::fake('public');

        $listingId = $this->purchaseOrder->rfqContract->listings_id_listings;
        $path = Storage::disk('public')->putFile(
            'listings/sampel',
            UploadedFile::fake()->create('sampel-pp.pdf', 100, 'application/pdf')
        );

        $attachment = ListingAttachment::create([
            'jenis' => 'FOTO_SAMPEL',
            'file_url' => $path,
            'tanggal_pengambilan' => now()->toDateString(),
            'listings_id_listings' => $listingId,
            'status' => 'AKTIF',
        ]);

        $otherListing = Listing::factory()->create([
            'companies_id_company' => $this->sellerCompany->id_company,
            'categories_id_categories' => $this->category->id_categories,
        ]);
        $otherAttachment = ListingAttachment::create([
            'jenis' => 'SERTIFIKAT_LAB',
            'file_url' => $path,
            'tanggal_pengambilan' => now()->toDateString(),
            'listings_id_listings' => $otherListing->id_listings,
            'status' => 'AKTIF',
        ]);

        $downloadUrl = route('inspector.reports.listing-evidence.download', [$this->inspection, $attachment]);

        // Tautan tampil pada Layar 36 dan dapat diunduh oleh Inspector yang ditugaskan serta Admin
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.show', $this->inspection))
            ->assertOk()
            ->assertSee($downloadUrl);

        $this->actingAs($this->inspector)->get($downloadUrl)->assertOk();
        $this->actingAs($this->admin)->get($downloadUrl)->assertOk();

        // Inspector lain, Seller sebelum laporan FINAL, dan perusahaan luar ditolak (403)
        $this->actingAs($this->otherInspector)->get($downloadUrl)->assertForbidden();
        $this->actingAs($this->seller)->get($downloadUrl)->assertForbidden();
        $this->actingAs($this->outsiderCompanyUser)->get($downloadUrl)->assertForbidden();

        // Lampiran dari listing lain tidak bisa diakses lewat inspeksi ini (404)
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.listing-evidence.download', [$this->inspection, $otherAttachment]))
            ->assertNotFound();
    }

    public function test_riwayat_penugasan_admin_menampilkan_status_dan_tautan_laporan_mutu(): void
    {
        InspectionResult::factory()->gagal()->create([
            'inspections_id_inspection' => $this->inspection->id_inspection,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.inspections.index'));

        $response->assertOk();
        $response->assertSee('Laporan Mutu');
        $response->assertSee('Final');
        $response->assertSee('Tidak lolos');
        $response->assertSee(route('inspector.reports.show', $this->inspection));
    }

    public function test_pencarian_dan_filter_hasil_mutu_pada_daftar_laporan_berfungsi(): void
    {
        $specialSeller = Company::factory()->seller()->create(['nama' => 'PT Kertas Nusantara Unik']);
        $specialCategory = Category::factory()->create(['nama' => 'Karton Bergelombang Khusus']);
        $specialListing = Listing::factory()->create([
            'companies_id_company' => $specialSeller->id_company,
            'categories_id_categories' => $specialCategory->id_categories,
        ]);
        $specialContract = RfqContract::factory()->disepakati()->create([
            'companies_id_company' => $this->buyerCompany->id_company,
            'listings_id_listings' => $specialListing->id_listings,
        ]);

        $poLulus = PurchaseOrder::factory()->create([
            'companies_id_seller' => $specialSeller->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $specialContract->id_rfq_contract,
            'status' => OrderStatus::LOLOS_INSPEKSI,
        ]);
        $insLulus = Inspection::factory()->selesai()->create([
            'purchase_orders_id_purchase_order' => $poLulus->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
        ]);
        InspectionResult::factory()->lulus()->create([
            'inspections_id_inspection' => $insLulus->id_inspection,
        ]);

        $poGagal = PurchaseOrder::factory()->create([
            'status' => OrderStatus::GAGAL_INSPEKSI,
        ]);
        $insGagal = Inspection::factory()->selesai()->create([
            'purchase_orders_id_purchase_order' => $poGagal->id_purchase_order,
            'users_id_user' => $this->inspector->id_user,
        ]);
        InspectionResult::factory()->gagal()->create([
            'inspections_id_inspection' => $insGagal->id_inspection,
        ]);

        // Filter hasil LULUS hanya menampilkan PO lulus
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index', ['hasil' => 'LULUS']))
            ->assertOk()
            ->assertSee('PO #'.$poLulus->id_purchase_order)
            ->assertDontSee('PO #'.$poGagal->id_purchase_order);

        // Filter hasil GAGAL hanya menampilkan PO gagal
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index', ['hasil' => 'GAGAL']))
            ->assertOk()
            ->assertSee('PO #'.$poGagal->id_purchase_order)
            ->assertDontSee('PO #'.$poLulus->id_purchase_order);

        // Pencarian berdasarkan nama Seller, kategori material, dan nomor PO
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index', ['search' => 'Kertas Nusantara Unik']))
            ->assertOk()
            ->assertSee('PO #'.$poLulus->id_purchase_order)
            ->assertDontSee('PO #'.$poGagal->id_purchase_order);

        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index', ['search' => 'Karton Bergelombang Khusus']))
            ->assertOk()
            ->assertSee('PO #'.$poLulus->id_purchase_order)
            ->assertDontSee('PO #'.$poGagal->id_purchase_order);

        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index', ['search' => 'PO #'.$poGagal->id_purchase_order]))
            ->assertOk()
            ->assertSee('PO #'.$poGagal->id_purchase_order)
            ->assertDontSee('PO #'.$poLulus->id_purchase_order);
    }

    public function test_ringkasan_kpi_laporan_mutu_terisolasi_per_inspector_dan_menyeluruh_untuk_admin(): void
    {
        // Tambah 1 draf & 1 lulus milik inspector utama, serta 1 gagal milik inspector lain
        $insDraft = Inspection::factory()->diproses()->create([
            'users_id_user' => $this->inspector->id_user,
        ]);
        InspectionResult::factory()->draf()->create([
            'inspections_id_inspection' => $insDraft->id_inspection,
        ]);

        $insLulus = Inspection::factory()->selesai()->create([
            'users_id_user' => $this->inspector->id_user,
        ]);
        InspectionResult::factory()->lulus()->create([
            'inspections_id_inspection' => $insLulus->id_inspection,
        ]);

        $otherInsGagal = Inspection::factory()->selesai()->create([
            'users_id_user' => $this->otherInspector->id_user,
        ]);
        InspectionResult::factory()->gagal()->create([
            'inspections_id_inspection' => $otherInsGagal->id_inspection,
        ]);

        $evaluator = app(InspectionEvaluator::class);
        $inspectorCounts = $evaluator->getReportSummaryCounts($this->inspector);
        $adminCounts = $evaluator->getReportSummaryCounts($this->admin);

        // Inspector utama hanya melihat miliknya: 1 belum diisi (setUp), 1 draf, 1 lulus, 0 gagal
        $this->assertSame(1, $inspectorCounts['belum_diisi']);
        $this->assertSame(1, $inspectorCounts['draf']);
        $this->assertSame(1, $inspectorCounts['lulus']);
        $this->assertSame(0, $inspectorCounts['gagal']);

        // Admin mencakup seluruh platform (minimal >= milik inspector utama + 1 gagal milik inspector lain)
        $this->assertGreaterThanOrEqual(1, $adminCounts['gagal']);

        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.index'))
            ->assertOk()
            ->assertSee('Ringkasan laporan verifikasi mutu')
            ->assertSee('Final · Lolos')
            ->assertSee('Final · Tidak lolos');
    }

    public function test_unduh_lampiran_per_parameter_dan_penanganan_404_bila_berkas_tidak_ada(): void
    {
        Storage::fake('local');

        // Sebelum laporan ada -> 404
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.download', $this->inspection))
            ->assertNotFound();

        // Unggah hanya lampiran parameter kadar_air
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::LAB->value,
            'nilai' => ['kadar_air' => '4.4', 'warna' => 'Bening'],
            'lampiran_param' => [
                'kadar_air' => UploadedFile::fake()->create('uji-kadar-air.pdf', 90, 'application/pdf'),
            ],
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        // Unduh lampiran parameter valid -> 200; parameter tak dikenal -> 404
        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.download', [$this->inspection, 'param' => 'kadar_air']))
            ->assertOk();

        $this->actingAs($this->inspector)
            ->get(route('inspector.reports.download', [$this->inspection, 'param' => 'parameter_tidak_ada']))
            ->assertNotFound();
    }

    public function test_layar_36_menampilkan_payload_format_demo_scenario_seeder_dengan_akurat(): void
    {
        InspectionResult::create([
            'inspections_id_inspection' => $this->inspection->id_inspection,
            'parameter_uji' => [
                'kadar_air_persen' => 4.7,
                'kadar_air_maks_persen' => 5.0,
                'kontaminan' => 'tidak ditemukan',
                'catatan' => 'Catatan sampel dari seeder demo',
            ],
            'sumber_bukti' => InspectionEvidenceSource::FOTO,
            'hasil' => InspectionOutcome::LULUS,
            'lampiran_url' => null,
            'status' => InspectionResultStatus::FINAL,
        ]);

        $this->actingAs($this->buyer)
            ->get(route('inspector.reports.show', $this->inspection))
            ->assertOk()
            ->assertSee('4.7 %')
            ->assertSee('Catatan sampel dari seeder demo')
            ->assertSee('Final')
            ->assertSee('Lolos');
    }

    public function test_finalisasi_dibatalkan_bila_putfile_lampiran_parameter_mengembalikan_false(): void
    {
        $fakeDisk = Storage::fake('local');
        $diskMock = Mockery::mock($fakeDisk)->makePartial();
        $diskMock->shouldReceive('putFile')
            ->once()
            ->andReturn(false);
        Storage::set('local', $diskMock);

        $historyCountBefore = DB::table('order_status_history')
            ->where('purchase_orders_id_purchase_order', $this->purchaseOrder->id_purchase_order)
            ->count();
        $notifCountBefore = DB::table('notifications')
            ->whereIn('jenis', ['INSPEKSI_LOLOS', 'INSPEKSI_GAGAL'])
            ->count();

        $response = $this->actingAs($this->inspector)
            ->from(route('inspector.reports.show', $this->inspection))
            ->post(route('inspector.reports.save', $this->inspection), [
                'aksi' => 'final',
                'sumber_bukti' => InspectionEvidenceSource::LAB->value,
                'nilai' => [
                    'kadar_air' => '4.5',
                    'warna' => 'Bening',
                ],
                'ringkasan' => 'Coba finalisasi saat storage gagal menulis lampiran parameter.',
                'lampiran_param' => [
                    'kadar_air' => UploadedFile::fake()->create('param-gagal.pdf', 80, 'application/pdf'),
                ],
            ]);

        $response->assertRedirect(route('inspector.reports.show', $this->inspection));
        $response->assertSessionHasErrors('lampiran_param.kadar_air');

        $this->assertDatabaseMissing('inspection_results', [
            'inspections_id_inspection' => $this->inspection->id_inspection,
        ]);

        $this->inspection->refresh();
        $this->purchaseOrder->refresh();

        $this->assertSame(Inspection::STATUS_DITUGASKAN, $this->inspection->status);
        $this->assertSame(OrderStatus::INSPEKSI, $this->purchaseOrder->status);
        $this->assertSame(
            $historyCountBefore,
            DB::table('order_status_history')
                ->where('purchase_orders_id_purchase_order', $this->purchaseOrder->id_purchase_order)
                ->count()
        );
        $this->assertSame(
            $notifCountBefore,
            DB::table('notifications')
                ->whereIn('jenis', ['INSPEKSI_LOLOS', 'INSPEKSI_GAGAL'])
                ->count()
        );
    }

    public function test_finalisasi_gagal_sebagian_pada_lampiran_utama_membersihkan_file_baru_dan_mempertahankan_lampiran_lama(): void
    {
        $fakeDisk = Storage::fake('local');

        // Simpan draf awal dengan lampiran parameter & lampiran utama lama
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => [
                'kadar_air' => '4.2',
                'warna' => 'Bening',
            ],
            'ringkasan' => 'Draf awal sebelum finalisasi.',
            'lampiran_param' => [
                'kadar_air' => UploadedFile::fake()->create('param-lama.pdf', 75, 'application/pdf'),
            ],
            'lampiran' => UploadedFile::fake()->create('utama-lama.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        $draftResult = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $oldMainPath = (string) $draftResult->lampiran_url;
        $oldParamPath = (string) ($draftResult->parameter_uji['items'][0]['lampiran_url'] ?? '');

        $this->assertNotSame('', $oldMainPath);
        $this->assertNotSame('', $oldParamPath);
        $this->assertTrue($fakeDisk->exists($oldMainPath));
        $this->assertTrue($fakeDisk->exists($oldParamPath));

        $historyCountBefore = DB::table('order_status_history')
            ->where('purchase_orders_id_purchase_order', $this->purchaseOrder->id_purchase_order)
            ->count();
        $notifCountBefore = DB::table('notifications')
            ->whereIn('jenis', ['INSPEKSI_LOLOS', 'INSPEKSI_GAGAL'])
            ->count();

        // Unggahan pertama (lampiran parameter baru) berhasil ditulis; unggahan kedua (lampiran utama) mengembalikan false
        $capturedNewParamPath = null;
        $callCount = 0;
        $diskMock = Mockery::mock($fakeDisk)->makePartial();
        $diskMock->shouldReceive('putFile')
            ->twice()
            ->andReturnUsing(function (string $path, mixed $file) use ($fakeDisk, &$callCount, &$capturedNewParamPath): string|false {
                $callCount++;
                if ($callCount === 1) {
                    $stored = $fakeDisk->putFile($path, $file);
                    $capturedNewParamPath = is_string($stored) ? $stored : null;

                    return $stored;
                }

                return false;
            });
        Storage::set('local', $diskMock);

        $response = $this->actingAs($this->inspector)
            ->from(route('inspector.reports.show', $this->inspection))
            ->post(route('inspector.reports.save', $this->inspection), [
                'aksi' => 'final',
                'sumber_bukti' => InspectionEvidenceSource::LAB->value,
                'nilai' => [
                    'kadar_air' => '4.6',
                    'warna' => 'Putih bersih',
                ],
                'ringkasan' => 'Upaya finalisasi gagal sebagian.',
                'lampiran_param' => [
                    'kadar_air' => UploadedFile::fake()->create('param-baru.pdf', 80, 'application/pdf'),
                ],
                'lampiran' => UploadedFile::fake()->create('utama-baru.pdf', 110, 'application/pdf'),
            ]);

        $response->assertRedirect(route('inspector.reports.show', $this->inspection));
        $response->assertSessionHasErrors('lampiran');

        // File baru yang terlanjur ditulis harus dibersihkan; file lama harus tetap ada
        $this->assertIsString($capturedNewParamPath);
        $this->assertFalse($fakeDisk->exists($capturedNewParamPath));
        $this->assertTrue($fakeDisk->exists($oldMainPath));
        $this->assertTrue($fakeDisk->exists($oldParamPath));

        $draftResult->refresh();
        $this->inspection->refresh();
        $this->purchaseOrder->refresh();

        $this->assertSame(InspectionResultStatus::DRAF, $draftResult->status);
        $this->assertNull($draftResult->hasil);
        $this->assertSame($oldMainPath, $draftResult->lampiran_url);
        $this->assertSame($oldParamPath, $draftResult->parameter_uji['items'][0]['lampiran_url'] ?? null);
        $this->assertSame('Draf awal sebelum finalisasi.', $draftResult->summaryText());
        $this->assertSame(Inspection::STATUS_DIPROSES, $this->inspection->status);
        $this->assertSame(OrderStatus::INSPEKSI, $this->purchaseOrder->status);
        $this->assertSame(
            $historyCountBefore,
            DB::table('order_status_history')
                ->where('purchase_orders_id_purchase_order', $this->purchaseOrder->id_purchase_order)
                ->count()
        );
        $this->assertSame(
            $notifCountBefore,
            DB::table('notifications')
                ->whereIn('jenis', ['INSPEKSI_LOLOS', 'INSPEKSI_GAGAL'])
                ->count()
        );
    }

    public function test_finalisasi_dibatalkan_konsisten_bila_storage_putfile_melempar_exception(): void
    {
        $fakeDisk = Storage::fake('local');

        // Simpan draf awal dengan lampiran utama lama
        $this->actingAs($this->inspector)->post(route('inspector.reports.save', $this->inspection), [
            'aksi' => 'draf',
            'sumber_bukti' => InspectionEvidenceSource::FOTO->value,
            'nilai' => [
                'kadar_air' => '4.3',
                'warna' => 'Bening',
            ],
            'lampiran' => UploadedFile::fake()->create('utama-lama-exc.pdf', 90, 'application/pdf'),
        ])->assertRedirect(route('inspector.reports.show', $this->inspection));

        $draftResult = InspectionResult::where('inspections_id_inspection', $this->inspection->id_inspection)->firstOrFail();
        $oldMainPath = (string) $draftResult->lampiran_url;

        $historyCountBefore = DB::table('order_status_history')
            ->where('purchase_orders_id_purchase_order', $this->purchaseOrder->id_purchase_order)
            ->count();
        $notifCountBefore = DB::table('notifications')
            ->whereIn('jenis', ['INSPEKSI_LOLOS', 'INSPEKSI_GAGAL'])
            ->count();

        $capturedNewParamPath = null;
        $callCount = 0;
        $diskMock = Mockery::mock($fakeDisk)->makePartial();
        $diskMock->shouldReceive('putFile')
            ->twice()
            ->andReturnUsing(function (string $path, mixed $file) use ($fakeDisk, &$callCount, &$capturedNewParamPath): string {
                $callCount++;
                if ($callCount === 1) {
                    $stored = $fakeDisk->putFile($path, $file);
                    $capturedNewParamPath = is_string($stored) ? $stored : null;

                    return (string) $stored;
                }

                throw new RuntimeException('Disk penyimpanan penuh');
            });
        Storage::set('local', $diskMock);

        $response = $this->actingAs($this->inspector)
            ->from(route('inspector.reports.show', $this->inspection))
            ->post(route('inspector.reports.save', $this->inspection), [
                'aksi' => 'final',
                'sumber_bukti' => InspectionEvidenceSource::LAB->value,
                'nilai' => [
                    'kadar_air' => '4.5',
                    'warna' => 'Bening',
                ],
                'lampiran_param' => [
                    'kadar_air' => UploadedFile::fake()->create('param-baru-exc.pdf', 80, 'application/pdf'),
                ],
                'lampiran' => UploadedFile::fake()->create('utama-baru-exc.pdf', 110, 'application/pdf'),
            ]);

        $response->assertRedirect(route('inspector.reports.show', $this->inspection));
        $response->assertSessionHasErrors('lampiran');

        $this->assertIsString($capturedNewParamPath);
        $this->assertFalse($fakeDisk->exists($capturedNewParamPath));
        $this->assertTrue($fakeDisk->exists($oldMainPath));

        $draftResult->refresh();
        $this->inspection->refresh();
        $this->purchaseOrder->refresh();

        $this->assertSame(InspectionResultStatus::DRAF, $draftResult->status);
        $this->assertNull($draftResult->hasil);
        $this->assertSame($oldMainPath, $draftResult->lampiran_url);
        $this->assertSame(Inspection::STATUS_DIPROSES, $this->inspection->status);
        $this->assertSame(OrderStatus::INSPEKSI, $this->purchaseOrder->status);
        $this->assertSame(
            $historyCountBefore,
            DB::table('order_status_history')
                ->where('purchase_orders_id_purchase_order', $this->purchaseOrder->id_purchase_order)
                ->count()
        );
        $this->assertSame(
            $notifCountBefore,
            DB::table('notifications')
                ->whereIn('jenis', ['INSPEKSI_LOLOS', 'INSPEKSI_GAGAL'])
                ->count()
        );
    }

    public function test_detail_po_menampilkan_tautan_laporan_mutu_hanya_saat_final_dan_sesuai_policy(): void
    {
        $reportUrl = route('inspector.reports.show', $this->inspection);
        $poUrl = route('po.show', $this->purchaseOrder);

        // Saat laporan masih DRAF: tautan tersembunyi di detail PO dan akses langsung ditolak Policy
        $draft = InspectionResult::factory()->draf()->create([
            'inspections_id_inspection' => $this->inspection->id_inspection,
        ]);

        foreach ([$this->seller, $this->buyer] as $party) {
            $this->actingAs($party)
                ->get($poUrl)
                ->assertOk()
                ->assertDontSee('Lihat laporan mutu')
                ->assertDontSee($reportUrl);

            $this->actingAs($party)
                ->get($reportUrl)
                ->assertForbidden();
        }

        // Setelah laporan berstatus FINAL: tautan tampil untuk Seller dan Buyer terkait
        $draft->update([
            'status' => InspectionResultStatus::FINAL,
            'hasil' => InspectionOutcome::LULUS,
        ]);

        foreach ([$this->seller, $this->buyer] as $party) {
            $this->actingAs($party)
                ->get($poUrl)
                ->assertOk()
                ->assertSee('Lihat laporan mutu')
                ->assertSee($reportUrl);

            $this->actingAs($party)
                ->get($reportUrl)
                ->assertOk();
        }

        // Perusahaan lain tetap ditolak oleh Policy baik pada detail PO maupun akses langsung ke laporan
        $this->actingAs($this->outsiderCompanyUser)
            ->get($poUrl)
            ->assertForbidden();

        $this->actingAs($this->outsiderCompanyUser)
            ->get($reportUrl)
            ->assertForbidden();
    }
}
