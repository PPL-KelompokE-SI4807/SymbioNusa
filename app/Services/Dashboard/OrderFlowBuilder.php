<?php

namespace App\Services\Dashboard;

use App\Support\MaterialPhoto;
use App\Support\StatusMap;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membangun data Sungai Order (10 tahap + 4 jalur keluar) dan komposisi material dari impact_logs.
 */
final class OrderFlowBuilder
{
    private const CLASS_PHOTO_QUERY = [
        'plastik' => 'plastik',
        'pangan' => 'ampas tahu',
        'tekstil' => 'kain',
        'kayu' => 'serbuk kayu',
        'kertas' => 'kardus',
    ];

    /**
     * @return array<string, mixed>
     */
    public function build(Carbon $today, ?string $partyColumn = null, ?int $companyId = null): array
    {
        $totals = $this->loadTotals($partyColumn, $companyId);
        $rows = $this->loadSampleOrders($partyColumn, $companyId);
        $entered = $this->loadEnteredAt($rows->pluck('id')->all());
        $byStatus = $rows->groupBy('status');

        $stages = [];
        foreach (DashboardService::FLOW_GROUPS as $group => $statuses) {
            foreach ($statuses as $status) {
                $stages[] = ['group' => $group] + $this->buildStage($status, $totals, $byStatus, $entered, $today);
            }
        }

        $exits = [];
        foreach (DashboardService::FLOW_EXITS as $status => $origin) {
            $exits[] = ['origin' => $origin] + $this->buildStage($status, $totals, $byStatus, $entered, $today);
        }

        return [
            'groups' => array_keys(DashboardService::FLOW_GROUPS),
            'stages' => $stages,
            'exits' => $exits,
            'list_limit' => DashboardService::LIST_LIMIT,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function materialComposition(): array
    {
        $orders = collect($this->loadImpactOrders());
        $totalTon = (float) $orders->sum('ton');
        $classes = array_keys(DashboardService::MATERIAL_CLASSES);

        $rows = $orders->groupBy('class')
            ->map(fn (Collection $list, string $class) => $this->buildMaterialRow($list, $class, $totalTon))
            ->sortBy([
                fn ($a, $b) => ($a['key'] === 'lainnya') <=> ($b['key'] === 'lainnya'),
                fn ($a, $b) => $b['ton'] <=> $a['ton'],
                fn ($a, $b) => array_search($a['key'], $classes, true) <=> array_search($b['key'], $classes, true),
            ])
            ->values()
            ->all();

        return [
            'total_ton' => $totalTon,
            'total_nilai' => (float) $orders->sum('nilai'),
            'rows' => $rows,
            'list_limit' => DashboardService::LIST_LIMIT,
        ];
    }

    private function scopedOrders(?string $partyColumn, ?int $companyId): Builder
    {
        $query = DB::table('purchase_orders');

        return $partyColumn ? $query->where($partyColumn, $companyId) : $query;
    }

    /**
     * @return Collection<int|string, \stdClass>
     */
    private function loadTotals(?string $partyColumn, ?int $companyId): Collection
    {
        return $this->scopedOrders($partyColumn, $companyId)
            ->selectRaw('status, COUNT(*) AS jumlah, COALESCE(SUM(volume_kg), 0) AS kg, COALESCE(SUM(volume_kg * harga_per_kg), 0) AS nilai')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
    }

    /**
     * @return Collection<int, \stdClass>
     */
    private function loadSampleOrders(?string $partyColumn, ?int $companyId): Collection
    {
        $ranked = $this->scopedOrders($partyColumn, $companyId)->selectRaw(
            'id_purchase_order, ROW_NUMBER() OVER (PARTITION BY status ORDER BY id_purchase_order) AS urutan'
        );

        return DB::table('purchase_orders AS po')
            ->joinSub($ranked, 'rk', 'rk.id_purchase_order', '=', 'po.id_purchase_order')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->leftJoin('companies AS b', 'b.id_company', '=', 'po.companies_id_buyer')
            ->leftJoin('rfq_contracts AS r', 'r.id_rfq_contract', '=', 'po.rfq_contracts_id_rfq_contract')
            ->leftJoin('listings AS l', 'l.id_listings', '=', 'r.listings_id_listings')
            ->leftJoin('categories AS c', 'c.id_categories', '=', 'l.categories_id_categories')
            ->where('rk.urutan', '<=', DashboardService::LIST_LIMIT)
            ->orderBy('po.id_purchase_order')
            ->get(['po.id_purchase_order AS id', 'po.status', 'po.volume_kg', 'po.harga_per_kg', 's.nama AS seller', 'b.nama AS buyer', 'c.nama AS kategori']);
    }

    /**
     * @param  list<int|string>  $orderIds
     * @return Collection<int|string, Collection<int, \stdClass>>
     */
    private function loadEnteredAt(array $orderIds): Collection
    {
        if ($orderIds === []) {
            return collect();
        }

        return DB::table('order_status_history')
            ->whereIn('purchase_orders_id_purchase_order', $orderIds)
            ->whereNotNull('waktu')
            ->groupBy('purchase_orders_id_purchase_order', 'ke')
            ->selectRaw('purchase_orders_id_purchase_order AS id, ke, MAX(waktu) AS waktu')
            ->get()
            ->groupBy('id');
    }

    /**
     * @param  Collection<int|string, \stdClass>  $totals
     * @param  Collection<string, Collection<int, \stdClass>>  $byStatus
     * @param  Collection<int|string, Collection<int, \stdClass>>  $entered
     * @return array<string, mixed>
     */
    private function buildStage(string $status, Collection $totals, Collection $byStatus, Collection $entered, Carbon $today): array
    {
        $total = $totals[$status] ?? null;
        $orders = ($byStatus[$status] ?? collect())
            ->map(fn (object $row) => $this->mapFlowOrderRow($row, $status, $entered, $today))
            ->sortByDesc(fn (array $o) => $o['age'] ?? -1)
            ->values()
            ->all();

        return [
            'key' => $status,
            'label' => StatusMap::label('purchase_orders.status', $status),
            'short' => DashboardService::FLOW_SHORT_LABELS[$status] ?? StatusMap::label('purchase_orders.status', $status),
            'count' => (int) ($total->jumlah ?? 0),
            'kg' => (float) ($total->kg ?? 0),
            'nilai' => (float) ($total->nilai ?? 0),
            'orders' => $orders,
        ];
    }

    /**
     * @param  Collection<int|string, Collection<int, \stdClass>>  $entered
     * @return array<string, mixed>
     */
    private function mapFlowOrderRow(object $row, string $status, Collection $entered, Carbon $today): array
    {
        $since = ($entered[$row->id] ?? collect())->firstWhere('ke', $status)?->waktu;

        return [
            'id' => (int) $row->id,
            'code' => 'PO-'.$row->id,
            'seller' => $row->seller ?? '–',
            'buyer' => $row->buyer ?? '–',
            'kategori' => $row->kategori,
            'kg' => (float) $row->volume_kg,
            'nilai' => (float) $row->volume_kg * (float) $row->harga_per_kg,
            'age' => $since ? (int) Carbon::parse($since)->startOfDay()->diffInDays($today) : null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadImpactOrders(): array
    {
        return DB::table('impact_logs AS il')
            ->join('purchase_orders AS po', 'po.id_purchase_order', '=', 'il.purchase_orders_id_purchase_order')
            ->leftJoin('rfq_contracts AS r', 'r.id_rfq_contract', '=', 'po.rfq_contracts_id_rfq_contract')
            ->leftJoin('listings AS l', 'l.id_listings', '=', 'r.listings_id_listings')
            ->leftJoin('categories AS c', 'c.id_categories', '=', 'l.categories_id_categories')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->leftJoin('companies AS b', 'b.id_company', '=', 'po.companies_id_buyer')
            ->orderByDesc('il.tonase_ton')
            ->get(['po.id_purchase_order AS id', 'c.nama AS kategori', 'il.tonase_ton AS ton', 'po.volume_kg', 'po.harga_per_kg', 's.nama AS seller', 'b.nama AS buyer'])
            ->map(fn ($o) => [
                'class' => DashboardSupport::categoryColor($o->kategori) ?? 'lainnya',
                'id' => (int) $o->id,
                'code' => 'PO-'.$o->id,
                'kategori' => $o->kategori ?? 'Tanpa kategori',
                'seller' => $o->seller ?? '–',
                'buyer' => $o->buyer ?? '–',
                'ton' => (float) $o->ton,
                'nilai' => (float) $o->volume_kg * (float) $o->harga_per_kg,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $list
     * @return array<string, mixed>
     */
    private function buildMaterialRow(Collection $list, string $class, float $totalTon): array
    {
        $ton = (float) $list->sum('ton');

        return [
            'key' => $class,
            'nama' => DashboardService::MATERIAL_CLASSES[$class] ?? 'Lainnya',
            'color' => $class === 'lainnya' ? null : $class,
            'photo' => $class === 'lainnya' ? null : MaterialPhoto::forCategory(self::CLASS_PHOTO_QUERY[$class]),
            'kategori' => $list->pluck('kategori')->unique()->values()->all(),
            'ton' => $ton,
            'nilai' => (float) $list->sum('nilai'),
            'count' => $list->count(),
            'share' => $totalTon > 0 ? $ton / $totalTon : 0.0,
            'orders' => $list->take(DashboardService::LIST_LIMIT)->map(fn (array $o) => collect($o)->except('class')->all())->values()->all(),
        ];
    }
}
