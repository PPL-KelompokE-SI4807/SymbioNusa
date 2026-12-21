<?php

namespace App\Services\Dashboard;

use App\Support\StatusMap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membangun data Sungai Order dan deteksi titik tertahan untuk varian Kaca.
 */
final class AdminKacaRiverBuilder
{
    private const EXIT_TONE = [
        'DITOLAK' => 'danger',
        'GAGAL_INSPEKSI' => 'danger',
        'SENGKETA' => 'danger',
        'DIBATALKAN' => 'meta',
    ];

    public function __construct(private readonly AdminKacaSupport $support) {}

    /**
     * @param  array<string, mixed>  $flow
     * @return array<string, mixed>
     */
    public function build(array $flow): array
    {
        $ids = collect($flow['stages'])->concat($flow['exits'])->flatMap(fn ($s) => collect($s['orders'])->pluck('id'))->all();
        $history = $ids === [] ? collect() : DB::table('order_status_history')
            ->whereIn('purchase_orders_id_purchase_order', $ids)
            ->whereNotNull('waktu')
            ->orderBy('waktu')
            ->get(['purchase_orders_id_purchase_order AS id', 'ke', 'waktu'])
            ->groupBy('id');

        $stages = collect($flow['stages'])->map(fn (array $s) => $this->buildStage($s, $history))->values();
        $done = $stages->firstWhere('key', 'SELESAI');
        $active = $stages->reject(fn ($s) => $s['key'] === 'SELESAI')->values();
        $stuck = $this->detectStuck($active);

        $activeTotal = $active->filter(fn ($s) => in_array($s['key'], DashboardService::ACTIVE_ORDER_STATUSES, true))->sum('count');
        $busiest = $active->sortByDesc('count')->first();

        return [
            'stages' => $stages->map(fn ($s) => $s + ['stuck' => $stuck && $stuck['key'] === $s['key']])->all(),
            'exits' => $this->buildExits($flow['exits']),
            'done' => ['count' => $done['count'] ?? 0, 'ton' => $done['ton'] ?? 0],
            'active_total' => $activeTotal,
            'stuck' => $stuck,
            'busiest' => $busiest ? ['key' => $busiest['key'], 'label' => $busiest['label'], 'count' => $busiest['count']] : null,
            'selected' => $stuck['key'] ?? ($busiest['key'] ?? 'DRAFT'),
        ];
    }

    /**
     * @param  array<string, mixed>  $stage
     * @param  Collection<int|string, Collection<int, object>>  $history
     * @return array<string, mixed>
     */
    private function buildStage(array $stage, Collection $history): array
    {
        $ages = collect($stage['orders'])->pluck('age')->filter(fn ($a) => $a !== null);
        $orders = collect($stage['orders'])->map(fn (array $o) => $this->buildOrder($o, $history))->all();

        return [
            'key' => $stage['key'],
            'group' => $stage['group'],
            'label' => $stage['label'],
            'short' => $stage['short'],
            'count' => $stage['count'],
            'ton' => $stage['kg'] / 1000,
            'nilai' => $stage['nilai'],
            'avg' => $ages->count() > 0 ? round($ages->avg(), 1) : null,
            'orders' => $orders,
        ];
    }

    /**
     * @param  array<string, mixed>  $order
     * @param  Collection<int|string, Collection<int, object>>  $history
     * @return array<string, mixed>
     */
    private function buildOrder(array $order, Collection $history): array
    {
        $steps = [];
        $rows = $history[$order['id']] ?? collect();
        foreach ($rows as $n => $row) {
            $start = Carbon::parse($row->waktu);
            $end = isset($rows[$n + 1]) ? Carbon::parse($rows[$n + 1]->waktu) : null;
            $steps[] = [
                'label' => StatusMap::label('purchase_orders.status', $row->ke),
                'hours' => $end ? max(1, (int) $start->diffInHours($end)) : null,
                'current' => $end === null,
            ];
        }

        return $order + [
            'material' => $order['kategori'] ?? 'Material',
            'color' => $this->support->classOf($order['kategori']),
            'history' => $steps,
        ];
    }

    /**
     * @param  Collection<int, mixed>  $active
     * @return array<string, mixed>|null
     */
    private function detectStuck(Collection $active): ?array
    {
        $withAge = $active->filter(fn ($s) => $s['avg'] !== null && $s['count'] >= 2);
        if ($withAge->count() < 2) {
            return null;
        }

        $top = $withAge->sortByDesc('avg')->first();
        $others = $withAge->reject(fn ($s) => $s['key'] === $top['key'])->avg('avg');
        if ($others <= 0 || $top['avg'] < 1.5 * $others) {
            return null;
        }

        return [
            'key' => $top['key'],
            'label' => $top['label'],
            'count' => $top['count'],
            'avg' => $top['avg'],
            'over7' => collect($top['orders'])->where('age', '>', 7)->count(),
            'ratio' => round($top['avg'] / $others, 1),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $exits
     * @return list<array<string, mixed>>
     */
    private function buildExits(array $exits): array
    {
        return collect($exits)->map(fn (array $x) => [
            'key' => $x['key'],
            'label' => $x['label'],
            'from' => $x['origin'],
            'count' => $x['count'],
            'tone' => self::EXIT_TONE[$x['key']] ?? 'meta',
            'ton' => $x['kg'] / 1000,
            'orders' => collect($x['orders'])->map(fn ($o) => $o + [
                'material' => $o['kategori'] ?? 'Material',
                'color' => $this->support->classOf($o['kategori']),
                'history' => [],
            ])->all(),
        ])->all();
    }
}
