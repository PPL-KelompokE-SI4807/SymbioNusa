<?php

namespace App\Services\Inspector;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Support\StatusMap;

/**
 * Penyusun baris parameter pemeriksaan dan evaluator ambang batas otomatis (PBI-19 / SYM-23).
 */
class InspectionParameterEvaluator
{
    public function __construct(
        private ?InspectionParameterSchema $schema = null
    ) {
        $this->schema ??= new InspectionParameterSchema;
    }

    /**
     * Membangun daftar baris parameter pemeriksaan beserta ambang batas, nilai tersimpan, dan status evaluasi.
     *
     * @return list<array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null,
     *     ambang_label: string,
     *     nilai_dijanjikan: string|null,
     *     nilai: string|null,
     *     sumber_bukti: string,
     *     lampiran_url: string|null,
     *     status: string,
     *     status_label: string,
     *     status_badge: string
     * }>
     */
    public function buildParameterRows(Inspection $inspection): array
    {
        $inspection->loadMissing([
            'purchaseOrder.rfqContract.listing.category',
            'result',
        ]);

        $po = $inspection->purchaseOrder;
        $listing = $po->rfqContract?->listing;
        $result = $inspection->result;
        $savedPayload = is_array($result?->parameter_uji) ? $result->parameter_uji : [];
        $savedItemsByKey = $this->indexSavedItems($savedPayload);
        $definitions = $this->schema->extractDefinitions($listing?->category?->spec_schema, $po);
        $defaultEvidence = $this->resolveDefaultEvidence($inspection, $result);
        $promisedSpecs = is_array($listing?->spesifikasi) ? $listing->spesifikasi : [];

        return array_map(
            fn (array $def): array => $this->buildSingleRow($def, $savedItemsByKey, $savedPayload, $promisedSpecs, $defaultEvidence),
            $definitions
        );
    }

