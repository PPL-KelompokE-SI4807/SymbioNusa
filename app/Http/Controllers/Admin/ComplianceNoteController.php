<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplianceNoteKind;
use App\Enums\ComplianceNoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplianceNoteRequest;
use App\Http\Requests\UpdateComplianceNoteStatusRequest;
use App\Models\Company;
use App\Models\ComplianceNote;
use App\Models\User;
use App\Services\Compliance\ComplianceNoteExport;
use App\Services\Compliance\ComplianceNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ComplianceNoteController extends Controller
{
    public function __construct(
        protected ComplianceNoteService $service,
        protected ComplianceNoteExport $exporter,
    ) {}

    /**
     * Layar 37 — Pengawasan DLH (Admin): daftar temuan/peringatan per perusahaan dan form catat temuan baru.
     */
    public function index(Request $request): View
    {
        Gate::authorize('manage', ComplianceNote::class);

        $search = $this->cleanString($request->query('search'));
        $companyId = $this->cleanInt($request->query('company_id'));
        $status = $this->cleanString($request->query('status'));

        $notes = $this->service->paginateForAdmin($search, $companyId, $status, 10);
        $summary = $this->service->summary();
        $companies = Company::query()->orderBy('nama')->get(['id_company', 'nama', 'tipe']);

        return view('admin.compliance-notes.index', [
            'notes' => $notes,
            'summary' => $summary,
            'companies' => $companies,
            'kinds' => ComplianceNoteKind::cases(),
            'statuses' => ComplianceNoteStatus::cases(),
            'filters' => [
                'search' => $search,
                'company_id' => $companyId,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Simpan catatan temuan atau peringatan baru.
     */
    public function store(StoreComplianceNoteRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $note = $this->service->create($request->validated(), $actor);

        return redirect()
            ->route('admin.compliance-notes.index')
            ->with('success', "Catatan kepatuhan #{$note->id_compliance_note} berhasil dicatat.");
    }

    /**
     * Tampilkan detail catatan kepatuhan dan form pembaruan status tindak lanjut.
     */
    public function show(ComplianceNote $complianceNote): View
    {
        Gate::authorize('manage', ComplianceNote::class);
        Gate::authorize('view', $complianceNote);

        $complianceNote->load(['company', 'creator']);

        return view('admin.compliance-notes.show', [
            'note' => $complianceNote,
            'statuses' => ComplianceNoteStatus::cases(),
        ]);
    }

    /**
     * Perbarui status tindak lanjut catatan kepatuhan.
     */
    public function updateStatus(UpdateComplianceNoteStatusRequest $request, ComplianceNote $complianceNote): RedirectResponse
    {
        $status = ComplianceNoteStatus::from((string) $request->validated('status_tindak_lanjut'));

        $this->service->updateStatus($complianceNote, $status);

        return redirect()
            ->route('admin.compliance-notes.show', $complianceNote)
            ->with('success', "Status tindak lanjut catatan #{$complianceNote->id_compliance_note} diperbarui menjadi {$status->label()}.");
    }

    /**
     * Hapus catatan kepatuhan yang keliru (hanya pembuat catatan).
     */
    public function destroy(ComplianceNote $complianceNote): RedirectResponse
    {
        Gate::authorize('delete', $complianceNote);

        $id = $complianceNote->id_compliance_note;
        $this->service->delete($complianceNote);

        return redirect()
            ->route('admin.compliance-notes.index')
            ->with('success', "Catatan kepatuhan #{$id} berhasil dihapus.");
    }

    /**
     * Ekspor daftar temuan dan peringatan DLH ke berkas Excel (.xlsx) sesuai filter aktif.
     */
    public function export(Request $request): BinaryFileResponse
    {
        Gate::authorize('export', ComplianceNote::class);

        $search = $this->cleanString($request->query('search'));
        $companyId = $this->cleanInt($request->query('company_id'));
        $status = $this->cleanString($request->query('status'));

        $notes = $this->service->getForExport($search, $companyId, $status);
        $path = $this->exporter->generateXlsx($notes);

        return response()->download(
            $path,
            $this->exporter->buildFilename(),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function cleanString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function cleanInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit(trim($value))) {
            $parsed = (int) trim($value);

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }
}
