<?php

namespace App\Services\Inspector;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Enums\OrderStatus;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\ListingAttachment;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\OrderStateMachine;
use App\Support\Format;
use App\Support\StatusMap;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * InspectionEvaluator (PBI-19 / SYM-23)
 *
 * Menyusun parameter pemeriksaan dari templat kategori & toleransi PO,
 * menghitung penilaian otomatis, menyimpan draf/lampiran ke disk privat,
 * serta memfinalisasi laporan dan mentransisikan status PO via OrderStateMachine.
 */
class InspectionEvaluator
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    /**
     * Daftar penugasan inspeksi beserta status laporan mutunya untuk Inspector atau Admin.
     *
     * @return LengthAwarePaginator<int, Inspection>
     */
    public function getInspectionsForReportList(
        User $user,
        ?string $reportStatus = null,
        int $perPage = 10,
        ?string $search = null,
        ?string $outcome = null
    ): LengthAwarePaginator {
        $query = Inspection::query()
            ->with([
                'purchaseOrder.seller',
                'purchaseOrder.buyer',
                'purchaseOrder.rfqContract.listing.category',
                'inspector',
                'result',
            ]);

        if ($user->role === 'INSPECTOR') {
            $query->where('users_id_user', $user->id_user);
        }

        if ($reportStatus === 'BELUM_DIISI') {
            $query->whereDoesntHave('result');
        } elseif ($reportStatus === InspectionResultStatus::DRAF->value) {
            $query->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::DRAF->value));
        } elseif ($reportStatus === InspectionResultStatus::FINAL->value) {
            $query->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::FINAL->value));
        }

        if (in_array($outcome, [InspectionOutcome::LULUS->value, InspectionOutcome::GAGAL->value], true)) {
            $query->whereHas('result', fn ($q) => $q->where('hasil', $outcome));
        }

        $trimmedSearch = is_string($search) ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $cleanedNumber = preg_replace('/^po[\s#\-_]*/i', '', $trimmedSearch);
            $poId = is_string($cleanedNumber) && $cleanedNumber !== '' && ctype_digit($cleanedNumber)
                ? (int) $cleanedNumber
                : null;

            $query->where(function ($q) use ($trimmedSearch, $poId): void {
                if ($poId !== null) {
                    $q->where('purchase_orders_id_purchase_order', $poId);
                } else {
                    $q->where('purchase_orders_id_purchase_order', 'like', "%{$trimmedSearch}%");
                }

                $q->orWhereHas('purchaseOrder.seller', fn ($sq) => $sq->where('nama', 'like', "%{$trimmedSearch}%"))
                    ->orWhereHas('purchaseOrder.buyer', fn ($bq) => $bq->where('nama', 'like', "%{$trimmedSearch}%"))
                    ->orWhereHas('purchaseOrder.rfqContract.listing.category', fn ($cq) => $cq->where('nama', 'like', "%{$trimmedSearch}%"));
            });
        }

        return $query->orderByDesc('id_inspection')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ringkasan jumlah laporan mutu per status/hasil untuk Inspector terkait atau seluruh platform (Admin).
     *
     * @return array{belum_diisi: int, draf: int, lulus: int, gagal: int}
     */
    public function getReportSummaryCounts(User $user): array
    {
        $base = Inspection::query();
        if ($user->role === 'INSPECTOR') {
            $base->where('users_id_user', $user->id_user);
        }

        return [
            'belum_diisi' => (clone $base)->whereDoesntHave('result')->count(),
            'draf' => (clone $base)->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::DRAF->value))->count(),
            'lulus' => (clone $base)->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::FINAL->value)->where('hasil', InspectionOutcome::LULUS->value))->count(),
            'gagal' => (clone $base)->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::FINAL->value)->where('hasil', InspectionOutcome::GAGAL->value))->count(),
        ];
    }

    /**
     * Mengumpulkan bukti digital listing untuk referensi penilaian pada mode Desk.
     *
     * @return Collection<int, ListingAttachment>
     */
    public function getListingEvidence(Inspection $inspection): Collection
    {
        $listing = $inspection->purchaseOrder->rfqContract?->listing;

        if (! $listing) {
            return new Collection;
        }

        return ListingAttachment::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->where('status', 'AKTIF')
            ->get();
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
        $category = $listing?->category;
        $result = $inspection->result;
        $savedPayload = is_array($result?->parameter_uji) ? $result->parameter_uji : [];

        $savedItemsByKey = [];
        if (isset($savedPayload['items']) && is_array($savedPayload['items'])) {
            foreach ($savedPayload['items'] as $item) {
                if (is_array($item) && isset($item['key']) && is_string($item['key'])) {
                    $savedItemsByKey[$item['key']] = $item;
                }
            }
        }

        $definitions = $this->extractParameterDefinitions($category?->spec_schema, $po);
        $defaultEvidence = ($result !== null && $result->sumber_bukti !== null)
            ? $result->sumber_bukti->value
            : ($inspection->mode_verifikasi === Inspection::MODE_LAPANGAN
                ? InspectionEvidenceSource::LAPANGAN->value
                : InspectionEvidenceSource::FOTO->value);

        $promisedSpecs = is_array($listing?->spesifikasi) ? $listing->spesifikasi : [];

        $rows = [];
        foreach ($definitions as $def) {
            $key = $def['key'];
            $saved = $savedItemsByKey[$key] ?? [];

            $nilai = isset($saved['nilai']) && $saved['nilai'] !== '' ? (string) $saved['nilai'] : null;
            // Kompatibilitas dengan format JSON DemoScenarioSeeder jika belum memiliki array 'items'
            if ($nilai === null && $key === 'kadar_air' && isset($savedPayload['kadar_air_persen'])) {
                $nilai = (string) $savedPayload['kadar_air_persen'];
            }

            $promised = $this->resolvePromisedValue($promisedSpecs, $def['nama'], $key);
            $ambangLabel = $this->formatThresholdLabel($def, $promised);
            $evalStatus = $this->evaluateSingleParameter($def, $nilai);
            [$statusLabel, $statusBadge] = $this->parameterStatusMeta($evalStatus);

            $rows[] = [
                'key' => $key,
                'nama' => $def['nama'],
                'tipe' => $def['tipe'],
                'satuan' => $def['satuan'],
                'wajib' => $def['wajib'],
                'pilihan' => $def['pilihan'],
                'min' => $def['min'],
                'maks' => $def['maks'],
                'ambang_label' => $ambangLabel,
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

        return $rows;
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
        $total = count($rows);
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

        if ($filled === 0) {
            $code = 'BELUM_DIISI';
            $label = StatusMap::label('inspection_results.hasil', '');
            $badge = StatusMap::badge('inspection_results.hasil', '');
            $outcome = null;
        } elseif ($failed > 0 && $passed > 0) {
            $code = 'SEBAGIAN_LOLOS';
            $label = StatusMap::label('inspection_results.hasil', 'SEBAGIAN_LOLOS');
            $badge = StatusMap::badge('inspection_results.hasil', 'SEBAGIAN_LOLOS');
            $outcome = InspectionOutcome::GAGAL;
        } elseif ($failed > 0) {
            $code = 'GAGAL';
            $label = StatusMap::label('inspection_results.hasil', InspectionOutcome::GAGAL->value);
            $badge = StatusMap::badge('inspection_results.hasil', InspectionOutcome::GAGAL->value);
            $outcome = InspectionOutcome::GAGAL;
        } elseif ($requiredUnfilled > 0) {
            $code = 'SEBAGIAN_LOLOS';
            $label = StatusMap::label('inspection_results.hasil', 'SEBAGIAN_LOLOS');
            $badge = StatusMap::badge('inspection_results.hasil', 'SEBAGIAN_LOLOS');
            $outcome = null;
        } else {
            $code = 'LULUS';
            $label = StatusMap::label('inspection_results.hasil', InspectionOutcome::LULUS->value);
            $badge = StatusMap::badge('inspection_results.hasil', InspectionOutcome::LULUS->value);
            $outcome = InspectionOutcome::LULUS;
        }

        return [
            'code' => $code,
            'label' => $label,
            'badge' => $badge,
            'outcome' => $outcome,
            'total' => $total,
            'filled' => $filled,
            'passed' => $passed,
            'failed' => $failed,
            'required_unfilled' => $requiredUnfilled,
        ];
    }

    /**
     * Menyimpan laporan sebagai draf atau memfinalisasi hasil verifikasi mutu.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $files
     *
     * @throws ValidationException
     */
    public function save(Inspection $inspection, array $data, array $files, User $inspector): InspectionResult
    {
        $isFinal = ($data['aksi'] ?? 'draf') === 'final';
        /** @var list<string> $newlyStoredPaths */
        $newlyStoredPaths = [];
        /** @var list<string> $replacedPaths */
        $replacedPaths = [];

        try {
            $savedResult = DB::transaction(function () use (
                $inspection,
                $data,
                $files,
                $inspector,
                $isFinal,
                &$newlyStoredPaths,
                &$replacedPaths
            ): InspectionResult {
                /** @var Inspection $lockedInspection */
                $lockedInspection = Inspection::query()
                    ->lockForUpdate()
                    ->findOrFail($inspection->id_inspection);

                $lockedInspection->loadMissing([
                    'purchaseOrder.rfqContract.listing.category',
                    'result',
                ]);

                /** @var PurchaseOrder $lockedOrder */
                $lockedOrder = PurchaseOrder::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedInspection->purchase_orders_id_purchase_order);

                $existing = $lockedInspection->result;
                if ($existing !== null && $existing->isFinal()) {
                    throw ValidationException::withMessages([
                        'aksi' => ['Laporan hasil verifikasi mutu sudah difinalisasi dan tidak dapat diubah lagi.'],
                    ]);
                }

                if ($lockedInspection->status === Inspection::STATUS_DIBATALKAN) {
                    throw ValidationException::withMessages([
                        'aksi' => ['Penugasan inspeksi ini telah dibatalkan.'],
                    ]);
                }

                if (! in_array($lockedOrder->status, [OrderStatus::DIKONFIRMASI, OrderStatus::INSPEKSI], true)) {
                    throw ValidationException::withMessages([
                        'aksi' => ['Status Purchase Order saat ini tidak memungkinkan penyusunan atau finalisasi laporan mutu.'],
                    ]);
                }

                $baseRows = $this->buildParameterRows($lockedInspection);
                $submittedValues = is_array($data['nilai'] ?? null) ? $data['nilai'] : [];
                $submittedSources = is_array($data['sumber_bukti_param'] ?? null) ? $data['sumber_bukti_param'] : [];
                $paramFiles = is_array($files['lampiran_param'] ?? null) ? $files['lampiran_param'] : [];

                $mainEvidence = isset($data['sumber_bukti']) && is_string($data['sumber_bukti']) && $data['sumber_bukti'] !== ''
                    ? InspectionEvidenceSource::from($data['sumber_bukti'])
                    : (($existing !== null && $existing->sumber_bukti !== null)
                        ? $existing->sumber_bukti
                        : ($lockedInspection->mode_verifikasi === Inspection::MODE_LAPANGAN
                            ? InspectionEvidenceSource::LAPANGAN
                            : InspectionEvidenceSource::FOTO));

                $evaluatedRows = [];
                $unfilledRequired = [];
                $kadarAirActual = null;
                $kadarAirMaks = null;
                $firstParamAttachment = null;

                foreach ($baseRows as $row) {
                    $key = $row['key'];
                    $rawValue = array_key_exists($key, $submittedValues)
                        ? trim((string) $submittedValues[$key])
                        : ($row['nilai'] ?? '');

                    if ($row['tipe'] === 'number' && $rawValue !== '' && ! is_numeric($rawValue)) {
                        throw ValidationException::withMessages([
                            "nilai.{$key}" => ["Nilai parameter {$row['nama']} harus berupa angka yang valid."],
                        ]);
                    }

                    $rowEvidence = isset($submittedSources[$key]) && is_string($submittedSources[$key]) && $submittedSources[$key] !== ''
                        ? $submittedSources[$key]
                        : $mainEvidence->value;

                    $rowAttachment = $row['lampiran_url'];
                    if (isset($paramFiles[$key]) && $paramFiles[$key] instanceof UploadedFile) {
                        $uploadedParamPath = $this->storeAttachmentFile(
                            inspection: $lockedInspection,
                            file: $paramFiles[$key],
                            errorField: "lampiran_param.{$key}",
                            label: "lampiran parameter {$row['nama']}"
                        );
                        $newlyStoredPaths[] = $uploadedParamPath;
                        if (is_string($rowAttachment) && $rowAttachment !== '') {
                            $replacedPaths[] = $rowAttachment;
                        }
                        $rowAttachment = $uploadedParamPath;
                        if ($firstParamAttachment === null) {
                            $firstParamAttachment = $rowAttachment;
                        }
                    }

                    $evalStatus = $this->evaluateSingleParameter($row, $rawValue !== '' ? $rawValue : null);
                    [$statusLabel, $statusBadge] = $this->parameterStatusMeta($evalStatus);

                    if ($isFinal && $row['wajib'] && $evalStatus === 'BELUM_DIISI') {
                        $unfilledRequired[] = $row['nama'];
                    }

                    if ($key === 'kadar_air' && $rawValue !== '' && is_numeric($rawValue)) {
                        $kadarAirActual = round((float) $rawValue, 2);
                        $kadarAirMaks = $row['maks'];
                    }

                    $evaluatedRows[] = [
                        'key' => $key,
                        'nama' => $row['nama'],
                        'tipe' => $row['tipe'],
                        'satuan' => $row['satuan'],
                        'wajib' => $row['wajib'],
                        'pilihan' => $row['pilihan'],
                        'min' => $row['min'],
                        'maks' => $row['maks'],
                        'ambang_label' => $row['ambang_label'],
                        'nilai_dijanjikan' => $row['nilai_dijanjikan'],
                        'nilai' => $rawValue !== '' ? $rawValue : null,
                        'sumber_bukti' => $rowEvidence,
                        'lampiran_url' => $rowAttachment,
                        'status' => $evalStatus,
                        'status_label' => $statusLabel,
                        'status_badge' => $statusBadge,
                    ];
                }

                if ($isFinal && $unfilledRequired !== []) {
                    throw ValidationException::withMessages([
                        'nilai' => ['Semua parameter wajib harus diisi sebelum finalisasi: '.implode(', ', $unfilledRequired).'.'],
                    ]);
                }

                $summary = $this->summarizeAssessment($evaluatedRows);

                if ($isFinal && $summary['filled'] === 0) {
                    throw ValidationException::withMessages([
                        'nilai' => ['Minimal satu parameter pemeriksaan harus diisi sebelum laporan difinalisasi.'],
                    ]);
                }

                $mainAttachmentPath = $existing?->lampiran_url;
                if (isset($files['lampiran']) && $files['lampiran'] instanceof UploadedFile) {
                    $uploadedMainPath = $this->storeAttachmentFile(
                        inspection: $lockedInspection,
                        file: $files['lampiran'],
                        errorField: 'lampiran',
                        label: 'lampiran utama laporan'
                    );
                    $newlyStoredPaths[] = $uploadedMainPath;
                    if (is_string($mainAttachmentPath) && $mainAttachmentPath !== '') {
                        $replacedPaths[] = $mainAttachmentPath;
                    }
                    $mainAttachmentPath = $uploadedMainPath;
                } elseif ($mainAttachmentPath === null && is_string($firstParamAttachment)) {
                    $mainAttachmentPath = $firstParamAttachment;
                }

                $ringkasan = isset($data['ringkasan']) ? trim((string) $data['ringkasan']) : '';
                $ringkasanValue = $ringkasan !== '' ? $ringkasan : null;

                $parameterPayload = [
                    'items' => $evaluatedRows,
                    'ringkasan' => $ringkasanValue,
                    'catatan' => $ringkasanValue,
                    'penilaian_otomatis' => $summary['code'],
                ];

                if ($kadarAirActual !== null) {
                    $parameterPayload['kadar_air_persen'] = $kadarAirActual;
                    $parameterPayload['kadar_air_maks_persen'] = $kadarAirMaks;
                }

                $finalOutcome = null;
                if ($isFinal) {
                    $finalOutcome = $summary['failed'] > 0
                        ? InspectionOutcome::GAGAL
                        : InspectionOutcome::LULUS;
                }

                $result = InspectionResult::updateOrCreate(
                    ['inspections_id_inspection' => $lockedInspection->id_inspection],
                    [
                        'parameter_uji' => $parameterPayload,
                        'sumber_bukti' => $mainEvidence,
                        'hasil' => $finalOutcome,
                        'lampiran_url' => $mainAttachmentPath,
                        'status' => $isFinal ? InspectionResultStatus::FINAL : InspectionResultStatus::DRAF,
                    ]
                );

                if ($isFinal) {
                    $lockedInspection->update(['status' => Inspection::STATUS_SELESAI]);

                    if ($lockedOrder->status === OrderStatus::DIKONFIRMASI) {
                        OrderStateMachine::transition(
                            po: $lockedOrder,
                            target: OrderStatus::INSPEKSI,
                            actor: $inspector,
                            reason: 'Inspeksi mutu dimulai saat penyusunan laporan verifikasi'
                        );
                    }

                    $targetOrderStatus = $finalOutcome === InspectionOutcome::LULUS
                        ? OrderStatus::LOLOS_INSPEKSI
                        : OrderStatus::GAGAL_INSPEKSI;

                    OrderStateMachine::transition(
                        po: $lockedOrder,
                        target: $targetOrderStatus,
                        actor: $inspector,
                        reason: "Laporan hasil verifikasi mutu {$result->formattedNumber()} difinalisasi: {$finalOutcome->label()}"
                    );

                    $this->sendFinalizationNotifications($lockedOrder, $lockedInspection, $result, $finalOutcome);
                } elseif ($lockedInspection->status === Inspection::STATUS_DITUGASKAN) {
                    $lockedInspection->update(['status' => Inspection::STATUS_DIPROSES]);
                }

                return $result->fresh(['inspection.purchaseOrder']) ?? $result;
            });
        } catch (Throwable $e) {
            $this->deleteLocalFiles($newlyStoredPaths);

            throw $e;
        }

        $activePaths = $this->collectResultAttachmentPaths($savedResult);
        $obsoletePaths = array_values(array_diff(array_unique($replacedPaths), $activePaths));
        $this->deleteLocalFiles($obsoletePaths);

        return $savedResult;
    }

    /**
     * @return list<string>
     */
    private function collectResultAttachmentPaths(InspectionResult $result): array
    {
        $paths = [];
        if (is_string($result->lampiran_url) && $result->lampiran_url !== '') {
            $paths[] = $result->lampiran_url;
        }

        $items = is_array($result->parameter_uji['items'] ?? null) ? $result->parameter_uji['items'] : [];
        foreach ($items as $item) {
            if (is_array($item) && is_string($item['lampiran_url'] ?? null) && $item['lampiran_url'] !== '') {
                $paths[] = $item['lampiran_url'];
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Menyimpan satu berkas lampiran ke disk privat; batalkan transaksi dengan pesan yang jelas bila gagal.
     *
     * @throws ValidationException
     */
    private function storeAttachmentFile(
        Inspection $inspection,
        UploadedFile $file,
        string $errorField,
        string $label
    ): string {
        try {
            $storedPath = Storage::disk('local')->putFile(
                "inspections/{$inspection->id_inspection}",
                $file
            );
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                $errorField => ["Gagal menyimpan {$label}. Silakan coba unggah kembali."],
            ]);
        }

        if (! is_string($storedPath) || $storedPath === '') {
            throw ValidationException::withMessages([
                $errorField => ["Gagal menyimpan {$label}. Silakan coba unggah kembali."],
            ]);
        }

        return $storedPath;
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteLocalFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if ($path === '') {
                continue;
            }

            try {
                if (Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $specSchema
     * @return list<array{
     *     key: string,
     *     nama: string,
     *     tipe: string,
     *     satuan: string,
     *     wajib: bool,
     *     pilihan: list<string>,
     *     min: float|null,
     *     maks: float|null
     * }>
     */
    private function extractParameterDefinitions(?array $specSchema, ?PurchaseOrder $po): array
    {
        $maxMoisture = $po?->kadar_air_maks_persen !== null
            ? round((float) $po->kadar_air_maks_persen + (float) ($po->toleransi_kadar_air_poin ?? 0), 2)
            : null;

        $definitions = [];
        $hasMoistureParam = false;

        if (is_array($specSchema)) {
            foreach ($specSchema as $item) {
                if (empty($item['nama'])) {
                    continue;
                }

                $nama = trim((string) $item['nama']);
                $key = Str::slug($nama, '_');
                if ($key === '') {
                    continue;
                }

                $tipe = isset($item['tipe']) && is_string($item['tipe']) ? $item['tipe'] : 'text';
                $satuan = isset($item['satuan']) && is_string($item['satuan']) ? $item['satuan'] : '';
                $wajib = (bool) ($item['wajib'] ?? false);
                $pilihan = isset($item['pilihan']) && is_array($item['pilihan'])
                    ? array_values(array_map('strval', $item['pilihan']))
                    : [];

                $min = isset($item['min']) && is_numeric($item['min']) ? (float) $item['min'] : null;
                $maks = isset($item['maks']) && is_numeric($item['maks']) ? (float) $item['maks'] : null;

                if (str_contains(mb_strtolower($nama), 'kadar air')) {
                    $hasMoistureParam = true;
                    $key = 'kadar_air';
                    $min = $min ?? 0.0;
                    $maks = $maks ?? $maxMoisture;
                }

                $definitions[] = [
                    'key' => $key,
                    'nama' => $nama,
                    'tipe' => $tipe,
                    'satuan' => $satuan,
                    'wajib' => $wajib,
                    'pilihan' => $pilihan,
                    'min' => $min,
                    'maks' => $maks,
                ];
            }
        }

        if (! $hasMoistureParam && $maxMoisture !== null) {
            $definitions[] = [
                'key' => 'kadar_air',
                'nama' => 'Kadar Air',
                'tipe' => 'number',
                'satuan' => '%',
                'wajib' => true,
                'pilihan' => [],
                'min' => 0.0,
                'maks' => $maxMoisture,
            ];
        }

        if ($definitions === []) {
            $definitions[] = [
                'key' => 'kesesuaian_spesifikasi',
                'nama' => 'Kesesuaian Spesifikasi Material',
                'tipe' => 'text',
                'satuan' => '',
                'wajib' => true,
                'pilihan' => [],
                'min' => null,
                'maks' => null,
            ];
        }

        return $definitions;
    }

    /**
     * @param  array<string, mixed>  $promisedSpecs
     */
    private function resolvePromisedValue(array $promisedSpecs, string $nama, string $key): ?string
    {
        foreach ($promisedSpecs as $specKey => $specVal) {
            if (! is_scalar($specVal)) {
                continue;
            }
            $normalizedKey = Str::slug((string) $specKey, '_');
            if ($specKey === $nama || $normalizedKey === $key) {
                $str = trim((string) $specVal);

                return $str !== '' ? $str : null;
            }
        }

        return null;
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
     */
    private function formatThresholdLabel(array $def, ?string $promised): string
    {
        $unit = $def['satuan'] !== '' ? ' '.$def['satuan'] : '';

        if ($def['min'] !== null && $def['maks'] !== null) {
            return Format::number($def['min']).'–'.Format::number($def['maks']).$unit;
        }

        if ($def['maks'] !== null) {
            return 'Maks '.Format::number($def['maks']).$unit;
        }

        if ($def['min'] !== null) {
            return 'Min '.Format::number($def['min']).$unit;
        }

        if ($promised !== null) {
            return 'Target: '.$promised.$unit;
        }

        if ($def['pilihan'] !== []) {
            return implode(' / ', $def['pilihan']);
        }

        return $def['wajib'] ? 'Sesuai spesifikasi (wajib)' : 'Sesuai spesifikasi';
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function evaluateSingleParameter(array $def, ?string $rawValue): string
    {
        if ($rawValue === null || trim($rawValue) === '') {
            return 'BELUM_DIISI';
        }

        $value = trim($rawValue);

        if ($def['tipe'] === 'number') {
            if (! is_numeric($value)) {
                return 'GAGAL';
            }

            $numeric = (float) $value;
            if (isset($def['min']) && $numeric < (float) $def['min']) {
                return 'GAGAL';
            }
            if (isset($def['maks']) && $numeric > (float) $def['maks']) {
                return 'GAGAL';
            }

            return 'LULUS';
        }

        if ($def['tipe'] === 'select' && ! empty($def['pilihan']) && is_array($def['pilihan'])) {
            return in_array($value, $def['pilihan'], true) ? 'LULUS' : 'GAGAL';
        }

        return 'LULUS';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parameterStatusMeta(string $status): array
    {
        return match ($status) {
            'LULUS' => [
                StatusMap::label('inspection_results.hasil', 'LULUS'),
                StatusMap::badge('inspection_results.hasil', 'LULUS'),
            ],
            'GAGAL' => [
                StatusMap::label('inspection_results.hasil', 'GAGAL'),
                StatusMap::badge('inspection_results.hasil', 'GAGAL'),
            ],
            default => [
                StatusMap::label('inspection_results.hasil', ''),
                StatusMap::badge('inspection_results.hasil', ''),
            ],
        };
    }

    private function sendFinalizationNotifications(
        PurchaseOrder $order,
        Inspection $inspection,
        InspectionResult $result,
        InspectionOutcome $outcome
    ): void {
        $jenis = $outcome === InspectionOutcome::LULUS
            ? 'INSPEKSI_LOLOS'
            : 'INSPEKSI_GAGAL';

        $payload = [
            'id_purchase_order' => $order->id_purchase_order,
            'id_inspection' => $inspection->id_inspection,
            'id_inspection_result' => $result->id_inspection_result,
            'hasil' => $outcome->value,
            'pesan' => "Laporan verifikasi mutu {$result->formattedNumber()} untuk {$order->formattedNumber()} dinyatakan {$outcome->label()}.",
        ];

        $companyIds = array_unique([
            (int) $order->companies_id_seller,
            (int) $order->companies_id_buyer,
        ]);

        User::query()
            ->whereIn('id_company', $companyIds)
            ->where('status', 'AKTIF')
            ->pluck('id_user')
            ->each(fn (int $userId) => $this->notifications->send($userId, $jenis, $payload));

        User::query()
            ->where('role', 'ADMIN')
            ->where('status', 'AKTIF')
            ->pluck('id_user')
            ->each(fn (int $userId) => $this->notifications->send($userId, $jenis, $payload));
    }
}
