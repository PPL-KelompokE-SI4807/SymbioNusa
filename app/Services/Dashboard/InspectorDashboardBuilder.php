<?php

namespace App\Services\Dashboard;

use App\Enums\InspectorStatus;
use App\Models\Inspection;
use App\Models\InspectorProfile;
use App\Support\Format;
use App\Support\StatusMap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Membangun data dasbor Inspector (Senja di Sawah).
 */
final class InspectorDashboardBuilder
{
    public function __construct(private readonly DashboardSupport $support) {}

    /**
     * @return array<string, mixed>
     */
    public function build(int $userId): array
    {
        $today = InspectorProfile::today();
        $now = Carbon::now(InspectorProfile::TIMEZONE);
        $mine = Inspection::where('users_id_user', $userId);
        $profile = InspectorProfile::where('id_user', $userId)->first();

        $docs = DB::table('document_verifications')->where('users_id_user', $userId);
        $results = DB::table('inspection_results AS ir')
            ->join('inspections AS i', 'i.id_inspection', '=', 'ir.inspections_id_inspection')
            ->where('i.users_id_user', $userId)
            ->where('ir.status', 'FINAL');

        return [
            'queue' => $this->queue($userId, $today, $profile),
            'timeline' => $this->timeline($userId, $today, $now),
            'metrics' => [
                'selesai' => (clone $mine)->where('status', 'SELESAI')->count(),
                'berjalan' => (clone $mine)->whereIn('status', ['DITUGASKAN', 'DIPROSES'])->count(),
                'lulus' => (clone $results)->where('ir.hasil', 'LULUS')->count(),
                'gagal' => (clone $results)->where('ir.hasil', 'GAGAL')->count(),
                'dok_menunggu' => (clone $docs)->where('status', 'MENUNGGU')->count(),
                'dok_selesai' => (clone $docs)->whereIn('status', ['SETUJU', 'DITOLAK'])->count(),
                'lapangan' => (clone $mine)->where('status', '!=', 'DIBATALKAN')->where('mode_verifikasi', 'LAPANGAN')->count(),
                'desk' => (clone $mine)->where('status', '!=', 'DIBATALKAN')->where('mode_verifikasi', 'DESK')->count(),
            ],
            'credential' => $profile === null ? null : $this->credential($profile, $today),
        ];
    }

    /**
     * @return array{groups: list<array<string, mixed>>}
     */
    private function queue(int $userId, Carbon $today, ?InspectorProfile $profile): array
    {
        $groups = [
            $this->taskGroup($userId, $today, [
                'key' => 'tugas',
                'status' => 'DITUGASKAN',
                'title' => 'Mulai inspeksi',
                'reason' => ':n inspeksi ditugaskan kepada Anda',
                'pending' => 'Halaman tugas inspeksi segera hadir',
            ]),
            $this->taskGroup($userId, $today, [
                'key' => 'laporan',
                'status' => 'DIPROSES',
                'title' => 'Selesaikan laporan',
                'reason' => ':n inspeksi sedang diproses, laporan belum final',
                'pending' => 'Halaman formulir inspeksi segera hadir',
            ]),
            $this->documentGroup($userId),
        ];

        $certGroup = $this->certificateGroup($today, $profile);
        if ($certGroup !== null) {
            $groups[] = $certGroup;
        }

        return ['groups' => array_values(array_filter($groups, fn (array $g) => $g['count'] > 0))];
    }

    /**
     * @param  array{key: string, status: string, title: string, reason: string, pending: string}  $spec
     * @return array<string, mixed>
     */
    private function taskGroup(int $userId, Carbon $today, array $spec): array
    {
        $endOfToday = $today->copy()->endOfDay()->utc();
        $tasks = Inspection::with(['purchaseOrder.seller', 'purchaseOrder.buyer'])
            ->where('users_id_user', $userId)
            ->where('status', $spec['status']);
        $loaded = (clone $tasks)->orderByRaw('jadwal IS NULL, jadwal')->limit(DashboardService::LIST_LIMIT)->get();
        $materials = $this->support->orderMaterials($loaded->pluck('purchase_orders_id_purchase_order')->all());

        return [
            'key' => $spec['key'],
            'title' => $spec['title'],
            'count' => (clone $tasks)->count(),
            'urgent' => (clone $tasks)->whereNotNull('jadwal')->where('jadwal', '<=', $endOfToday)->count(),
            'reason' => $spec['reason'],
            'action' => null,
            'pending_page' => $spec['pending'],
            'items' => $loaded->map(fn (Inspection $i) => $this->mapTaskItem($i, $materials, $today))->all(),
        ];
    }

