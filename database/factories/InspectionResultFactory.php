<?php

namespace Database\Factories;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Models\Inspection;
use App\Models\InspectionResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InspectionResult>
 */
class InspectionResultFactory extends Factory
{
    protected $model = InspectionResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parameter_uji' => [
                'kadar_air_persen' => 4.2,
                'kadar_air_maks_persen' => 5.0,
                'kontaminan' => 'tidak ditemukan',
                'catatan' => 'Sesuai spesifikasi listing',
            ],
            'sumber_bukti' => InspectionEvidenceSource::FOTO,
            'hasil' => null,
            'lampiran_url' => null,
            'status' => InspectionResultStatus::DRAF,
            'inspections_id_inspection' => Inspection::factory()->diproses(),
        ];
    }

    public function draf(): static
    {
        return $this->state(fn () => [
            'hasil' => null,
            'lampiran_url' => null,
            'status' => InspectionResultStatus::DRAF,
        ]);
    }

    public function final(): static
    {
        return $this->state(fn () => [
            'hasil' => InspectionOutcome::LULUS,
            'lampiran_url' => 'inspections/hasil_'.fake()->uuid().'.pdf',
            'status' => InspectionResultStatus::FINAL,
        ]);
    }

    public function lulus(): static
    {
        return $this->state(fn () => [
            'parameter_uji' => [
                'kadar_air_persen' => 3.5,
                'kadar_air_maks_persen' => 5.0,
                'kontaminan' => 'tidak ditemukan',
                'catatan' => 'Sesuai spesifikasi listing',
            ],
            'hasil' => InspectionOutcome::LULUS,
            'lampiran_url' => 'inspections/hasil_'.fake()->uuid().'.pdf',
            'status' => InspectionResultStatus::FINAL,
        ]);
    }

    public function gagal(): static
    {
        return $this->state(fn () => [
            'parameter_uji' => [
                'kadar_air_persen' => 8.5,
                'kadar_air_maks_persen' => 5.0,
                'kontaminan' => 'tanah dan air tergenang',
                'catatan' => 'Sampel basah, melewati batas toleransi kategori',
            ],
            'hasil' => InspectionOutcome::GAGAL,
            'lampiran_url' => 'inspections/hasil_'.fake()->uuid().'.pdf',
            'status' => InspectionResultStatus::FINAL,
        ]);
    }

    public function foto(): static
    {
        return $this->state(fn () => [
            'sumber_bukti' => InspectionEvidenceSource::FOTO,
        ]);
    }

    public function lab(): static
    {
        return $this->state(fn () => [
            'sumber_bukti' => InspectionEvidenceSource::LAB,
        ]);
    }

    public function lapangan(): static
    {
        return $this->state(fn () => [
            'sumber_bukti' => InspectionEvidenceSource::LAPANGAN,
        ]);
    }
}
