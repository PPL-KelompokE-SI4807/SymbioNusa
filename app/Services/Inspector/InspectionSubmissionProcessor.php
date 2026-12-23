<?php

namespace App\Services\Inspector;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Models\Inspection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Pemroses input formulir verifikasi mutu, unggahan lampiran per parameter,
 * validasi kelengkapan finalisasi, dan penyusun payload `parameter_uji` (PBI-19 / SYM-23).
 */
class InspectionSubmissionProcessor
{
    public function __construct(
        private ?InspectionParameterEvaluator $parameterEvaluator = null,
        private ?InspectionAttachmentStorage $attachmentStorage = null
    ) {
        $this->parameterEvaluator ??= new InspectionParameterEvaluator;
        $this->attachmentStorage ??= new InspectionAttachmentStorage;
    }

    /**
     * Memproses input formulir parameter pemeriksaan, mengunggah lampiran per item,
     * mengevaluasi status tiap parameter, dan menyiapkan payload JSON `parameter_uji`.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $files
     * @param  list<string>  $newlyStoredPaths
     * @param  list<string>  $replacedPaths
     * @return array{
     *     payload: array<string, mixed>,
     *     summary: array{
     *         code: string,
     *         label: string,
     *         badge: string,
     *         outcome: InspectionOutcome|null,
     *         total: int,
     *         filled: int,
     *         passed: int,
     *         failed: int,
     *         required_unfilled: int
     *     },
     *     first_param_attachment: string|null
     * }
     *
     * @throws ValidationException
     */
    public function evaluateSubmittedRows(
        Inspection $inspection,
        array $data,
        array $files,
        InspectionEvidenceSource $mainEvidence,
        bool $isFinal,
        array &$newlyStoredPaths,
        array &$replacedPaths
    ): array {
        $baseRows = $this->parameterEvaluator->buildParameterRows($inspection);
        $submittedValues = is_array($data['nilai'] ?? null) ? $data['nilai'] : [];
        $submittedSources = is_array($data['sumber_bukti_param'] ?? null) ? $data['sumber_bukti_param'] : [];
        $paramFiles = is_array($files['lampiran_param'] ?? null) ? $files['lampiran_param'] : [];

        $evaluatedRows = [];
        $unfilledRequired = [];
        $kadarAirActual = null;
        $kadarAirMaks = null;
        $firstParamAttachment = null;

        foreach ($baseRows as $row) {
            $evaluated = $this->evaluateSubmittedRow(
                $inspection,
                $row,
                $submittedValues,
                $submittedSources,
                $paramFiles,
                $mainEvidence,
                $newlyStoredPaths,
                $replacedPaths
            );

            $evaluatedRows[] = $evaluated;
            $firstParamAttachment ??= $this->detectNewlyUploadedParamAttachment($row, $evaluated);

            if ($isFinal && $row['wajib'] && $evaluated['status'] === 'BELUM_DIISI') {
                $unfilledRequired[] = $row['nama'];
            }

            if ($row['key'] === 'kadar_air' && $evaluated['nilai'] !== null && is_numeric($evaluated['nilai'])) {
                $kadarAirActual = round((float) $evaluated['nilai'], 2);
                $kadarAirMaks = $row['maks'];
            }
        }

        $summary = $this->parameterEvaluator->summarizeAssessment($evaluatedRows);
        $this->assertFinalCompleteness($isFinal, $unfilledRequired, $summary['filled']);

        return [
            'payload' => $this->buildParameterPayload($evaluatedRows, $summary['code'], $data['ringkasan'] ?? null, $kadarAirActual, $kadarAirMaks),
            'summary' => $summary,
            'first_param_attachment' => $firstParamAttachment,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $submittedValues
     * @param  array<string, mixed>  $submittedSources
     * @param  array<string, mixed>  $paramFiles
     * @param  list<string>  $newlyStoredPaths
     * @param  list<string>  $replacedPaths
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function evaluateSubmittedRow(
        Inspection $inspection,
        array $row,
        array $submittedValues,
        array $submittedSources,
        array $paramFiles,
        InspectionEvidenceSource $mainEvidence,
        array &$newlyStoredPaths,
        array &$replacedPaths
    ): array {
        $key = (string) $row['key'];
        $rawValue = array_key_exists($key, $submittedValues)
            ? trim((string) $submittedValues[$key])
            : (string) ($row['nilai'] ?? '');

        if ($row['tipe'] === 'number' && $rawValue !== '' && ! is_numeric($rawValue)) {
            throw ValidationException::withMessages([
                "nilai.{$key}" => ["Nilai parameter {$row['nama']} harus berupa angka yang valid."],
            ]);
        }

        $rowEvidence = isset($submittedSources[$key]) && is_string($submittedSources[$key]) && $submittedSources[$key] !== ''
            ? $submittedSources[$key]
            : $mainEvidence->value;

        $rowAttachment = $this->resolveParamAttachmentPath($inspection, $row, $paramFiles, $newlyStoredPaths, $replacedPaths);
        $evalStatus = $this->parameterEvaluator->evaluateSingleParameter($row, $rawValue !== '' ? $rawValue : null);
        [$statusLabel, $statusBadge] = $this->parameterEvaluator->parameterStatusMeta($evalStatus);

        return array_merge($row, [
            'nilai' => $rawValue !== '' ? $rawValue : null,
            'sumber_bukti' => $rowEvidence,
            'lampiran_url' => $rowAttachment,
            'status' => $evalStatus,
            'status_label' => $statusLabel,
            'status_badge' => $statusBadge,
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $paramFiles
     * @param  list<string>  $newlyStoredPaths
     * @param  list<string>  $replacedPaths
     *
     * @throws ValidationException
     */
    private function resolveParamAttachmentPath(
        Inspection $inspection,
        array $row,
        array $paramFiles,
        array &$newlyStoredPaths,
        array &$replacedPaths
    ): ?string {
        $key = (string) $row['key'];
        $existingAttachment = is_string($row['lampiran_url'] ?? null) ? $row['lampiran_url'] : null;

        if (! isset($paramFiles[$key]) || ! $paramFiles[$key] instanceof UploadedFile) {
            return $existingAttachment;
        }

        $uploadedPath = $this->attachmentStorage->store(
            inspection: $inspection,
            file: $paramFiles[$key],
            errorField: "lampiran_param.{$key}",
            label: "lampiran parameter {$row['nama']}"
        );

        $newlyStoredPaths[] = $uploadedPath;
        if ($existingAttachment !== null && $existingAttachment !== '') {
            $replacedPaths[] = $existingAttachment;
        }

        return $uploadedPath;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $evaluated
     */
    private function detectNewlyUploadedParamAttachment(array $row, array $evaluated): ?string
    {
        $newPath = $evaluated['lampiran_url'] ?? null;
        if (! is_string($newPath) || $newPath === '') {
            return null;
        }

        return $newPath !== ($row['lampiran_url'] ?? null) ? $newPath : null;
    }

    /**
     * @param  list<string>  $unfilledRequired
     *
     * @throws ValidationException
     */
    private function assertFinalCompleteness(bool $isFinal, array $unfilledRequired, int $filledCount): void
    {
        if (! $isFinal) {
            return;
        }

        if ($unfilledRequired !== []) {
            throw ValidationException::withMessages([
                'nilai' => ['Semua parameter wajib harus diisi sebelum finalisasi: '.implode(', ', $unfilledRequired).'.'],
            ]);
        }

        if ($filledCount === 0) {
            throw ValidationException::withMessages([
                'nilai' => ['Minimal satu parameter pemeriksaan harus diisi sebelum laporan difinalisasi.'],
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $evaluatedRows
     * @return array<string, mixed>
     */
    private function buildParameterPayload(
        array $evaluatedRows,
        string $summaryCode,
        mixed $rawRingkasan,
        ?float $kadarAirActual,
        ?float $kadarAirMaks
    ): array {
        $ringkasan = is_scalar($rawRingkasan) ? trim((string) $rawRingkasan) : '';
        $ringkasanValue = $ringkasan !== '' ? $ringkasan : null;

        $payload = [
            'items' => $evaluatedRows,
            'ringkasan' => $ringkasanValue,
            'catatan' => $ringkasanValue,
            'penilaian_otomatis' => $summaryCode,
        ];

        if ($kadarAirActual !== null) {
            $payload['kadar_air_persen'] = $kadarAirActual;
            $payload['kadar_air_maks_persen'] = $kadarAirMaks;
        }

        return $payload;
    }
}
