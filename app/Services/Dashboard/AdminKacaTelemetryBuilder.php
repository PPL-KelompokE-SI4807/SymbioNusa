<?php

namespace App\Services\Dashboard;

use App\Models\Inspection;
use App\Support\Format;
use App\Support\StatusMap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membangun metrik periodik, inspeksi per jam, peta wilayah, umur tagihan, aktivitas, beban Inspector, dan dampak.
 */
final class AdminKacaTelemetryBuilder
{
    private const NEW_ORDERS_LABEL = 'Order baru';

    private const COMPLETED_TONNAGE_LABEL = 'Tonase selesai';

    private const TRANSACTION_VALUE_LABEL = 'Nilai transaksi';

    private const MILLION_RUPIAH_UNIT = 'juta Rp';

    private const DECISION_TIME_LABEL = 'Waktu keputusan';

    private const WEST_JAVA = 'Jawa Barat';

    private const CENTRAL_JAVA = 'Jawa Tengah';

    private const EAST_JAVA = 'Jawa Timur';

    private const REGIONS = [
        [
            'code' => 'SRG', 'name' => 'Serang', 'prov' => 'Banten',
            'c' => 0, 'r' => 1, 'orders' => 2, 'ton' => 6.1, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'TGR', 'name' => 'Tangerang', 'prov' => 'Banten',
            'c' => 1, 'r' => 1, 'orders' => 5, 'ton' => 14.8, 'inspectors' => 2, 'status' => 'temuan',
            'note' => 'Label kemasan cacahan plastik tidak mencantumkan kode resin', 'noteId' => 'CMP-0031',
        ],
        [
            'code' => 'JKT', 'name' => 'Jakarta Timur', 'prov' => 'DKI Jakarta',
            'c' => 2, 'r' => 0, 'orders' => 6, 'ton' => 12.2, 'inspectors' => 2, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'BKS', 'name' => 'Bekasi', 'prov' => self::WEST_JAVA,
            'c' => 3, 'r' => 0, 'orders' => 7, 'ton' => 21.4, 'inspectors' => 2, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'KRW', 'name' => 'Karawang', 'prov' => self::WEST_JAVA,
            'c' => 4, 'r' => 0, 'orders' => 4, 'ton' => 15.9, 'inspectors' => 1, 'status' => 'peringatan',
            'note' => 'Dua pengiriman tanpa manifes digital dalam 30 hari', 'noteId' => 'CMP-0028',
        ],
        [
            'code' => 'BGR', 'name' => 'Bogor', 'prov' => self::WEST_JAVA,
            'c' => 2, 'r' => 1, 'orders' => 3, 'ton' => 7.3, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'CMH', 'name' => 'Cimahi', 'prov' => self::WEST_JAVA,
            'c' => 3, 'r' => 1, 'orders' => 4, 'ton' => 9.8, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'BDG', 'name' => 'Bandung', 'prov' => self::WEST_JAVA,
            'c' => 4, 'r' => 1, 'orders' => 9, 'ton' => 33.8, 'inspectors' => 3, 'status' => 'temuan',
            'note' => 'Kadar air ampas tahu di atas batas pada 2 inspeksi', 'noteId' => 'CMP-0033',
        ],
        [
            'code' => 'MJL', 'name' => 'Majalaya', 'prov' => self::WEST_JAVA,
            'c' => 4, 'r' => 2, 'orders' => 3, 'ton' => 8.4, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'TSM', 'name' => 'Tasikmalaya', 'prov' => self::WEST_JAVA,
            'c' => 5, 'r' => 2, 'orders' => 0, 'ton' => 0.0, 'inspectors' => 0, 'status' => 'sepi',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'CRB', 'name' => 'Cirebon', 'prov' => self::WEST_JAVA,
            'c' => 6, 'r' => 1, 'orders' => 1, 'ton' => 2.6, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'TGL', 'name' => 'Tegal', 'prov' => self::CENTRAL_JAVA,
            'c' => 7, 'r' => 1, 'orders' => 0, 'ton' => 0.0, 'inspectors' => 0, 'status' => 'sepi',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SMG', 'name' => 'Semarang', 'prov' => self::CENTRAL_JAVA,
            'c' => 8, 'r' => 0, 'orders' => 4, 'ton' => 11.7, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'KDS', 'name' => 'Kudus', 'prov' => self::CENTRAL_JAVA,
            'c' => 9, 'r' => 0, 'orders' => 2, 'ton' => 5.2, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SKA', 'name' => 'Surakarta', 'prov' => self::CENTRAL_JAVA,
            'c' => 8, 'r' => 1, 'orders' => 1, 'ton' => 1.9, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'GSK', 'name' => 'Gresik', 'prov' => self::EAST_JAVA,
            'c' => 10, 'r' => 0, 'orders' => 0, 'ton' => 0.0, 'inspectors' => 0, 'status' => 'sepi',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SBY', 'name' => 'Surabaya', 'prov' => self::EAST_JAVA,
            'c' => 11, 'r' => 0, 'orders' => 3, 'ton' => 8.9, 'inspectors' => 1, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
        [
            'code' => 'SDA', 'name' => 'Sidoarjo', 'prov' => self::EAST_JAVA,
            'c' => 11, 'r' => 1, 'orders' => 2, 'ton' => 4.4, 'inspectors' => 0, 'status' => 'temuan',
            'note' => 'Laporan mutu serbuk kayu belum diunggah lewat 7 hari', 'noteId' => 'CMP-0035',
        ],
        [
            'code' => 'MLG', 'name' => 'Malang', 'prov' => self::EAST_JAVA,
            'c' => 10, 'r' => 2, 'orders' => 1, 'ton' => 2.2, 'inspectors' => 0, 'status' => 'patuh',
            'note' => null, 'noteId' => null,
        ],
    ];

    public function __construct(private readonly AdminKacaSupport $support) {}

    /**
     * @return array<string, mixed>
     */
    public function periods(): array
    {
        $m = fn (string $label, float $v, float $prev, string $unit, int $d, bool $lowerBetter = false) => compact('label', 'unit', 'd') + ['value' => $v, 'prev' => $prev, 'lowerBetter' => $lowerBetter];

        return [
            'Hari ini' => ['compare' => 'dibanding kemarin', 'metrics' => [
                $m(self::NEW_ORDERS_LABEL, 6, 4, 'order', 0), $m(self::COMPLETED_TONNAGE_LABEL, 4.8, 6.1, 'ton', 1),
                $m(self::TRANSACTION_VALUE_LABEL, 18.4, 15.2, self::MILLION_RUPIAH_UNIT, 1), $m(self::DECISION_TIME_LABEL, 31, 38, 'jam', 0, true),
            ]],
            '7 hari' => ['compare' => 'dibanding 7 hari sebelumnya', 'metrics' => [
                $m(self::NEW_ORDERS_LABEL, 34, 29, 'order', 0), $m(self::COMPLETED_TONNAGE_LABEL, 38.6, 33.9, 'ton', 1),
                $m(self::TRANSACTION_VALUE_LABEL, 126.7, 131.4, self::MILLION_RUPIAH_UNIT, 1), $m(self::DECISION_TIME_LABEL, 34, 33, 'jam', 0, true),
            ]],
            '30 hari' => ['compare' => 'dibanding 30 hari sebelumnya', 'metrics' => [
                $m(self::NEW_ORDERS_LABEL, 118, 92, 'order', 0), $m(self::COMPLETED_TONNAGE_LABEL, 128.4, 101.2, 'ton', 1),
                $m(self::TRANSACTION_VALUE_LABEL, 486.2, 412.9, self::MILLION_RUPIAH_UNIT, 1), $m(self::DECISION_TIME_LABEL, 36, 47, 'jam', 0, true),
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function hourly(Carbon $now): array
    {
        $rows = Inspection::with(['purchaseOrder.seller', 'inspector'])->whereNotNull('jadwal')->orderBy('jadwal')->get()
            ->map(fn (Inspection $i) => ['i' => $i, 'at' => Carbon::parse($i->jadwal)->timezone('Asia/Jakarta')]);

        $date = $rows->contains(fn ($r) => $r['at']->isSameDay($now))
            ? $now->copy()->startOfDay()
            : ($rows->filter(fn ($r) => $r['at']->lte($now))->last()['at'] ?? $now)->copy()->startOfDay();
        $isToday = $date->isSameDay($now);
        $day = $rows->filter(fn ($r) => $r['at']->isSameDay($date));

        $series = $this->buildHourlySeries($day);
        $totals = array_reduce($series, fn ($a, $r) => [
            'done' => $a['done'] + $r['done'],
            'wait' => $a['wait'] + $r['wait'],
            'all' => $a['all'] + $r['done'] + $r['run'] + $r['wait'] + $r['plan'] + $r['fail'],
        ], ['done' => 0, 'wait' => 0, 'all' => 0]);

        return [
            'title' => $isToday ? 'Inspeksi hari ini' : 'Inspeksi '.$this->support->dayMonth($date),
            'isToday' => $isToday,
            'rows' => array_values($series),
            'next' => $this->buildHourlyNext($day),
            'totals' => $totals,
            'nowHour' => $isToday ? (int) $now->format('G') + (int) $now->format('i') / 60 : null,
            'nowTime' => $now->format('H.i'),
            'max' => max(4, (int) ceil(max(array_map(fn ($r) => $r['done'] + $r['run'] + $r['wait'] + $r['plan'] + $r['fail'], $series)) / 2) * 2),
        ];
    }

    /**
     * @param  Collection<int, array{i: Inspection, at: Carbon}>  $day
     * @return array<int, array<string, int>>
     */
    private function buildHourlySeries(Collection $day): array
    {
        $series = collect(range(7, 16))
            ->map(fn (int $h) => ['h' => $h, 'done' => 0, 'run' => 0, 'wait' => 0, 'plan' => 0, 'fail' => 0])
            ->keyBy('h')
            ->all();

        foreach ($day as $r) {
            $h = min(16, max(7, (int) $r['at']->format('G')));
            $key = match ($r['i']->status) {
                'SELESAI' => 'done', 'DIPROSES' => 'run', default => 'plan',
            };
            $series[$h][$key]++;
        }

        return $series;
    }

    /**
     * @param  Collection<int, array{i: Inspection, at: Carbon}>  $day
     * @return list<array<string, mixed>>
     */
    private function buildHourlyNext(Collection $day): array
    {
        $poIds = $day->pluck('i.purchase_orders_id_purchase_order')->all();
        $materials = $poIds === [] ? collect() : DB::table('purchase_orders AS po')
            ->leftJoin('rfq_contracts AS r', 'r.id_rfq_contract', '=', 'po.rfq_contracts_id_rfq_contract')
            ->leftJoin('listings AS l', 'l.id_listings', '=', 'r.listings_id_listings')
            ->leftJoin('categories AS c', 'c.id_categories', '=', 'l.categories_id_categories')
            ->whereIn('po.id_purchase_order', $poIds)
            ->get(['po.id_purchase_order AS id', 'c.nama AS kategori', 'l.lokasi'])->keyBy('id');

        return $day->map(function ($r) use ($materials) {
            $i = $r['i'];
            $mat = $materials[$i->purchase_orders_id_purchase_order] ?? null;
            $state = match ($i->status) {
                'DIPROSES' => 'run',
                'SELESAI' => 'done',
                default => 'plan',
            };

            return [
                'time' => $r['at']->format('H.i'),
                'state' => $state,
                'po' => 'PO-'.$i->purchase_orders_id_purchase_order,
                'material' => $mat->kategori ?? 'Material',
                'who' => $i->inspector->nama ?? 'Belum ada Inspector',
                'place' => $mat->lokasi ?? '–',
                'step' => match ($state) {
                    'run' => 'Sedang berjalan', 'done' => 'Selesai', default => 'Terjadwal'
                },
                'photo' => $this->support->photo($this->support->classOf($mat->kategori ?? null)),
            ];
        })->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function regions(): array
    {
        return self::REGIONS;
    }

    /**
     * @return array<string, mixed>
     */
    public function aging(Carbon $now): array
    {
        $today = $now->copy()->startOfDay();
        $rows = DB::table('invoices AS i')
            ->leftJoin('purchase_orders AS po', 'po.id_purchase_order', '=', 'i.purchase_orders_id_purchase_order')
            ->leftJoin('companies AS b', 'b.id_company', '=', 'po.companies_id_buyer')
            ->where('i.status', 'TERBIT')
            ->get(['i.nomor', 'i.total', 'i.jatuh_tempo', 'b.nama AS buyer'])
            ->map(fn ($r) => [
                'id' => $r->nomor,
                'buyer' => $r->buyer ?? '–',
                'amount' => (float) $r->total,
                'days' => $r->jatuh_tempo ? (int) Carbon::parse($r->jatuh_tempo)->startOfDay()->diffInDays($today, false) : 0,
            ]);

        $buckets = [
            ['label' => 'Belum jatuh tempo', 'tone' => 'var(--c-done)', 'test' => fn ($d) => $d <= 0],
            ['label' => 'Lewat 1–30 hari', 'tone' => 'var(--c-plan)', 'test' => fn ($d) => $d >= 1 && $d <= 30],
            ['label' => 'Lewat 31–60 hari', 'tone' => 'var(--c-wait)', 'test' => fn ($d) => $d >= 31 && $d <= 60],
            ['label' => 'Lewat 60 hari', 'tone' => 'var(--c-fail)', 'test' => fn ($d) => $d > 60],
        ];

        return [
            'buckets' => array_map(fn ($b) => [
                'label' => $b['label'],
                'tone' => $b['tone'],
                'count' => $rows->filter(fn ($r) => $b['test']($r['days']))->count(),
                'amount' => (float) $rows->filter(fn ($r) => $b['test']($r['days']))->sum('amount'),
            ], $buckets),
            'oldest' => $rows->sortByDesc('days')->take(3)->values()->all(),
            'count' => $rows->count(),
            'total' => (float) $rows->sum('amount'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activity(): array
    {
        return DB::table('order_status_history AS h')
            ->leftJoin('users AS u', 'u.id_user', '=', 'h.users_id_user')
            ->whereNotNull('h.waktu')
            ->orderByDesc('h.waktu')->limit(6)
            ->get(['h.purchase_orders_id_purchase_order AS po', 'h.dari', 'h.ke', 'h.waktu', 'u.nama'])
            ->map(function ($h) {
                $who = $h->nama ?: 'Sistem';
                $at = Carbon::parse($h->waktu)->timezone('Asia/Jakarta');
                $tone = match (true) {
                    in_array($h->ke, ['DITOLAK', 'GAGAL_INSPEKSI', 'SENGKETA'], true) => 'danger',
                    in_array($h->ke, ['SELESAI', 'DIBAYAR', 'DITERIMA'], true) => 'primary',
                    $h->ke === 'INSPEKSI' => 'info',
                    default => 'meta',
                };

                return [
                    'who' => $who,
                    'what' => 'memindahkan PO-'.$h->po.' ke '.StatusMap::label('purchase_orders.status', $h->ke),
                    'time' => $at->format('j M, H:i'),
                    'tone' => $tone,
                    'initials' => collect(preg_split('/\s+/', trim($who)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''),
                ];
            })->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function inspectorLoad(): array
    {
        $rows = DB::table('inspector_profiles AS ip')
            ->join('users AS u', 'u.id_user', '=', 'ip.id_user')
            ->where('ip.status_aktif', 1)
            ->get(['u.id_user', 'u.nama', 'ip.wilayah_tugas'])
            ->map(function ($r) {
                $all = DB::table('inspections')->where('users_id_user', $r->id_user)
                    ->selectRaw("COUNT(*) AS total, SUM(status = 'SELESAI') AS done, SUM(status IN ('DITUGASKAN','DIPROSES')) AS aktif")
                    ->first();

                return [
                    'name' => $r->nama,
                    'area' => $r->wilayah_tugas ?: '–',
                    'done' => (int) ($all->done ?? 0),
                    'cap' => max(1, (int) ($all->total ?? 0)),
                    'aktif' => (int) ($all->aktif ?? 0),
                    'total' => (int) ($all->total ?? 0),
                    'initials' => collect(preg_split('/\s+/', trim($r->nama)))->reject(fn ($w) => str_ends_with($w, '.'))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''),
                ];
            })->sortByDesc('total')->values();

        $idle = $rows->where('aktif', 0)->count();

        return [
            'rows' => $rows->all(),
            'note' => match (true) {
                $rows->isEmpty() => null,
                $idle > 0 => $idle.' dari '.$rows->count().' Inspector aktif tidak punya tugas berjalan.',
                default => 'Semua Inspector aktif punya tugas berjalan.',
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     */
    public function materials(array $m): array
    {
        return [
            'total' => $m['total_ton'],
            'rows' => collect($m['rows'])->map(fn (array $r) => [
                'key' => $r['key'],
                'name' => $r['nama'],
                'ton' => $r['ton'],
                'share' => $r['share'],
                'color' => $r['color'] ?? 'lainnya',
                'photo' => $r['photo'] ?? $this->support->photo(null),
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $m
     * @return list<array<string, mixed>>
     */
    public function impact(array $m): array
    {
        $hemat = ($m['hemat_seller'] + $m['hemat_buyer']) / 1_000_000;

        return [
            ['label' => 'Terdaur ulang', 'value' => round($m['tonase'], 1), 'decimals' => 1, 'unit' => 'ton', 'note' => Format::number($m['orders_selesai']).' order selesai'],
            ['label' => 'Penghematan', 'value' => round($hemat, 1), 'decimals' => 1, 'unit' => self::MILLION_RUPIAH_UNIT, 'note' => 'Seller dan Buyer'],
            ['label' => 'Emisi ditekan', 'value' => round($m['co2e_kg'] / 1000, 1), 'decimals' => 1, 'unit' => 'ton CO₂e', 'note' => 'setelah angkutan'],
            ['label' => 'Inspector aktif', 'value' => $m['inspector_aktif'], 'decimals' => 0, 'unit' => 'dari '.$m['inspector_total'], 'note' => max(0, $m['inspector_total'] - $m['inspector_aktif']).' tidak aktif'],
        ];
    }
}
