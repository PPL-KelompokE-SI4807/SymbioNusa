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
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * InspectionEvaluator (PBI-19 / SYM-23)
 *
 * Orkestrator penyusunan parameter pemeriksaan, penilaian ambang otomatis,
 * penyimpanan draf/lampiran ke disk privat, serta finalisasi laporan dan
 * transisi status PO melalui OrderStateMachine.
 */
class InspectionEvaluator
{
    public function __construct(
        private readonly NotificationService $notifications,
        private ?InspectionReportQueryService $reportQueries = null,
        private ?InspectionParameterEvaluator $parameterEvaluator = null,
        private ?InspectionSubmissionProcessor $submissionProcessor = null,
        private ?InspectionAttachmentStorage $attachmentStorage = null
    ) {
        $this->reportQueries ??= new InspectionReportQueryService;
        $this->parameterEvaluator ??= new InspectionParameterEvaluator;
        $this->attachmentStorage ??= new InspectionAttachmentStorage;
        $this->submissionProcessor ??= new InspectionSubmissionProcessor($this->parameterEvaluator, $this->attachmentStorage);
    }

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
        return $this->reportQueries->getInspectionsForReportList($user, $reportStatus, $perPage, $search, $outcome);
    }

    /**
     * Ringkasan jumlah laporan mutu per status/hasil untuk Inspector terkait atau seluruh platform (Admin).
     *
     * @return array{belum_diisi: int, draf: int, lulus: int, gagal: int}
     */
    public function getReportSummaryCounts(User $user): array
    {
        return $this->reportQueries->getReportSummaryCounts($user);
    }

    /**
     * Mengumpulkan bukti digital listing untuk referensi penilaian pada mode Desk.
     *
     * @return Collection<int, ListingAttachment>
     */
    public function getListingEvidence(Inspection $inspection): Collection
    {
        return $this->reportQueries->getListingEvidence($inspection);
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
        return $this->parameterEvaluator->buildParameterRows($inspection);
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
        return $this->parameterEvaluator->summarizeAssessment($rows);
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
                return $this->executeSaveTransaction(
                    $inspection,
                    $data,
                    $files,
                    $inspector,
                    $isFinal,
                    $newlyStoredPaths,
                    $replacedPaths
                );
            });
        } catch (Throwable $e) {
            $this->attachmentStorage->deletePaths($newlyStoredPaths);

            throw $e;
        }

        $activePaths = $this->attachmentStorage->collectResultPaths($savedResult);
        $obsoletePaths = array_values(array_diff(array_unique($replacedPaths), $activePaths));
        $this->attachmentStorage->deletePaths($obsoletePaths);

        return $savedResult;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $files
     * @param  list<string>  $newlyStoredPaths
     * @param  list<string>  $replacedPaths
     *
     * @throws ValidationException
     */
    private function executeSaveTransaction(
        Inspection $inspection,
        array $data,
        array $files,
        User $inspector,
        bool $isFinal,
        array &$newlyStoredPaths,
        array &$replacedPaths
    ): InspectionResult {
        [$lockedInspection, $lockedOrder] = $this->lockAndValidateContext($inspection);
        $existing = $lockedInspection->result;
        $mainEvidence = $this->resolveMainEvidence($data['sumber_bukti'] ?? null, $lockedInspection, $existing);

        $evaluated = $this->submissionProcessor->evaluateSubmittedRows(
            $lockedInspection,
            $data,
            $files,
            $mainEvidence,
            $isFinal,
            $newlyStoredPaths,
            $replacedPaths
        );

        $mainAttachmentPath = $this->resolveMainAttachmentPath(
            $lockedInspection,
            $existing,
            $files['lampiran'] ?? null,
            $evaluated['first_param_attachment'],
            $newlyStoredPaths,
            $replacedPaths
        );

        $finalOutcome = $isFinal
            ? ($evaluated['summary']['failed'] > 0 ? InspectionOutcome::GAGAL : InspectionOutcome::LULUS)
            : null;

        $result = InspectionResult::updateOrCreate(
            ['inspections_id_inspection' => $lockedInspection->id_inspection],
            [
                'parameter_uji' => $evaluated['payload'],
                'sumber_bukti' => $mainEvidence,
                'hasil' => $finalOutcome,
                'lampiran_url' => $mainAttachmentPath,
                'status' => $isFinal ? InspectionResultStatus::FINAL : InspectionResultStatus::DRAF,
            ]
        );

        if ($finalOutcome !== null) {
            $this->finalizeOrderAndNotify($lockedOrder, $lockedInspection, $result, $finalOutcome, $inspector);
        } elseif ($lockedInspection->status === Inspection::STATUS_DITUGASKAN) {
            $lockedInspection->update(['status' => Inspection::STATUS_DIPROSES]);
        }

        return $result->fresh(['inspection.purchaseOrder']) ?? $result;
    }

    /**
     * @return array{0: Inspection, 1: PurchaseOrder}
     *
     * @throws ValidationException
     */
    private function lockAndValidateContext(Inspection $inspection): array
    {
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

        if ($lockedInspection->result !== null && $lockedInspection->result->isFinal()) {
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

        return [$lockedInspection, $lockedOrder];
    }

    private function resolveMainEvidence(
        mixed $submittedEvidence,
        Inspection $inspection,
        ?InspectionResult $existing
    ): InspectionEvidenceSource {
        if (is_string($submittedEvidence) && $submittedEvidence !== '') {
            return InspectionEvidenceSource::from($submittedEvidence);
        }

        if ($existing !== null && $existing->sumber_bukti !== null) {
            return $existing->sumber_bukti;
        }

        return $inspection->mode_verifikasi === Inspection::MODE_LAPANGAN
            ? InspectionEvidenceSource::LAPANGAN
            : InspectionEvidenceSource::FOTO;
    }

    /**
     * @param  list<string>  $newlyStoredPaths
     * @param  list<string>  $replacedPaths
     *
     * @throws ValidationException
     */
    private function resolveMainAttachmentPath(
        Inspection $inspection,
        ?InspectionResult $existing,
        mixed $uploadedFile,
        ?string $firstParamAttachment,
        array &$newlyStoredPaths,
        array &$replacedPaths
    ): ?string {
        $currentPath = $existing?->lampiran_url;

        if ($uploadedFile instanceof UploadedFile) {
            $storedPath = $this->attachmentStorage->store(
                inspection: $inspection,
                file: $uploadedFile,
                errorField: 'lampiran',
                label: 'lampiran utama laporan'
            );
            $newlyStoredPaths[] = $storedPath;
            if (is_string($currentPath) && $currentPath !== '') {
                $replacedPaths[] = $currentPath;
            }

            return $storedPath;
        }

        return $currentPath ?? $firstParamAttachment;
    }

    private function finalizeOrderAndNotify(
        PurchaseOrder $order,
        Inspection $inspection,
        InspectionResult $result,
        InspectionOutcome $outcome,
        User $inspector
    ): void {
        $inspection->update(['status' => Inspection::STATUS_SELESAI]);

        if ($order->status === OrderStatus::DIKONFIRMASI) {
            OrderStateMachine::transition(
                po: $order,
                target: OrderStatus::INSPEKSI,
                actor: $inspector,
                reason: 'Inspeksi mutu dimulai saat penyusunan laporan verifikasi'
            );
        }

        $targetOrderStatus = $outcome === InspectionOutcome::LULUS
            ? OrderStatus::LOLOS_INSPEKSI
            : OrderStatus::GAGAL_INSPEKSI;

        OrderStateMachine::transition(
            po: $order,
            target: $targetOrderStatus,
            actor: $inspector,
            reason: "Laporan hasil verifikasi mutu {$result->formattedNumber()} difinalisasi: {$outcome->label()}"
        );

        $this->sendFinalizationNotifications($order, $inspection, $result, $outcome);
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
