<?php

namespace App\Services\Dashboard;

use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Support\Format;
use App\Support\StatusMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membangun daftar order berjalan dan negosiasi RFQ untuk Seller/Buyer (Zona 2 dasbor).
 */
final class OrderRunningBuilder
{
    public function __construct(private readonly DashboardSupport $support) {}

    /**
     * @param  list<string>  $statuses
     * @param  'buyer'|'seller'  $counterpart
     * @param  Builder<RfqContract>|null  $negotiations
     * @return array{count: int, week: list<array<string, mixed>>, items: list<array<string, mixed>>}
     */
    public function build(
        string $partyColumn,
        int $companyId,
        Carbon $today,
        array $statuses,
        string $counterpart,
        ?Builder $negotiations = null
    ): array {
        $orders = PurchaseOrder::with($counterpart)->where($partyColumn, $companyId)->whereIn('status', $statuses);
        $count = (clone $orders)->count() + ($negotiations ? (clone $negotiations)->count() : 0);
        $loaded = (clone $orders)->orderBy('id_purchase_order')->limit(50)->get();

        $ids = $loaded->pluck('id_purchase_order')->all();
        $materials = $this->support->orderMaterials($ids);
        $anchors = [
            'inspection' => $this->earliestByOrder($ids, 'inspections', 'jadwal', ['DITUGASKAN', 'DIPROSES']),
            'due' => $this->earliestByOrder($ids, 'invoices', 'jatuh_tempo', ['TERBIT']),
            'shipment' => $this->earliestByOrder($ids, 'shipments_manifests', 'jadwal', ['DRAF', 'DALAM_PERJALANAN']),
        ];

        $items = $loaded->map(fn (PurchaseOrder $po) => $this->mapOrderRow($po, $materials, $anchors, $today, $counterpart));
        if ($negotiations !== null) {
            $rfqItems = (clone $negotiations)->orderByRaw('tenggat IS NULL, tenggat')
                ->limit(DashboardService::LIST_LIMIT)
                ->get()
                ->map(fn (RfqContract $rfq) => $this->mapNegotiationRow($rfq, $today));
            $items = $items->concat($rfqItems);
        }

        $sorted = $items->sortBy('sort')->values();

        return [
            'count' => $count,
            'week' => $this->support->weekStrip($today, $sorted->pluck('date.iso')->filter()->countBy()->all()),
            'items' => $sorted->map(fn (array $i) => collect($i)->except('sort')->all())->all(),
        ];
    }

    /**
     * @param  list<int>  $orderIds
     * @param  list<string>  $statuses
     * @return Collection<int, string>
     */
    private function earliestByOrder(array $orderIds, string $table, string $column, array $statuses): Collection
    {
        if ($orderIds === []) {
            return collect();
        }

        return DB::table($table)
            ->whereIn('purchase_orders_id_purchase_order', $orderIds)
            ->whereIn('status', $statuses)
            ->whereNotNull($column)
            ->groupBy('purchase_orders_id_purchase_order')
            ->selectRaw("purchase_orders_id_purchase_order AS po, MIN({$column}) AS waktu")
            ->pluck('waktu', 'po');
    }

    /**
     * @param  array<int, array{nama: ?string, lokasi: ?string, photo: ?string}>  $materials
     * @param  array<string, Collection<int, string>>  $anchors
     * @return array<string, mixed>
     */
    private function mapOrderRow(
        PurchaseOrder $po,
        array $materials,
        array $anchors,
        Carbon $today,
        string $counterpart
    ): array {
        [$when, $caption] = $this->resolveOrderAnchor($po, $anchors);
        $date = $when ? Carbon::parse($when)->timezone('Asia/Jakarta') : null;
        $material = $materials[$po->id_purchase_order] ?? null;

        return [
            'id' => 'po-'.$po->id_purchase_order,
            'sort' => $date->timestamp ?? PHP_INT_MAX,
            'title' => 'PO-'.$po->id_purchase_order.($material['nama'] ?? null ? ' · '.$material['nama'] : ''),
            'meta' => collect([
                $po->{$counterpart}->nama ?? null,
                Format::kg($po->volume_kg),
                Format::rupiahShort((float) $po->volume_kg * (float) $po->harga_per_kg),
            ])->filter()->implode(' · '),
            'status' => StatusMap::label('purchase_orders.status', $po->status),
            'step' => $this->support->flowStep($po->status),
            'step_label' => StatusMap::label('purchase_orders.status', $po->status),
            'time' => $date && $caption !== 'jatuh tempo' ? $date->format('H.i') : null,
            'date' => $date ? $this->support->dateBlock($date, $today) : null,
            'date_caption' => $date ? $caption : null,
        ];
    }

    /**
     * @param  array<string, Collection<int, string>>  $anchors
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveOrderAnchor(PurchaseOrder $po, array $anchors): array
    {
        $status = $po->status->value;
        $id = $po->id_purchase_order;

        return match (true) {
            in_array($status, ['DIKONFIRMASI', 'INSPEKSI'], true) => [$anchors['inspection'][$id] ?? null, 'inspeksi'],
            $status === 'INVOICED' => [$anchors['due'][$id] ?? null, 'jatuh tempo'],
            in_array($status, ['DIBAYAR', 'DALAM_PENGIRIMAN'], true) => [$anchors['shipment'][$id] ?? null, 'kirim'],
            default => [null, null],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function mapNegotiationRow(RfqContract $rfq, Carbon $today): array
    {
        $due = $rfq->tenggat ? Carbon::parse($rfq->tenggat)->timezone('Asia/Jakarta') : null;

        return [
            'id' => 'rfq-'.$rfq->id_rfq_contract,
            'sort' => $due->timestamp ?? PHP_INT_MAX,
            'title' => 'Negosiasi RFQ-'.$rfq->id_rfq_contract.' · '.($rfq->listing->category->nama ?? $rfq->listing->judul ?? 'Listing'),
            'meta' => ($rfq->company->nama ?? '–').($rfq->volume_kg_disepakati ? ' · '.Format::kg($rfq->volume_kg_disepakati) : ''),
            'status' => StatusMap::label('rfq_contracts.status', 'NEGOSIASI'),
            'step' => null,
            'step_label' => null,
            'time' => $due?->format('H.i'),
            'date' => $due ? $this->support->dateBlock($due, $today) : null,
            'date_caption' => $due ? 'tenggat' : null,
        ];
    }
}
