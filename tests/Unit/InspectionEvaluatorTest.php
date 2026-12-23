<?php

namespace Tests\Unit;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Models\Category;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Services\Inspector\InspectionEvaluator;
use App\Services\Notification\NotificationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-23')]
class InspectionEvaluatorTest extends TestCase
{
    private InspectionEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->evaluator = new InspectionEvaluator(new NotificationService);
    }

    public function test_summarize_assessment_mencakup_seluruh_cabang_penilaian_otomatis(): void
    {
        // 1. Belum ada parameter yang diisi
        $empty = $this->evaluator->summarizeAssessment([
            ['status' => 'BELUM_DIISI', 'wajib' => true],
            ['status' => 'BELUM_DIISI', 'wajib' => false],
        ]);
        $this->assertSame('BELUM_DIISI', $empty['code']);
        $this->assertSame('Belum diisi', $empty['label']);
        $this->assertNull($empty['outcome']);
        $this->assertSame(1, $empty['required_unfilled']);

        // 2. Semua parameter terisi dan lolos
        $allPassed = $this->evaluator->summarizeAssessment([
            ['status' => 'LULUS', 'wajib' => true],
            ['status' => 'LULUS', 'wajib' => false],
        ]);
        $this->assertSame('LULUS', $allPassed['code']);
        $this->assertSame('Lolos', $allPassed['label']);
        $this->assertSame(InspectionOutcome::LULUS, $allPassed['outcome']);
        $this->assertSame(2, $allPassed['passed']);
        $this->assertSame(0, $allPassed['failed']);

        // 3. Semua parameter yang diisi gagal
        $allFailed = $this->evaluator->summarizeAssessment([
            ['status' => 'GAGAL', 'wajib' => true],
        ]);
        $this->assertSame('GAGAL', $allFailed['code']);
        $this->assertSame('Tidak lolos', $allFailed['label']);
        $this->assertSame(InspectionOutcome::GAGAL, $allFailed['outcome']);

        // 4. Campuran lulus dan gagal -> SEBAGIAN_LOLOS dengan outcome GAGAL
        $mixed = $this->evaluator->summarizeAssessment([
            ['status' => 'LULUS', 'wajib' => true],
            ['status' => 'GAGAL', 'wajib' => true],
        ]);
        $this->assertSame('SEBAGIAN_LOLOS', $mixed['code']);
        $this->assertSame('Sebagian lolos', $mixed['label']);
        $this->assertSame(InspectionOutcome::GAGAL, $mixed['outcome']);

        // 5. Sebagian lolos tetapi masih ada parameter wajib belum diisi -> SEBAGIAN_LOLOS dengan outcome null
        $incomplete = $this->evaluator->summarizeAssessment([
            ['status' => 'LULUS', 'wajib' => true],
            ['status' => 'BELUM_DIISI', 'wajib' => true],
        ]);
        $this->assertSame('SEBAGIAN_LOLOS', $incomplete['code']);
        $this->assertSame('Sebagian lolos', $incomplete['label']);
        $this->assertNull($incomplete['outcome']);
        $this->assertSame(1, $incomplete['required_unfilled']);
    }

    public function test_build_parameter_rows_kompatibel_dengan_payload_demo_scenario_seeder(): void
    {
        $category = new Category([
            'nama' => 'Plastik PP',
            'spec_schema' => [
                ['nama' => 'Kadar Air', 'tipe' => 'number', 'satuan' => '%', 'wajib' => true],
            ],
        ]);

        $listing = new Listing(['spesifikasi' => []]);
        $listing->setRelation('category', $category);

        $contract = new RfqContract;
        $contract->setRelation('listing', $listing);

        $po = new PurchaseOrder([
            'kadar_air_maks_persen' => '5.00',
            'toleransi_kadar_air_poin' => '1.00',
        ]);
        $po->setRelation('rfqContract', $contract);

        $result = new InspectionResult([
            'parameter_uji' => [
                'kadar_air_persen' => 4.6,
                'kadar_air_maks_persen' => 5.0,
                'catatan' => 'Sesuai spesifikasi listing',
            ],
            'sumber_bukti' => InspectionEvidenceSource::FOTO,
            'status' => InspectionResultStatus::DRAF,
        ]);

        $inspection = new Inspection([
            'mode_verifikasi' => Inspection::MODE_DESK,
        ]);
        $inspection->setRelation('purchaseOrder', $po);
        $inspection->setRelation('result', $result);

        $rows = $this->evaluator->buildParameterRows($inspection);

        $this->assertCount(1, $rows);
        $this->assertSame('kadar_air', $rows[0]['key']);
        $this->assertSame('4.6', $rows[0]['nilai']);
        $this->assertSame(0.0, $rows[0]['min']);
        $this->assertSame(6.0, $rows[0]['maks']);
        $this->assertSame('LULUS', $rows[0]['status']);
        $this->assertSame('Sesuai spesifikasi listing', $result->summaryText());
    }

    public function test_build_parameter_rows_mengevaluasi_batas_min_maks_numerik_dan_target_spesifikasi(): void
    {
        $category = new Category([
            'nama' => 'Biomassa Sekam',
            'spec_schema' => [
                ['nama' => 'Nilai pH', 'tipe' => 'number', 'satuan' => 'pH', 'wajib' => true, 'min' => 5, 'maks' => 8],
                ['nama' => 'Warna', 'tipe' => 'text', 'satuan' => '', 'wajib' => false],
            ],
        ]);

        $listing = new Listing([
            'spesifikasi' => ['Warna' => 'Cokelat muda'],
        ]);
        $listing->setRelation('category', $category);

        $contract = new RfqContract;
        $contract->setRelation('listing', $listing);

        $po = new PurchaseOrder([
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
        ]);
        $po->setRelation('rfqContract', $contract);

        $result = new InspectionResult([
            'parameter_uji' => [
                'items' => [
                    ['key' => 'nilai_ph', 'nilai' => '4.2', 'sumber_bukti' => 'LAB'],
                    ['key' => 'warna', 'nilai' => 'Cokelat muda', 'sumber_bukti' => 'FOTO'],
                ],
            ],
            'sumber_bukti' => InspectionEvidenceSource::LAB,
            'status' => InspectionResultStatus::DRAF,
        ]);

        $inspection = new Inspection([
            'mode_verifikasi' => Inspection::MODE_LAPANGAN,
        ]);
        $inspection->setRelation('purchaseOrder', $po);
        $inspection->setRelation('result', $result);

        $rows = $this->evaluator->buildParameterRows($inspection);

        $this->assertCount(2, $rows);
        $this->assertSame('nilai_ph', $rows[0]['key']);
        $this->assertSame('GAGAL', $rows[0]['status']);
        $this->assertSame('Tidak lolos', $rows[0]['status_label']);
        $this->assertSame('warna', $rows[1]['key']);
        $this->assertSame('Target: Cokelat muda', $rows[1]['ambang_label']);
        $this->assertSame('LULUS', $rows[1]['status']);
    }

    #[DataProvider('moistureParameterTypes')]
    public function test_label_kadar_air_bertanda_hubung_memakai_fallback_ambang_po_dan_gagal_bila_melewati_batas(string $type): void
    {
        $category = new Category([
            'nama' => 'Serbuk Kayu',
            'spec_schema' => [
                ['nama' => 'Kadar-Air', 'tipe' => $type, 'satuan' => '%', 'wajib' => true],
            ],
        ]);

        $listing = new Listing(['spesifikasi' => []]);
        $listing->setRelation('category', $category);

        $contract = new RfqContract;
        $contract->setRelation('listing', $listing);

        $po = new PurchaseOrder([
            'kadar_air_maks_persen' => '5.00',
            'toleransi_kadar_air_poin' => '1.00',
        ]);
        $po->setRelation('rfqContract', $contract);

        $result = new InspectionResult([
            'parameter_uji' => [
                'items' => [
                    ['key' => 'kadar_air', 'nilai' => '6.5', 'sumber_bukti' => 'LAB'],
                ],
            ],
            'sumber_bukti' => InspectionEvidenceSource::LAB,
            'status' => InspectionResultStatus::DRAF,
        ]);

        $inspection = new Inspection([
            'mode_verifikasi' => Inspection::MODE_DESK,
        ]);
        $inspection->setRelation('purchaseOrder', $po);
        $inspection->setRelation('result', $result);

        $rows = $this->evaluator->buildParameterRows($inspection);

        $this->assertCount(1, $rows);
        $this->assertSame('kadar_air', $rows[0]['key']);
        $this->assertSame(0.0, $rows[0]['min']);
        $this->assertSame(6.0, $rows[0]['maks']);
        $this->assertSame('GAGAL', $rows[0]['status']);
        $this->assertSame('Tidak lolos', $rows[0]['status_label']);

        // Pastikan maks eksplisit pada skema tetap diprioritaskan di atas ambang snapshot PO
        $categoryExplicit = new Category([
            'nama' => 'Serbuk Kayu Ketat',
            'spec_schema' => [
                ['nama' => 'Kadar-Air', 'tipe' => $type, 'satuan' => '%', 'wajib' => true, 'maks' => 4.0],
            ],
        ]);
        $listing->setRelation('category', $categoryExplicit);

        $explicitRows = $this->evaluator->buildParameterRows($inspection);
        $this->assertCount(1, $explicitRows);
        $this->assertSame(4.0, $explicitRows[0]['maks']);
        $this->assertSame('GAGAL', $explicitRows[0]['status']);
    }

    public static function moistureParameterTypes(): array
    {
        return [
            'angka' => ['number'],
            'teks' => ['text'],
        ];
    }

    public function test_skema_kategori_dengan_entri_non_array_dilewati_tanpa_type_error(): void
    {
        // 1. Skema campuran entri null/non-array dan entri valid
        $categoryMixed = new Category([
            'nama' => 'Kategori Legacy Campuran',
            'spec_schema' => [
                null,
                'entri-tidak-valid',
                ['nama' => 'Warna', 'tipe' => 'text', 'satuan' => '', 'wajib' => true],
            ],
        ]);

        $listing = new Listing(['spesifikasi' => ['Warna' => 'Putih']]);
        $listing->setRelation('category', $categoryMixed);

        $contract = new RfqContract;
        $contract->setRelation('listing', $listing);

        $po = new PurchaseOrder([
            'kadar_air_maks_persen' => null,
            'toleransi_kadar_air_poin' => null,
        ]);
        $po->setRelation('rfqContract', $contract);

        $inspection = new Inspection(['mode_verifikasi' => Inspection::MODE_DESK]);
        $inspection->setRelation('purchaseOrder', $po);
        $inspection->setRelation('result', null);

        $mixedRows = $this->evaluator->buildParameterRows($inspection);

        $this->assertCount(1, $mixedRows);
        $this->assertSame('warna', $mixedRows[0]['key']);
        $this->assertSame('Warna', $mixedRows[0]['nama']);

        // 2. Skema yang seluruh entrinya non-array harus jatuh ke parameter fallback
        $categoryAllInvalid = new Category([
            'nama' => 'Kategori Legacy Kosong',
            'spec_schema' => [null, 'rusak', 123],
        ]);
        $listing->setRelation('category', $categoryAllInvalid);

        $fallbackRows = $this->evaluator->buildParameterRows($inspection);

        $this->assertCount(1, $fallbackRows);
        $this->assertSame('kesesuaian_spesifikasi', $fallbackRows[0]['key']);
        $this->assertSame('Kesesuaian Spesifikasi Material', $fallbackRows[0]['nama']);
    }
}