    /**
     * @param  array<int, array{nama: ?string, lokasi: ?string, photo: ?string}>  $materials
     * @return array<string, mixed>
     */
    private function mapTaskItem(Inspection $i, array $materials, Carbon $today): array
    {
        $endOfToday = $today->copy()->endOfDay()->utc();
        $jadwal = $i->jadwal ? Carbon::parse($i->jadwal)->timezone(InspectorProfile::TIMEZONE) : null;
        $material = $materials[$i->purchase_orders_id_purchase_order] ?? null;

        return [
            'id' => 'inspeksi-'.$i->id_inspection,
            'po' => (int) $i->purchase_orders_id_purchase_order,
            'title' => 'PO-'.$i->purchase_orders_id_purchase_order.($material['nama'] ?? null ? ' · '.$material['nama'] : ''),
            'meta' => collect([
                StatusMap::label('inspections.mode_verifikasi', $i->mode_verifikasi),
                $material['lokasi'] ?? null,
                ($i->purchaseOrder->seller->nama ?? '–').' → '.($i->purchaseOrder->buyer->nama ?? '–'),
                $jadwal?->format('H.i').($jadwal ? ' WIB' : ''),
            ])->filter()->implode(' · '),
            'party' => $i->purchaseOrder->seller->nama ?? 'Inspeksi',
            'person' => false,
            'urgent' => $jadwal !== null && $jadwal->copy()->utc()->lte($endOfToday),
            'date' => $jadwal ? $this->support->dateBlock($jadwal, $today) : null,
            'date_caption' => $jadwal ? 'jadwal' : null,
            'url' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function documentGroup(int $userId): array
    {
        $docs = DB::table('document_verifications AS dv')
            ->leftJoin('purchase_orders AS po', 'po.id_purchase_order', '=', 'dv.purchase_orders_id_purchase_order')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->where('dv.users_id_user', $userId)
            ->where('dv.status', 'MENUNGGU');

        return [
            'key' => 'dokumen',
            'title' => 'Verifikasi dokumen',
            'count' => (clone $docs)->count(),
            'urgent' => 0,
            'reason' => ':n berkas menunggu diperiksa',
            'action' => null,
            'pending_page' => 'Halaman verifikasi dokumen segera hadir',
            'items' => (clone $docs)->orderBy('dv.id_document_verification')->limit(DashboardService::LIST_LIMIT)
                ->get(['dv.id_document_verification AS id', 'dv.purchase_orders_id_purchase_order AS po', 'dv.verifiable_type', 's.nama AS seller'])
                ->map(fn (object $d) => [
                    'id' => 'dokumen-'.$d->id,
                    'po' => (int) $d->po,
                    'title' => 'Berkas #'.$d->id.' · PO-'.$d->po,
                    'meta' => collect([$d->seller, match (class_basename((string) $d->verifiable_type)) {
                        'CompanyDocument' => 'Dokumen perusahaan',
                        'ShipmentDocument' => 'Dokumen pengiriman',
                        'InspectionResult' => 'Hasil inspeksi',
                        '' => null,
                        default => 'Berkas',
                    }])->filter()->implode(' · '),
                    'party' => $d->seller ?? 'Dokumen',
                    'person' => false,
                    'urgent' => false,
                    'date' => null,
                    'url' => null,
                ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function certificateGroup(Carbon $today, ?InspectorProfile $profile): ?array
    {
        if ($profile === null || $profile->berlaku_sampai === null || $profile->status() === InspectorStatus::AKTIF || ! $profile->status_aktif) {
            return null;
        }

        $days = $profile->daysUntilExpiry($today);
        $canRenew = Route::has('inspector.profile');

        return [
            'key' => 'sertifikat',
            'title' => 'Perbarui sertifikat',
            'count' => 1,
            'urgent' => $days !== null && $days <= 7 ? 1 : 0,
            'reason' => $days !== null && $days < 0 ? 'Sertifikat Anda sudah berakhir' : 'Sertifikat Anda berakhir ≤ 30 hari',
            'action' => $canRenew ? 'Perbarui' : null,
            'pending_page' => $canRenew ? null : 'Halaman profil kompetensi segera hadir',
            'items' => [[
                'id' => 'sertifikat-'.$profile->id_inspector,
                'po' => null,
                'title' => 'Sertifikat '.($profile->no_sertifikat ?: 'tanpa nomor'),
                'meta' => 'berakhir '.Format::date($profile->berlaku_sampai),
                'party' => 'Sertifikat',
                'person' => false,
                'urgent' => $days !== null && $days <= 7,
                'date' => $this->support->dateBlock(Carbon::parse($profile->berlaku_sampai), $today),
                'date_caption' => 'berakhir',
                'days_left' => max(0, (int) $days),
                'url' => $canRenew ? route('inspector.profile') : null,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function timeline(int $userId, Carbon $today, Carbon $now): array
    {
        $rows = DB::table('inspections AS i')
            ->join('purchase_orders AS po', 'po.id_purchase_order', '=', 'i.purchase_orders_id_purchase_order')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->leftJoin('companies AS b', 'b.id_company', '=', 'po.companies_id_buyer')
            ->leftJoin('rfq_contracts AS r', 'r.id_rfq_contract', '=', 'po.rfq_contracts_id_rfq_contract')
            ->leftJoin('listings AS l', 'l.id_listings', '=', 'r.listings_id_listings')
            ->leftJoin('categories AS c', 'c.id_categories', '=', 'l.categories_id_categories')
            ->where('i.users_id_user', $userId)
            ->where('i.status', '!=', 'DIBATALKAN')
            ->whereBetween('i.jadwal', [$today->copy()->utc(), $today->copy()->addDays(7)->utc()])
            ->orderBy('i.jadwal')
            ->get(['i.id_inspection AS id', 'i.jadwal', 'i.status', 'i.mode_verifikasi', 'i.alasan_mode', 'po.id_purchase_order AS po', 'po.volume_kg',
                's.nama AS seller', 's.alamat AS alamat', 's.kontak AS kontak', 'b.nama AS buyer', 'c.nama AS kategori', 'l.lokasi AS lokasi']);

        $entries = $rows->map(fn (object $r) => $this->mapTimelineRow($r))->groupBy('date');
        $week = $this->support->weekStrip($today, $entries->map->count()->all());

        return [
            'today' => $today->toDateString(),
            'now_minutes' => $now->hour * 60 + $now->minute,
            'now_label' => $now->format('H.i'),
            'week' => $week,
            'days' => collect($week)->mapWithKeys(fn ($d) => [$d['date'] => $entries[$d['date']] ?? collect()])->map(fn ($c) => collect($c)->values()->all())->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapTimelineRow(object $r): array
    {
        $at = Carbon::parse($r->jadwal)->timezone(InspectorProfile::TIMEZONE);

        return [
            'id' => (int) $r->id,
            'date' => $at->toDateString(),
            'time' => $at->format('H.i'),
            'minutes' => $at->hour * 60 + $at->minute,
            'title' => 'PO-'.$r->po.($r->kategori ? ' · '.$r->kategori : ''),
            'lokasi' => $r->lokasi ?: ($r->alamat ?: 'Lokasi belum tercatat'),
            'status' => StatusMap::label('inspections.status', $r->status),
            'done' => $r->status === 'SELESAI',
            'mode' => StatusMap::label('inspections.mode_verifikasi', $r->mode_verifikasi),
            'pihak' => ($r->seller ?? '–').' → '.($r->buyer ?? '–'),
            'muatan' => Format::kg($r->volume_kg),
            'alamat' => $r->alamat,
            'kontak' => $r->kontak,
            'catatan' => $r->alasan_mode,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function credential(InspectorProfile $profile, Carbon $today): array
    {
        $status = $profile->status($today);
        $days = $profile->daysUntilExpiry($today);
        [$label, $tone] = match (true) {
            ! $profile->status_aktif => ['Nonaktif', 'meta'],
            $days !== null && $days < 0 => ['Berakhir', 'error'],
            $status === InspectorStatus::SEGERA_BERAKHIR => ['Berakhir ≤ 30 hari', 'warning'],
            default => ['Aktif', 'success'],
        };

        return [
            'nomor' => $profile->no_sertifikat,
            'wilayah' => $profile->wilayah_tugas,
            'keahlian' => $profile->expertiseCategories()->pluck('nama')->all(),
            'label' => $label,
            'tone' => $tone,
            'days' => $days,
            'date' => $profile->berlaku_sampai ? $this->support->dateBlock(Carbon::parse($profile->berlaku_sampai), $today) : null,
            'url' => Route::has('inspector.profile') ? route('inspector.profile') : null,
        ];
    }
}
