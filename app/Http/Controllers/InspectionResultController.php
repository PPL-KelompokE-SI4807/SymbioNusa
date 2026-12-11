<?php

namespace App\Http\Controllers;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Http\Requests\StoreInspectionResultRequest;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\ListingAttachment;
use App\Services\Inspector\InspectionEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionResultController extends Controller
{
    public function __construct(
        protected InspectionEvaluator $evaluator
    ) {}

    /**
     * Menampilkan daftar penugasan inspeksi dan status laporan hasil verifikasi mutu.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', InspectionResult::class);

        $status = strtoupper((string) $request->query('status', ''));
        $allowedFilters = [
            'BELUM_DIISI',
            InspectionResultStatus::DRAF->value,
            InspectionResultStatus::FINAL->value,
        ];
        $statusFilter = in_array($status, $allowedFilters, true) ? $status : null;

        $outcome = strtoupper((string) $request->query('hasil', ''));
        $allowedOutcomes = [
            InspectionOutcome::LULUS->value,
            InspectionOutcome::GAGAL->value,
        ];
        $outcomeFilter = in_array($outcome, $allowedOutcomes, true) ? $outcome : null;

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) && trim($rawSearch) !== '' ? trim($rawSearch) : null;

        $inspections = $this->evaluator->getInspectionsForReportList(
            user: $request->user(),
            reportStatus: $statusFilter,
            perPage: 10,
            search: $search,
            outcome: $outcomeFilter
        );

        $summaryCounts = $this->evaluator->getReportSummaryCounts($request->user());

        return view('inspector.reports.index', [
            'inspections' => $inspections,
            'summaryCounts' => $summaryCounts,
            'currentStatus' => $statusFilter,
            'currentOutcome' => $outcomeFilter,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan halaman pengisian atau detail laporan hasil verifikasi mutu (Layar 36).
     */
    public function show(Request $request, Inspection $inspection): View
    {
        $inspection->load([
            'purchaseOrder.seller',
            'purchaseOrder.buyer',
            'purchaseOrder.rfqContract.listing.category',
            'inspector',
            'result',
        ]);

        Gate::authorize('viewForInspection', [InspectionResult::class, $inspection]);

        $parameterRows = $this->evaluator->buildParameterRows($inspection);
        $assessment = $this->evaluator->summarizeAssessment($parameterRows);
        $listingEvidence = $this->evaluator->getListingEvidence($inspection);
        $canEdit = $request->user()?->can('save', [InspectionResult::class, $inspection]) ?? false;

        return view('inspector.reports.show', [
            'inspection' => $inspection,
            'result' => $inspection->result,
            'parameterRows' => $parameterRows,
            'assessment' => $assessment,
            'listingEvidence' => $listingEvidence,
            'evidenceSources' => InspectionEvidenceSource::cases(),
            'canEdit' => $canEdit,
        ]);
    }

    /**
     * Menyimpan draf atau memfinalisasi laporan hasil verifikasi mutu.
     */
    public function save(StoreInspectionResultRequest $request, Inspection $inspection): RedirectResponse
    {
        $validated = $request->validated();

        $result = $this->evaluator->save(
            inspection: $inspection,
            data: $validated,
            files: $request->allFiles(),
            inspector: $request->user()
        );

        $message = ($validated['aksi'] ?? 'draf') === 'final'
            ? "Laporan verifikasi mutu {$result->formattedNumber()} berhasil difinalisasi ({$result->hasil?->label()})."
            : 'Draf laporan verifikasi mutu berhasil disimpan.';

        return redirect()
            ->route('inspector.reports.show', $inspection)
            ->with('success', $message);
    }

    /**
     * Mengunduh lampiran laporan verifikasi mutu dari disk privat.
     */
    public function download(Request $request, Inspection $inspection): StreamedResponse
    {
        $inspection->loadMissing(['purchaseOrder', 'result']);
        $result = $inspection->result;

        abort_if($result === null, 404, 'Laporan verifikasi mutu belum tersedia.');
        Gate::authorize('view', $result);

        $paramKey = $request->query('param');
        $path = null;

        if (is_string($paramKey) && $paramKey !== '') {
            $items = is_array($result->parameter_uji['items'] ?? null) ? $result->parameter_uji['items'] : [];
            foreach ($items as $item) {
                if (is_array($item) && ($item['key'] ?? null) === $paramKey) {
                    $path = is_string($item['lampiran_url'] ?? null) ? $item['lampiran_url'] : null;
                    break;
                }
            }
        } else {
            Gate::authorize('downloadAttachment', $result);
            $path = $result->lampiran_url;
        }

        abort_if(! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path), 404, 'Berkas lampiran tidak ditemukan.');

        return Storage::disk('local')->download($path, basename($path));
    }

    /**
     * Mengunduh bukti digital listing milik Seller yang terkait dengan penugasan inspeksi.
     */
    public function downloadListingEvidence(Inspection $inspection, ListingAttachment $attachment): StreamedResponse
    {
        $inspection->loadMissing(['purchaseOrder.rfqContract.listing', 'result']);
        Gate::authorize('viewForInspection', [InspectionResult::class, $inspection]);

        $listingId = $inspection->purchaseOrder?->rfqContract?->listing?->id_listings;
        abort_if(
            $listingId === null
            || (int) $attachment->listings_id_listings !== (int) $listingId
            || $attachment->status !== 'AKTIF',
            404,
            'Bukti digital listing tidak ditemukan untuk penugasan ini.'
        );

        $path = $attachment->file_url;
        abort_if(! is_string($path) || $path === '', 404, 'Berkas bukti listing tidak tersedia.');

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, basename($path));
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path, basename($path));
        }

        abort(404, 'Berkas bukti listing tidak ditemukan.');
    }
}
