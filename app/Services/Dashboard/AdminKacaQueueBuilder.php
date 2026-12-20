<?php

namespace App\Services\Dashboard;

use App\Support\Format;
use App\Support\StatusMap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membangun antrean keputusan Admin untuk varian Kaca.
 */
final class AdminKacaQueueBuilder
{
    private const LISTING_TABLE = 'listings AS l';

    private const CATEGORY_TABLE = 'categories AS c';

    public function __construct(private readonly AdminKacaSupport $support) {}

    /**
     * @param  array<string, mixed>  $queue
     * @return list<array<string, mixed>>
     */
    public function build(array $queue, Carbon $now): array
    {
        $items = [];

        foreach ($queue['groups'] as $group) {
            foreach ($group['items'] as $item) {
                $items[] = match ($group['key']) {
                    'sengketa' => $this->disputeItem($item),
                    'sertifikat' => $this->certItem($item),
                    'penugasan' => $this->assignItem($item, $now),
                    default => $this->verifyItem($item),
                };
            }
        }

        usort($items, fn (array $a, array $b) => [$a['rank'], $a['sort']] <=> [$b['rank'], $b['sort']]);

        return array_map(fn (array $i) => collect($i)->except(['rank', 'sort'])->all(), $items);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function disputeItem(array $item): array
    {
        $id = (int) str_replace('sengketa-', '', $item['id']);
        $d = DB::table('disputes AS d')
            ->leftJoin('purchase_orders AS po', 'po.id_purchase_order', '=', 'd.purchase_orders_id_purchase_order')
            ->leftJoin('rfq_contracts AS r', 'r.id_rfq_contract', '=', 'po.rfq_contracts_id_rfq_contract')
            ->leftJoin(self::LISTING_TABLE, 'l.id_listings', '=', 'r.listings_id_listings')
            ->leftJoin(self::CATEGORY_TABLE, 'c.id_categories', '=', 'l.categories_id_categories')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->leftJoin('companies AS b', 'b.id_company', '=', 'po.companies_id_buyer')
            ->where('d.id_dispute', $id)
            ->first(['d.*', 'po.volume_kg', 'po.harga_per_kg', 'po.toleransi_persen', 'c.nama AS kategori', 's.nama AS seller', 'b.nama AS buyer']);
        $class = $this->support->classOf($d->kategori ?? null);

        return [
            'id' => 'DSP-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            'key' => $item['id'],
            'kind' => 'sengketa',
            'group' => 'Sengketa & Klaim',
            'title' => 'Sengketa #'.$id.' · PO-'.($d->purchase_orders_id_purchase_order ?? '–'),
            'meta' => $item['meta'],
            'age' => null,
            'risk' => 'Menunggu putusan',
            'riskTone' => 'danger',
            'primary' => 'Putuskan',
            'url' => $item['url'],
            'pending' => $item['url'] ? null : 'Halaman putusan sengketa segera hadir',
            'category' => $class,
            'photo' => $this->support->photo($class),
            'rank' => 0,
            'sort' => $id,
            'detail' => $this->disputeDetail($d, $item),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function disputeDetail(?object $d, array $item): array
    {
        $nilai = (float) ($d->volume_kg ?? 0) * (float) ($d->harga_per_kg ?? 0);

        return [
            'amountLabel' => 'Nilai order terkait',
            'amount' => Format::rupiah($nilai),
            'amountNote' => $d ? Format::kg($d->volume_kg).' × '.Format::rupiah($d->harga_per_kg).'/kg' : '',
            'reasonsTitle' => 'Isi sengketa',
            'reasons' => array_values(array_filter([
                $d && $d->deskripsi ? $d->deskripsi : 'Pelapor belum menulis uraian.',
                $d ? StatusMap::label('disputes.jenis', $d->jenis) : null,
                $d && $d->toleransi_persen !== null ? 'Toleransi kontrak '.Format::number($d->toleransi_persen, 1).'%' : null,
            ])),
            'breakdownTitle' => 'Pihak dalam order',
            'breakdown' => [
                ['label' => 'Seller', 'value' => $d->seller ?? '–'],
                ['label' => 'Buyer', 'value' => $d->buyer ?? '–'],
                ['label' => 'Pelapor', 'value' => $item['party'] ?? '–'],
            ],
            'file' => $d && $d->bukti_url ? basename($d->bukti_url) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function certItem(array $item): array
    {
        $id = (int) str_replace('sertifikat-', '', $item['id']);
        $left = (int) ($item['days_left'] ?? 0);
        $tasks = DB::table('inspections AS i')
            ->join('inspector_profiles AS ip', 'ip.id_user', '=', 'i.users_id_user')
            ->where('ip.id_inspector', $id)->whereIn('i.status', ['DITUGASKAN', 'DIPROSES'])
            ->orderBy('i.jadwal')->limit(5)->get(['i.purchase_orders_id_purchase_order AS po', 'i.jadwal']);
        $profile = DB::table('inspector_profiles')->where('id_inspector', $id)->first(['wilayah_tugas', 'sertifikat_url', 'berlaku_sampai']);
        $until = $profile?->berlaku_sampai ? Carbon::parse($profile->berlaku_sampai) : null;

        return [
            'id' => 'INS-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            'key' => $item['id'],
            'kind' => 'sertifikat',
            'group' => 'Registri Inspector',
            'title' => 'Sertifikat '.$item['title'].' berakhir '.$left.' hari lagi',
            'meta' => 'Inspector · '.($profile->wilayah_tugas ?? '–').' · '.$tasks->count().' tugas aktif',
            'expiresInDays' => $left,
            'age' => $until ? $this->support->dayMonth($until) : null,
            'risk' => $left <= 7 ? 'Segera Berakhir' : 'Berakhir ≤ 30 hari',
            'riskTone' => 'warning',
            'primary' => 'Perpanjang',
            'url' => $item['url'],
            'pending' => $item['url'] ? null : 'Halaman perpanjangan segera hadir',
            'category' => null,
            'photo' => $this->support->photo(null),
            'rank' => $left <= 7 ? 1 : 3,
            'sort' => $left,
            'detail' => [
                'amountLabel' => 'Tugas aktif',
                'amount' => $tasks->count().' inspeksi',
                'amountNote' => $until ? 'sertifikat berlaku sampai '.Format::date($until) : '',
                'reasonsTitle' => 'Dampaknya',
                'reasons' => [
                    $until ? 'Setelah '.$this->support->dayMonth($until).', Inspector tidak bisa menerima tugas baru.' : 'Tanggal berakhir belum tercatat.',
                    'Tugas yang sudah ditugaskan tetap bisa diselesaikan.',
                ],
                'breakdownTitle' => 'Tugas aktif',
                'breakdown' => $tasks->map(fn ($t) => [
                    'label' => 'PO-'.$t->po,
                    'value' => $t->jadwal ? Carbon::parse($t->jadwal)->timezone('Asia/Jakarta')->format('j M, H.i') : 'Belum dijadwalkan',
                ])->all(),
                'file' => $profile && $profile->sertifikat_url ? basename($profile->sertifikat_url) : null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function assignItem(array $item, Carbon $now): array
    {
        $po = (int) $item['po'];
        $row = DB::table('purchase_orders AS po')
            ->leftJoin('rfq_contracts AS r', 'r.id_rfq_contract', '=', 'po.rfq_contracts_id_rfq_contract')
            ->leftJoin(self::LISTING_TABLE, 'l.id_listings', '=', 'r.listings_id_listings')
            ->leftJoin(self::CATEGORY_TABLE, 'c.id_categories', '=', 'l.categories_id_categories')
            ->where('po.id_purchase_order', $po)
            ->first(['po.volume_kg', 'po.harga_per_kg', 'c.nama AS kategori', 'l.lokasi']);
        $class = $this->support->classOf($row->kategori ?? null);
        $since = DB::table('order_status_history')->where('purchase_orders_id_purchase_order', $po)->where('ke', 'DIKONFIRMASI')->max('waktu');
        $hours = $since ? (int) Carbon::parse($since)->diffInHours($now) : null;

        return [
            'id' => 'PO-'.$po,
            'key' => $item['id'],
            'kind' => 'penugasan',
            'group' => 'Penugasan Inspeksi',
            'title' => 'PO-'.$po.' belum punya Inspector',
            'meta' => $item['meta'],
            'age' => $hours === null ? null : $this->support->humanHours($hours),
            'ageHours' => $hours,
            'risk' => 'Menunggu',
            'riskTone' => 'warning',
            'primary' => 'Tugaskan',
            'url' => $item['url'],
            'pending' => $item['url'] ? null : 'Halaman penugasan inspeksi segera hadir',
            'category' => $class,
            'photo' => $this->support->photo($class),
            'rank' => 2,
            'sort' => $po,
            'detail' => [
                'amountLabel' => 'Nilai order',
                'amount' => Format::rupiah((float) ($row->volume_kg ?? 0) * (float) ($row->harga_per_kg ?? 0)),
                'amountNote' => $row ? Format::kg($row->volume_kg).' × '.Format::rupiah($row->harga_per_kg).'/kg' : '',
                'reasonsTitle' => 'Yang perlu dilakukan',
                'reasons' => [
                    'Order sudah dikonfirmasi dan belum punya Inspector yang ditugaskan.',
                    $row && $row->lokasi ? 'Lokasi material: '.$row->lokasi : 'Lokasi material belum tercatat.',
                ],
                'breakdownTitle' => 'Beban Inspector aktif',
                'breakdown' => $this->activeInspectors()->map(fn ($i) => ['label' => $i['nama'], 'value' => $i['aktif'].' tugas aktif · '.$i['wilayah']])->all(),
                'file' => null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function verifyItem(array $item): array
    {
        $id = (int) str_replace('verifikasi-', '', $item['id']);
        $docs = DB::table('company_documents')->where('id_company', $id)->get(['jenis', 'status', 'berlaku_sampai', 'file_url']);
        $valid = $docs->where('status', 'VALID')->count();
        $co = DB::table('companies')->where('id_company', $id)->first(['tipe', 'nib']);
        $class = $this->support->classOf(DB::table(self::LISTING_TABLE)->join(self::CATEGORY_TABLE, 'c.id_categories', '=', 'l.categories_id_categories')
            ->where('l.companies_id_company', $id)->value('c.nama'));

        return [
            'id' => 'MTR-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            'key' => $item['id'],
            'kind' => 'verifikasi',
            'group' => 'Verifikasi Mitra',
            'title' => $item['title'].' mengajukan verifikasi',
            'meta' => $item['meta'].' · '.$docs->count().' dokumen',
            'age' => null,
            'risk' => 'Menunggu',
            'riskTone' => 'warning',
            'primary' => 'Tinjau',
            'url' => $item['url'],
            'pending' => $item['url'] ? null : 'Halaman verifikasi segera hadir',
            'category' => $class,
            'photo' => $this->support->photo($class),
            'rank' => 2,
            'sort' => $id,
            'detail' => [
                'amountLabel' => 'Dokumen valid',
                'amount' => $valid.' dari '.$docs->count(),
                'amountNote' => $docs->count() === 0 ? 'belum ada dokumen diunggah' : 'dokumen wajib harus valid sebelum disetujui',
                'reasonsTitle' => 'Yang sudah dicek',
                'reasons' => [
                    $co && $co->nib ? 'NIB '.$co->nib.' tercatat.' : 'NIB belum diisi.',
                    $valid === $docs->count() && $docs->count() > 0 ? 'Semua dokumen berstatus valid.' : 'Ada dokumen yang belum valid atau belum diunggah.',
                ],
                'breakdownTitle' => 'Dokumen',
                'breakdown' => $docs->map(fn ($d) => [
                    'label' => $d->jenis,
                    'value' => match (true) {
                        $d->status !== 'VALID' => ucfirst(strtolower($d->status)),
                        (bool) $d->berlaku_sampai => 'Valid · '.Format::date($d->berlaku_sampai),
                        default => 'Valid',
                    },
                    'warn' => $d->status !== 'VALID',
                ])->all(),
                'file' => $docs->first()?->file_url ? basename($docs->first()->file_url) : null,
            ],
        ];
    }

    /**
     * @return Collection<int, array{nama: string, wilayah: string, aktif: int}>
     */
    private function activeInspectors(): Collection
    {
        return DB::table('inspector_profiles AS ip')
            ->join('users AS u', 'u.id_user', '=', 'ip.id_user')
            ->where('ip.status_aktif', 1)
            ->get(['u.id_user', 'u.nama', 'ip.wilayah_tugas'])
            ->map(fn ($r) => [
                'nama' => (string) $r->nama,
                'wilayah' => (string) ($r->wilayah_tugas ?: '–'),
                'aktif' => DB::table('inspections')->where('users_id_user', $r->id_user)->whereIn('status', ['DITUGASKAN', 'DIPROSES'])->count(),
            ]);
    }
}