    /**
     * Menghitung ringkasan penilaian otomatis dari baris-baris parameter pemeriksaan.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{
     *     code: string,
     *     label: string,
     *     badge: string,
     *     outcome: InspectionOutcome|null,
     *     total: int,
     *     filled: int,
     *     passed: int,
     *     failed: int,
     *     required_unfilled: int
     * }
     */
    public function summarizeAssessment(array $rows): array
    {
        $filled = 0;
        $passed = 0;
        $failed = 0;
        $requiredUnfilled = 0;

        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? 'BELUM_DIISI');
            if ($status === 'LULUS') {
                $filled++;
                $passed++;
            } elseif ($status === 'GAGAL') {
                $filled++;
                $failed++;
            } elseif (! empty($row['wajib'])) {
                $requiredUnfilled++;
            }
        }

        [$code, $mapKey, $outcome] = $this->resolveSummaryState($filled, $passed, $failed, $requiredUnfilled);

        return [
            'code' => $code,
            'label' => StatusMap::label('inspection_results.hasil', $mapKey),
            'badge' => StatusMap::badge('inspection_results.hasil', $mapKey),
            'outcome' => $outcome,
            'total' => count($rows),
            'filled' => $filled,
            'passed' => $passed,
            'failed' => $failed,
            'required_unfilled' => $requiredUnfilled,
        ];
    }

    /**
     * Mengevaluasi satu nilai parameter terhadap aturan tipe dan ambang batasnya.
     *
     * @param  array<string, mixed>  $def
     */
    public function evaluateSingleParameter(array $def, ?string $rawValue): string
    {
        if ($rawValue === null || trim($rawValue) === '') {
            return 'BELUM_DIISI';
        }

        $value = trim($rawValue);

        if ($def['tipe'] === 'number') {
            return $this->evaluateNumericParameter($def, $value);
        }

        if ($def['tipe'] === 'select' && ! empty($def['pilihan']) && is_array($def['pilihan'])) {
            return in_array($value, $def['pilihan'], true) ? 'LULUS' : 'GAGAL';
        }

        return 'LULUS';
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function parameterStatusMeta(string $status): array
    {
        $mapKey = match ($status) {
            'LULUS', 'GAGAL' => $status,
            default => '',
        };

        return [
            StatusMap::label('inspection_results.hasil', $mapKey),
            StatusMap::badge('inspection_results.hasil', $mapKey),
        ];
    }

    /**
     * @param  array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }  $def
     * @param  array<string, array<string, mixed>>  $savedItemsByKey
     * @param  array<string, mixed>  $savedPayload
     * @param  array<string, mixed>  $promisedSpecs
     * @return array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null,
     *     ambang_label: string,
     *     nilai_dijanjikan: string|null,
     *     nilai: string|null,
     *     sumber_bukti: string,
     *     lampiran_url: string|null,
     *     status: string,
     *     status_label: string,
     *     status_badge: string
     * }
     */
    private function buildSingleRow(
        array $def,
        array $savedItemsByKey,
        array $savedPayload,
        array $promisedSpecs,
        string $defaultEvidence
    ): array {
        $key = $def['key'];
        $saved = $savedItemsByKey[$key] ?? [];
        $nilai = $this->resolveSavedValue($saved, $savedPayload, $key);
        $promised = $this->schema->resolvePromisedValue($promisedSpecs, $def['nama'], $key);
        $evalStatus = $this->evaluateSingleParameter($def, $nilai);
        [$statusLabel, $statusBadge] = $this->parameterStatusMeta($evalStatus);

        return [
            'key' => $key,
            'nama' => $def['nama'],
            'tipe' => $def['tipe'],
            'satuan' => $def['satuan'],
            'wajib' => $def['wajib'],
            'pilihan' => $def['pilihan'],
            'min' => $def['min'],
            'maks' => $def['maks'],
            'ambang_label' => $this->schema->formatThresholdLabel($def, $promised),
            'nilai_dijanjikan' => $promised,
            'nilai' => $nilai,
            'sumber_bukti' => isset($saved['sumber_bukti']) && is_string($saved['sumber_bukti'])
                ? $saved['sumber_bukti']
                : $defaultEvidence,
            'lampiran_url' => isset($saved['lampiran_url']) && is_string($saved['lampiran_url'])
                ? $saved['lampiran_url']
                : null,
            'status' => $evalStatus,
            'status_label' => $statusLabel,
            'status_badge' => $statusBadge,
        ];
    }

    /**
     * @param  array<string, mixed>  $savedPayload
     * @return array<string, array<string, mixed>>
     */
    private function indexSavedItems(array $savedPayload): array
    {
        if (! isset($savedPayload['items']) || ! is_array($savedPayload['items'])) {
            return [];
        }

        $indexed = [];
        foreach ($savedPayload['items'] as $item) {
            if (is_array($item) && isset($item['key']) && is_string($item['key'])) {
                $indexed[$item['key']] = $item;
            }
        }

        return $indexed;
    }

    private function resolveDefaultEvidence(Inspection $inspection, ?InspectionResult $result): string
    {
        if ($result !== null && $result->sumber_bukti !== null) {
            return $result->sumber_bukti->value;
        }

        return $inspection->mode_verifikasi === Inspection::MODE_LAPANGAN
            ? InspectionEvidenceSource::LAPANGAN->value
            : InspectionEvidenceSource::FOTO->value;
    }

    /**
     * @param  array<string, mixed>  $saved
     * @param  array<string, mixed>  $savedPayload
     */
    private function resolveSavedValue(array $saved, array $savedPayload, string $key): ?string
    {
        if (isset($saved['nilai']) && $saved['nilai'] !== '') {
            return (string) $saved['nilai'];
        }

        // Kompatibilitas dengan format JSON DemoScenarioSeeder jika belum memiliki array 'items'
        if ($key === 'kadar_air' && isset($savedPayload['kadar_air_persen'])) {
            return (string) $savedPayload['kadar_air_persen'];
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string, 2: InspectionOutcome|null}
     */
    private function resolveSummaryState(int $filled, int $passed, int $failed, int $requiredUnfilled): array
    {
        if ($filled === 0) {
            return ['BELUM_DIISI', '', null];
        }

        if ($failed > 0 && $passed > 0) {
            return ['SEBAGIAN_LOLOS', 'SEBAGIAN_LOLOS', InspectionOutcome::GAGAL];
        }

        if ($failed > 0) {
            return ['GAGAL', InspectionOutcome::GAGAL->value, InspectionOutcome::GAGAL];
        }

        if ($requiredUnfilled > 0) {
            return ['SEBAGIAN_LOLOS', 'SEBAGIAN_LOLOS', null];
        }

        return ['LULUS', InspectionOutcome::LULUS->value, InspectionOutcome::LULUS];
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function evaluateNumericParameter(array $def, string $value): string
    {
        if (! is_numeric($value)) {
            return 'GAGAL';
        }

        $numeric = (float) $value;
        $belowMin = isset($def['min']) && $numeric < (float) $def['min'];
        $aboveMax = isset($def['maks']) && $numeric > (float) $def['maks'];

        return ($belowMin || $aboveMax) ? 'GAGAL' : 'LULUS';
    }
}
