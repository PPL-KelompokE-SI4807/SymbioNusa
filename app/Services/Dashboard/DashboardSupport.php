<?php

namespace App\Services\Dashboard;

use App\Models\Invoice;
use App\Support\Format;
use App\Support\MaterialPhoto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Utilitas bersama untuk builder dasbor (blok tanggal, strip 7 hari, langkah alur, foto/warna material).
 */
final class DashboardSupport
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    /**
     * @param  Collection<string, array<string, mixed>>  $byKey
     * @param  list<string>  $activeStatuses
     * @return array{nilai_selesai: float, order_selesai: int, nilai_berjalan: float, ton_berjalan: float}
     */
    public function orderMetrics(Collection $byKey, array $activeStatuses): array
    {
        $sum = fn (array $keys, string $field) => (float) collect($keys)->sum(fn ($key) => $byKey[$key][$field] ?? 0);

        return [
            'nilai_selesai' => $sum(['SELESAI'], 'nilai'),
            'order_selesai' => (int) ($byKey['SELESAI']['count'] ?? 0),
            'nilai_berjalan' => $sum($activeStatuses, 'nilai'),
            'ton_berjalan' => $sum($activeStatuses, 'kg') / 1000,
        ];
    }

    /**
     * @param  'buyer'|'seller'  $role
     * @return array{issued: float, paid: float, overdue: int}
     */
    public function invoiceMetrics(int $companyId, string $role, Carbon $today): array
    {
        $invoices = Invoice::whereHas('purchaseOrder', fn ($query) => $query->where('companies_id_'.$role, $companyId));
        $issued = (clone $invoices)->where('status', 'TERBIT');

        return [
            'issued' => (float) (clone $issued)->sum('total'),
            'paid' => (float) (clone $invoices)->where('status', 'DIBAYAR')->sum('total'),
            'overdue' => $issued->whereNotNull('jatuh_tempo')->where('jatuh_tempo', '<', $today->toDateString())->count(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $orders
     * @param  'buyer'|'seller'  $party
     * @return list<array<string, mixed>>
     */
    public function orderQueueItems(array $orders, string $key, string $party): array
    {
        $maxAge = max([1, ...array_map(fn ($order) => $order['age'] ?? 0, $orders)]);

        return array_map(fn (array $order) => [
            'id' => $key.'-'.$order['id'],
            'po' => $order['id'],
            'title' => $order['code'].($order['kategori'] ? ' Â· '.$order['kategori'] : ''),
            'meta' => $order[$party].' Â· '.Format::kg($order['kg']).' Â· '.Format::rupiahShort($order['nilai']),
            'party' => $order[$party],
            'person' => false,
            'urgent' => false,
            'date' => null,
            'url' => null,
            'age' => $order['age'],
            'age_max' => $maxAge,
        ], $orders);
    }

    /**
     * Token warna kategori (panduan dashboard Â§3.2) dari nama kategori.
     */
    public static function categoryColor(?string $name): ?string
    {
        $name = ' '.strtolower((string) $name).' ';
        $map = [
            'plastik' => ['plastik', 'polimer', 'pet', 'hdpe'],
            'pangan' => ['pangan', 'organik', 'ampas', 'tahu', 'okara', 'makanan'],
            'tekstil' => ['tekstil', 'kain', 'perca', 'garmen'],
            'kayu' => ['kayu', 'serbuk', 'gergaji'],
            'kertas' => ['kertas', 'kardus', 'karton'],
        ];

        foreach ($map as $token => $words) {
            foreach ($words as $word) {
                if (preg_match('/\b'.preg_quote($word, '/').'\b/', $name)) {
                    return $token;
                }
            }
        }

        return null;
    }

    /**
     * Posisi status order di alur normal 10 langkah (1â€“10); null untuk jalur keluar atau status tak dikenal.
     */
    public function flowStep(string|\BackedEnum|null $status): ?int
    {
        $status = $status instanceof \BackedEnum ? (string) $status->value : $status;
        $index = array_search($status, array_merge(...array_values(DashboardService::FLOW_GROUPS)), true);

        return $index === false ? null : $index + 1;
    }

    /**
     * Blok tanggal: angka hari, bulan pendek, dan apakah sudah lewat.
     *
     * @return array{day: string, month: string, iso: string, overdue: bool, label: string}
     */
    public function dateBlock(Carbon $date, Carbon $today): array
    {
        return [
            'day' => $date->format('j'),
            'month' => self::MONTHS[$date->month - 1].($date->year !== $today->year ? ' '.$date->format('Y') : ''),
            'iso' => $date->toDateString(),
            'overdue' => $date->toDateString() < $today->toDateString(),
            'label' => Format::date($date),
        ];
    }

    /**
     * Tujuh hari mulai hari ini (WIB) dengan jumlah per tanggal.
     *
     * @param  array<string, int>  $countsByDate
     * @return list<array<string, mixed>>
     */
    public function weekStrip(Carbon $today, array $countsByDate): array
    {
        return collect(range(0, 6))->map(function (int $offset) use ($today, $countsByDate) {
            $day = $today->copy()->addDays($offset);

            return [
                'date' => $day->toDateString(),
                'label' => Format::date($day),
                'dow' => $offset === 0 ? 'Hari ini' : self::DAYS[$day->dayOfWeek],
                'day' => $day->format('j'),
                'count' => (int) ($countsByDate[$day->toDateString()] ?? 0),
            ];
        })->all();
    }

    /**
     * Kategori, lokasi, dan foto material per PO (lewat RFQ â†’ listing â†’ kategori).
     *
     * @param  list<int>  $orderIds
     * @return array<int, array{nama: ?string, lokasi: ?string, photo: ?string}>
     */
    public function orderMaterials(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        return DB::table('purchase_orders')
            ->join('rfq_contracts', 'rfq_contracts.id_rfq_contract', '=', 'purchase_orders.rfq_contracts_id_rfq_contract')
            ->join('listings', 'listings.id_listings', '=', 'rfq_contracts.listings_id_listings')
            ->leftJoin('categories', 'categories.id_categories', '=', 'listings.categories_id_categories')
            ->whereIn('purchase_orders.id_purchase_order', $orderIds)
            ->get(['purchase_orders.id_purchase_order AS id', 'categories.nama AS nama', 'listings.lokasi AS lokasi'])
            ->mapWithKeys(fn ($row) => [(int) $row->id => [
                'nama' => $row->nama,
                'lokasi' => $row->lokasi,
                'photo' => MaterialPhoto::forCategory($row->nama),
            ]])->all();
    }
}
