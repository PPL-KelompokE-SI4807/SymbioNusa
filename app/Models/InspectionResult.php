<?php

namespace App\Models;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel `inspection_results` sesuai DDL (PBI-19 / SYM-23).
 *
 * @property int $id_inspection_result
 * @property array<string, mixed>|null $parameter_uji
 * @property InspectionEvidenceSource|null $sumber_bukti
 * @property InspectionOutcome|null $hasil
 * @property string|null $lampiran_url
 * @property InspectionResultStatus $status
 * @property int $inspections_id_inspection
 * @property-read Inspection $inspection
 */
class InspectionResult extends Model
{
    use HasFactory;

    protected $table = 'inspection_results';

    protected $primaryKey = 'id_inspection_result';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_inspection_result',
        'parameter_uji',
        'sumber_bukti',
        'hasil',
        'lampiran_url',
        'status',
        'inspections_id_inspection',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parameter_uji' => 'array',
            'sumber_bukti' => InspectionEvidenceSource::class,
            'hasil' => InspectionOutcome::class,
            'status' => InspectionResultStatus::class,
            'inspections_id_inspection' => 'integer',
        ];
    }

    /**
     * Relasi ke penugasan inspeksi induk.
     *
     * @return BelongsTo<Inspection, $this>
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class, 'inspections_id_inspection', 'id_inspection');
    }

    public function isDraft(): bool
    {
        return $this->status === InspectionResultStatus::DRAF;
    }

    public function isFinal(): bool
    {
        return $this->status === InspectionResultStatus::FINAL;
    }

    public function isPassed(): bool
    {
        return $this->hasil === InspectionOutcome::LULUS;
    }

    public function isFailed(): bool
    {
        return $this->hasil === InspectionOutcome::GAGAL;
    }

    public function formattedNumber(): string
    {
        return 'LHM-'.str_pad((string) $this->id_inspection_result, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil ringkasan hasil temuan dari JSON parameter_uji (kompatibel dengan catatan DemoScenarioSeeder).
     */
    public function summaryText(): ?string
    {
        $payload = $this->parameter_uji;
        if (! is_array($payload)) {
            return null;
        }

        $text = $payload['ringkasan'] ?? $payload['catatan'] ?? null;

        return is_string($text) && trim($text) !== '' ? $text : null;
    }
}
