<?php

namespace Tests\Feature;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Models\Inspection;
use App\Models\InspectionResult;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Factory InspectionResult harus cocok dengan skema DDL MySQL `inspection_results` (SYM-23).
 */
#[Group('SYM-23')]
class InspectionResultFactoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_factory_membuat_inspection_result_draf_sesuai_ddl(): void
    {
        $result = InspectionResult::factory()->create();
        $fresh = $result->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame(InspectionResultStatus::DRAF, $fresh->status);
        $this->assertSame(InspectionEvidenceSource::FOTO, $fresh->sumber_bukti);
        $this->assertNull($fresh->hasil);
        $this->assertNull($fresh->lampiran_url);
        $this->assertIsArray($fresh->parameter_uji);
        $this->assertTrue($fresh->isDraft());
        $this->assertFalse($fresh->isFinal());
        $this->assertNotNull($fresh->summaryText());
        $this->assertInstanceOf(Inspection::class, $fresh->inspection);
        $this->assertSame($fresh->id_inspection_result, $fresh->inspection->result?->id_inspection_result);
    }

    public function test_factory_state_lulus_gagal_dan_sumber_bukti_berfungsi(): void
    {
        $lulus = InspectionResult::factory()->lulus()->lab()->create()->fresh();
        $gagal = InspectionResult::factory()->gagal()->lapangan()->create()->fresh();

        $this->assertNotNull($lulus);
        $this->assertSame(InspectionResultStatus::FINAL, $lulus->status);
        $this->assertSame(InspectionOutcome::LULUS, $lulus->hasil);
        $this->assertSame(InspectionEvidenceSource::LAB, $lulus->sumber_bukti);
        $this->assertNotNull($lulus->lampiran_url);
        $this->assertTrue($lulus->isFinal());
        $this->assertTrue($lulus->isPassed());
        $this->assertFalse($lulus->isFailed());

        $this->assertNotNull($gagal);
        $this->assertSame(InspectionResultStatus::FINAL, $gagal->status);
        $this->assertSame(InspectionOutcome::GAGAL, $gagal->hasil);
        $this->assertSame(InspectionEvidenceSource::LAPANGAN, $gagal->sumber_bukti);
        $this->assertNotNull($gagal->lampiran_url);
        $this->assertTrue($gagal->isFinal());
        $this->assertTrue($gagal->isFailed());
        $this->assertFalse($gagal->isPassed());
    }

    public function test_satu_inspeksi_hanya_boleh_memiliki_satu_inspection_result(): void
    {
        $inspection = Inspection::factory()->diproses()->create();
        InspectionResult::factory()->for($inspection)->create();

        $this->expectException(QueryException::class);

        InspectionResult::factory()->for($inspection)->create();
    }
}
