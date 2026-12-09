<?php

namespace App\Http\Controllers;

use App\Enums\DisputeStatus;
use App\Http\Requests\ResolveDisputeRequest;
use App\Http\Requests\RespondDisputeRequest;
use App\Http\Requests\StoreDisputeRequest;
use App\Models\Dispute;
use App\Models\PurchaseOrder;
use App\Services\Dispute\DisputeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** PBI-13 (SYM-17): Sengketa & Klaim Ketidaksesuaian. */
class DisputeController extends Controller
{
    public function __construct(private readonly DisputeService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Dispute::class);

        return $this->workspace($request, null);
    }

    public function show(Request $request, Dispute $dispute): View
    {
        Gate::authorize('view', $dispute);

        return $this->workspace($request, $dispute);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Dispute::class);

        $orders = $this->service->eligibleOrders($request->user());
        $requested = (int) ($request->old('purchase_orders_id_purchase_order') ?? $request->query('po'));
        $selected = $orders->firstWhere('id_purchase_order', $requested) ?? $orders->first();

        return view('disputes.create', [
            'orders' => $orders,
            'selectedOrderId' => $selected?->id_purchase_order,
        ]);
    }

    public function store(StoreDisputeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Dispute::class);

        $order = PurchaseOrder::query()->findOrFail((int) $request->validated('purchase_orders_id_purchase_order'));
        Gate::authorize('createForOrder', [Dispute::class, $order]);

        $dispute = $this->service->open(
            $request->user(),
            $request->validated(),
            $request->file('bukti'),
            $request->ip()
        );

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', "Tiket sengketa {$dispute->formattedNumber()} berhasil dibuka.");
    }

    public function respond(RespondDisputeRequest $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('respond', $dispute);

        $this->service->respond(
            $dispute,
            $request->user(),
            (string) $request->validated('tanggapan'),
            $request->file('bukti'),
            $request->ip()
        );

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', "Tanggapan untuk {$dispute->formattedNumber()} telah dikirim.");
    }

    public function withdraw(Request $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('withdraw', $dispute);

        $dispute = $this->service->withdraw($dispute, $request->user(), $request->ip());

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', "Tiket sengketa {$dispute->formattedNumber()} telah ditarik.");
    }

    public function resolve(ResolveDisputeRequest $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('resolve', $dispute);

        $dispute = $this->service->resolve($dispute, $request->user(), $request->validated(), $request->ip());

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', "Putusan akhir untuk {$dispute->formattedNumber()} berhasil ditetapkan.");
    }

    public function downloadEvidence(Dispute $dispute): StreamedResponse
    {
        Gate::authorize('view', $dispute);

        $disk = Storage::disk(DisputeService::DISK);
        abort_unless($dispute->bukti_url && $disk->exists($dispute->bukti_url), 404, 'Berkas bukti tidak ditemukan.');

        return $disk->download($dispute->bukti_url, $dispute->evidenceFileName());
    }

    public function downloadResponseEvidence(Dispute $dispute, int $auditLogId): StreamedResponse
    {
        Gate::authorize('view', $dispute);

        $attachment = $this->service->responseAttachment($dispute, $auditLogId);
        $disk = Storage::disk(DisputeService::DISK);
        abort_unless($attachment !== null && $disk->exists($attachment['path']), 404, 'Lampiran tanggapan tidak ditemukan.');

        return $disk->download($attachment['path'], $attachment['name']);
    }

    private function workspace(Request $request, ?Dispute $explicit): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $status = DisputeStatus::tryFrom((string) $request->query('status'));

        $base = Dispute::query()->visibleTo($user);

        /** @var array<string, int> $counts */
        $counts = (clone $base)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $disputes = (clone $base)
            ->with([
                'company',
                'purchaseOrder.buyer',
                'purchaseOrder.seller',
                'purchaseOrder.rfqContract.listing',
            ])
            ->when($status, fn (Builder $q) => $q->where('status', $status->value))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $id = (int) preg_replace('/\D/', '', $search);
                $q->where(function (Builder $w) use ($search, $id): void {
                    $w->where('deskripsi', 'like', "%{$search}%")
                        ->orWhere('putusan', 'like', "%{$search}%")
                        ->orWhereHas('company', fn (Builder $c) => $c->where('nama', 'like', "%{$search}%"));
                    if ($id > 0) {
                        $w->orWhere('id_dispute', $id)
                            ->orWhere('purchase_orders_id_purchase_order', $id);
                    }
                });
            })
            ->orderByDesc('id_dispute')
            ->paginate(12)
            ->withQueryString();

        $selected = $explicit;
        if ($selected === null) {
            $requestedId = (int) $request->query('tiket');
            $selected = $requestedId > 0
                ? (clone $base)->where('id_dispute', $requestedId)->first()
                : $disputes->getCollection()->first();
        }

        if ($selected !== null) {
            $selected->load([
                'company',
                'purchaseOrder.buyer',
                'purchaseOrder.seller',
                'purchaseOrder.rfqContract.listing',
            ]);
        }

        $responses = $selected !== null ? $this->service->responsesFor($selected) : [];
        $resolution = $selected !== null ? $this->service->resolutionDetail($selected) : null;
        $receipt = $selected !== null ? $this->service->latestReceipt($selected->purchaseOrder) : null;

        return view('disputes.index', [
            'disputes' => $disputes,
            'counts' => $counts,
            'search' => $search,
            'statusFilter' => $status,
            'selected' => $selected,
            'responses' => $responses,
            'resolution' => $resolution,
            'receipt' => $receipt,
            'canCreate' => $user->can('create', Dispute::class),
        ]);
    }
}
