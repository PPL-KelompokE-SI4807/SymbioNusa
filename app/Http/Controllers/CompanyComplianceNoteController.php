<?php

namespace App\Http\Controllers;

use App\Enums\ComplianceNoteStatus;
use App\Models\ComplianceNote;
use App\Models\User;
use App\Services\Compliance\ComplianceNoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tampilan read-only catatan pengawasan DLH khusus perusahaan milik Seller atau Buyer (PBI-20 / SYM-24).
 */
class CompanyComplianceNoteController extends Controller
{
    public function __construct(
        protected ComplianceNoteService $service,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ComplianceNote::class);

        /** @var User $user */
        $user = $request->user();

        if (! in_array($user->role, ['SELLER', 'BUYER'], true) || $user->id_company === null) {
            abort(403, 'Halaman ini hanya tersedia untuk perusahaan Seller dan Buyer.');
        }

        $status = is_string($request->query('status')) && trim($request->query('status')) !== ''
            ? trim($request->query('status'))
            : null;

        $notes = $this->service->paginateForCompany((int) $user->id_company, $status, 10);
        $summary = $this->service->summary((int) $user->id_company);

        return view('compliance-notes.index', [
            'notes' => $notes,
            'summary' => $summary,
            'statuses' => ComplianceNoteStatus::cases(),
            'currentStatus' => $status,
            'company' => $user->company,
        ]);
    }

    public function show(ComplianceNote $complianceNote): View
    {
        Gate::authorize('view', $complianceNote);

        $complianceNote->load(['company', 'creator']);

        return view('compliance-notes.show', [
            'note' => $complianceNote,
        ]);
    }
}
