<?php

namespace App\Http\Controllers;

use App\Enums\ToleranceStatus;
use App\Http\Requests\GoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\ShipmentManifest;
use App\Services\GoodsReceipt\ToleranceEvaluator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** PBI-12 (SYM-16): Penerimaan Barang & Realisasi Tonase. */
class GoodsReceiptController extends Controller
{
    public function __construct(private readonly ToleranceEvaluator $evaluator) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', GoodsReceipt::class);

        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $tolerance = ToleranceStatus::tryFrom((string) $request->query('toleransi'));

        $base = GoodsReceipt::query()->visibleTo($user);

        /** @var array<string, int> $counts */
        $counts = (clone $base)
            ->selectRaw('status_toleransi, count(*) as total')
            ->groupBy('status_toleransi')
            ->pluck('total', 'status_toleransi')
            ->all();

        $receipts = (clone $base)
            ->with([
                'shipmentManifest.purchaseOrder.buyer',
                'shipmentManifest.purchaseOrder.seller',
                'shipmentManifest.purchaseOrder.rfqContract.listing',
            ])
            ->when($tolerance, fn (Builder $q) => $q->where('status_toleransi', $tolerance->value))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $id = (int) preg_replace('/\D/', '', $search);
                $q->where(function (Builder $w) use ($search, $id): void {
                    $w->where('kondisi', 'like', "%{$search}%")
                        ->orWhereHas('shipmentManifest', fn (Builder $s) => $s->where('no_manifes', 'like', "%{$search}%"));
                    if ($id > 0) {
                        $w->orWhere('id_good_receipt', $id)
                            ->orWhereHas('shipmentManifest', fn (Builder $s) => $s->where('purchase_orders_id_purchase_order', $id));
                    }
                });
            })
            ->orderByDesc('id_good_receipt')
            ->paginate(15)
            ->withQueryString();

        $canCreate = $user->can('create', GoodsReceipt::class);

        return view('goods-receipts.index', [
            'receipts' => $receipts,
            'counts' => $counts,
            'search' => $search,
            'tolerance' => $tolerance,
            'canCreate' => $canCreate,
            'pendingShipments' => $canCreate ? $this->evaluator->eligibleShipments($user) : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', GoodsReceipt::class);

        $shipments = $this->evaluator->eligibleShipments($request->user());
        $requested = (int) ($request->old('shipments_manifests_id_shipment_manifest') ?? $request->query('shipment'));
        $selected = $shipments->firstWhere('id_shipment_manifest', $requested) ?? $shipments->first();

        return view('goods-receipts.form', [
            'receipt' => null,
            'shipments' => $shipments,
            'selectedShipmentId' => $selected?->id_shipment_manifest,
        ]);
    }

    public function store(GoodsReceiptRequest $request): RedirectResponse
    {
        Gate::authorize('create', GoodsReceipt::class);

        $shipment = ShipmentManifest::query()
            ->with('purchaseOrder')
            ->findOrFail((int) $request->validated('shipments_manifests_id_shipment_manifest'));

        Gate::authorize('createForShipment', [GoodsReceipt::class, $shipment]);

        $receipt = $this->evaluator->record($request->user(), $request->validated());

        $message = $receipt->status_toleransi === ToleranceStatus::DALAM
            ? "Penerimaan {$receipt->formattedNumber()} dicatat dalam toleransi. Order kini Selesai."
            : "Penerimaan {$receipt->formattedNumber()} di luar toleransi. Order berstatus Sengketa dan tiket dibuka otomatis.";

        return redirect()->route('goods-receipts.show', $receipt)->with('status', $message);
    }

    public function show(GoodsReceipt $goodsReceipt): View
    {
        Gate::authorize('view', $goodsReceipt);

        $goodsReceipt->load([
            'shipmentManifest.purchaseOrder.buyer',
            'shipmentManifest.purchaseOrder.seller',
            'shipmentManifest.purchaseOrder.rfqContract.listing.category',
            'shipmentManifest.purchaseOrder.disputes',
        ]);

        $shipment = $goodsReceipt->shipmentManifest;
        $order = $shipment->purchaseOrder;

        return view('goods-receipts.show', [
            'receipt' => $goodsReceipt,
            'shipment' => $shipment,
            'order' => $order,
            'maxMoisture' => $this->evaluator->maxMoisturePercent($order),
            'maxTotalWeight' => $this->evaluator->maxTotalWeightKg($shipment, $order),
        ]);
    }

    public function edit(GoodsReceipt $goodsReceipt): View
    {
        Gate::authorize('update', $goodsReceipt);

        $goodsReceipt->load([
            'shipmentManifest.purchaseOrder.buyer',
            'shipmentManifest.purchaseOrder.seller',
            'shipmentManifest.purchaseOrder.rfqContract.listing.category',
        ]);

        return view('goods-receipts.form', [
            'receipt' => $goodsReceipt,
            'shipments' => collect([$goodsReceipt->shipmentManifest]),
            'selectedShipmentId' => $goodsReceipt->shipments_manifests_id_shipment_manifest,
        ]);
    }

    public function update(GoodsReceiptRequest $request, GoodsReceipt $goodsReceipt): RedirectResponse
    {
        Gate::authorize('update', $goodsReceipt);

        $receipt = $this->evaluator->correct($goodsReceipt, $request->user(), $request->validated());

        $message = $receipt->status_toleransi === ToleranceStatus::DALAM
            ? "Koreksi {$receipt->formattedNumber()} tersimpan dalam toleransi."
            : "Koreksi {$receipt->formattedNumber()} tersimpan dengan status di luar toleransi.";

        return redirect()->route('goods-receipts.show', $receipt)->with('status', $message);
    }
}
