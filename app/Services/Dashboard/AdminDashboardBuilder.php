<?php

namespace App\Services\Dashboard;

use App\Models\Company;
use App\Models\Dispute;
use App\Models\ImpactLog;
use App\Models\Inspection;
use App\Models\PurchaseOrder;
use App\Support\Format;
use App\Support\StatusMap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Membangun data dasbor Admin (Senja di Sawah + varian Kaca).
 */
final class AdminDashboardBuilder
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly DashboardSupport $support,
        private readonly OrderFlowBuilder $flowBuilder,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $today = Carbon::today();
        $inspectors = DB::table('inspector_profiles')->selectRaw(
            'COUNT(*) AS total, SUM(CASE WHEN status_aktif = 1 AND (berlaku_sampai IS NULL OR berlaku_sampai >= ?) THEN 1 ELSE 0 END) AS aktif',
            [$today->toDateString()]
        )->first();
        $impact = ImpactLog::query()->selectRaw(
            'COALESCE(SUM(tonase_ton), 0) AS tonase, COALESCE(SUM(hemat_seller_rp), 0) AS seller, COALESCE(SUM(hemat_buyer_rp), 0) AS buyer, COALESCE(SUM(co2e_net_kg), 0) AS co2e, COALESCE(SUM(co2e_dihindari_kg), 0) AS co2e_avoided, COALESCE(SUM(co2e_angkutan_kg), 0) AS co2e_transport, COUNT(*) AS orders'
        )->first();
        $activeKg = (float) PurchaseOrder::whereIn('status', DashboardService::ACTIVE_ORDER_STATUSES)->sum('volume_kg');

        $data = [
            'flow' => $this->flowBuilder->build($today),
            'queue' => $this->queue($today),
            'running' => $this->running(),
            'metrics' => [
                'tonase' => (float) ($impact->tonase ?? 0),
                'orders_selesai' => (int) ($impact->orders ?? 0),
                'hemat_seller' => (float) ($impact->seller ?? 0),
                'hemat_buyer' => (float) ($impact->buyer ?? 0),
                'co2e_kg' => (float) ($impact->co2e ?? 0),
                'co2e_dihindari_kg' => (float) ($impact->co2e_avoided ?? 0),
                'co2e_angkutan_kg' => (float) ($impact->co2e_transport ?? 0),
                'aktif_ton' => $activeKg / 1000,
                'inspector_aktif' => (int) ($inspectors->aktif ?? 0),
                'inspector_total' => (int) ($inspectors->total ?? 0),
            ],
            'materials' => $this->flowBuilder->materialComposition(),
        ];

        $data['kaca'] = (new AdminKaca)->build($data);

        return $data;
    }

    /**
     * @return array{groups: list<array<string, mixed>>}
     */
    private function queue(Carbon $today): array
    {
        $groups = [
            $this->disputeGroup(),
            $this->certificateGroup($today),
            $this->assignmentGroup(),
            $this->verificationGroup(),
        ];

        return ['groups' => array_values(array_filter($groups, fn (array $g) => $g['count'] > 0))];
    }

    /**
     * @return array<string, mixed>
     */
    private function disputeGroup(): array
    {
        $disputes = Dispute::with('company')->where('status', 'DIBUKA');
        $count = (clone $disputes)->count();

        return [
            'key' => 'sengketa',
            'title' => 'Putuskan sengketa',
            'count' => $count,
            'urgent' => $count,
            'reason' => ':n sengketa menunggu putusan',
            'action' => null,
            'pending_page' => 'Halaman putusan sengketa segera hadir',
            'items' => (clone $disputes)->orderBy('id_dispute')->limit(DashboardService::LIST_LIMIT)->get()->map(fn (Dispute $d) => [
                'id' => 'sengketa-'.$d->id_dispute,
                'po' => (int) $d->purchase_orders_id_purchase_order,
                'title' => 'Sengketa #'.$d->id_dispute.' · PO-'.$d->purchase_orders_id_purchase_order,
                'meta' => StatusMap::label('disputes.jenis', $d->jenis).' · pelapor '.($d->company->nama ?? '–'),
                'party' => $d->company->nama ?? 'Sengketa',
                'person' => false,
                'urgent' => true,
                'date' => null,
                'url' => null,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function certificateGroup(Carbon $today): array
    {
        $certs = DB::table('inspector_profiles')
            ->join('users', 'users.id_user', '=', 'inspector_profiles.id_user')
            ->where('inspector_profiles.status_aktif', 1)
            ->whereBetween('inspector_profiles.berlaku_sampai', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()]);
        $renew = Route::has('admin.inspectors.renew.form');

        return [
            'key' => 'sertifikat',
            'title' => 'Perpanjang sertifikat Inspector',
            'count' => (clone $certs)->count(),
            'urgent' => (clone $certs)->where('inspector_profiles.berlaku_sampai', '<=', $today->copy()->addDays(7)->toDateString())->count(),
            'reason' => ':n sertifikat berakhir ≤ 30 hari',
            'action' => $renew ? 'Perpanjang' : null,
            'pending_page' => $renew ? null : 'Halaman perpanjangan segera hadir',
            'items' => (clone $certs)->orderBy('inspector_profiles.berlaku_sampai')->limit(DashboardService::LIST_LIMIT)
                ->get(['users.nama', 'inspector_profiles.id_inspector', 'inspector_profiles.berlaku_sampai', 'inspector_profiles.no_sertifikat'])
                ->map(fn (object $cert) => $this->mapCertificateItem($cert, $today, $renew))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCertificateItem(object $cert, Carbon $today, bool $renew): array
    {
        $until = Carbon::parse($cert->berlaku_sampai);

        return [
            'id' => 'sertifikat-'.$cert->id_inspector,
            'po' => null,
            'title' => $cert->nama,
            'meta' => 'Sertifikat '.($cert->no_sertifikat ?: 'tanpa nomor').' · berakhir '.Format::date($until),
            'party' => $cert->nama,
            'person' => true,
            'urgent' => $until->lte($today->copy()->addDays(7)),
            'date' => $this->support->dateBlock($until, $today),
            'date_caption' => 'berakhir',
            'days_left' => (int) $today->copy()->startOfDay()->diffInDays($until->copy()->startOfDay()),
            'url' => $renew ? route('admin.inspectors.renew.form', $cert->id_inspector) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentGroup(): array
    {
        $unassigned = PurchaseOrder::with(['seller', 'buyer'])
            ->where('status', 'DIKONFIRMASI')
            ->whereDoesntHave('inspections', fn ($q) => $q->whereIn('status', ['DITUGASKAN', 'DIPROSES', 'SELESAI']));

        return [
            'key' => 'penugasan',
            'title' => 'Tetapkan Inspector',
            'count' => (clone $unassigned)->count(),
            'urgent' => 0,
            'reason' => ':n order dikonfirmasi belum punya Inspector',
            'action' => null,
            'pending_page' => 'Halaman penugasan inspeksi segera hadir',
            'items' => (clone $unassigned)->orderBy('id_purchase_order')->limit(DashboardService::LIST_LIMIT)->get()->map(fn (PurchaseOrder $o) => [
                'id' => 'penugasan-'.$o->id_purchase_order,
                'po' => (int) $o->id_purchase_order,
                'title' => 'PO-'.$o->id_purchase_order,
                'meta' => ($o->seller->nama ?? '–').' → '.($o->buyer->nama ?? '–').' · '.Format::kg($o->volume_kg).' · '.Format::rupiahShort((float) $o->volume_kg * (float) $o->harga_per_kg),
                'party' => $o->seller->nama ?? 'PO',
                'person' => false,
                'urgent' => false,
                'date' => null,
                'url' => null,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function verificationGroup(): array
    {
        $pending = Company::where('status_verifikasi', 'PENDING');
        $review = Route::has('admin.companies.show');

        return [
            'key' => 'verifikasi',
            'title' => 'Verifikasi mitra',
            'count' => (clone $pending)->count(),
            'urgent' => 0,
            'reason' => ':n perusahaan menunggu verifikasi',
            'action' => $review ? 'Tinjau' : null,
            'pending_page' => $review ? null : 'Halaman verifikasi segera hadir',
            'items' => (clone $pending)->orderBy('id_company')->limit(DashboardService::LIST_LIMIT)->get()->map(fn (Company $c) => [
                'id' => 'verifikasi-'.$c->id_company,
                'po' => null,
                'title' => $c->nama,
                'meta' => ucfirst(strtolower((string) $c->tipe)).' · NIB '.($c->nib ?? '–'),
                'party' => $c->nama,
                'person' => false,
                'urgent' => false,
                'date' => null,
                'url' => $review ? route('admin.companies.show', $c->id_company) : null,
            ])->all(),
        ];
    }

    /**
     * @return array{count: int, week: list<array<string, mixed>>, items: list<array<string, mixed>>}
     */
    private function running(): array
    {
        $today = Carbon::now(self::TIMEZONE)->startOfDay();
        $inspections = Inspection::with(['purchaseOrder.seller', 'purchaseOrder.buyer', 'inspector'])
            ->whereIn('status', ['DITUGASKAN', 'DIPROSES']);
        $shipments = DB::table('shipments_manifests AS sm')
            ->leftJoin('purchase_orders AS po', 'po.id_purchase_order', '=', 'sm.purchase_orders_id_purchase_order')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->leftJoin('companies AS b', 'b.id_company', '=', 'po.companies_id_buyer')
            ->where('sm.status', 'DALAM_PERJALANAN');

        $count = (clone $inspections)->count() + (clone $shipments)->count();
        $items = $this->runningInspections($inspections, $today)
            ->concat($this->runningShipments($shipments, $today));

        $dates = (clone $inspections)->whereNotNull('jadwal')->pluck('jadwal')
            ->concat((clone $shipments)->whereNotNull('sm.jadwal')->pluck('sm.jadwal'))
            ->map(fn ($j) => Carbon::parse($j)->timezone(self::TIMEZONE)->toDateString())
            ->countBy();

        return [
            'count' => $count,
            'week' => $this->support->weekStrip($today, $dates->all()),
            'items' => $items->sortBy('sort')->values()->map(fn (array $i) => collect($i)->except('sort')->all())->all(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function runningInspections($inspections, Carbon $today): Collection
    {
        $materials = $this->support->orderMaterials((clone $inspections)->pluck('purchase_orders_id_purchase_order')->all());

        return (clone $inspections)->orderByRaw('jadwal IS NULL, jadwal')->limit(DashboardService::LIST_LIMIT)->get()
            ->map(function (Inspection $i) use ($materials, $today) {
                $material = $materials[$i->purchase_orders_id_purchase_order] ?? null;
                $jadwal = $i->jadwal ? Carbon::parse($i->jadwal)->timezone(self::TIMEZONE) : null;

                return [
                    'id' => 'inspeksi-'.$i->id_inspection,
                    'sort' => $jadwal->timestamp ?? PHP_INT_MAX,
                    'kind' => 'Inspeksi',
                    'title' => 'Inspeksi PO-'.$i->purchase_orders_id_purchase_order.($material['nama'] ?? null ? ' · '.$material['nama'] : ''),
                    'meta' => collect([
                        $i->inspector->nama ?? null,
                        StatusMap::label('inspections.mode_verifikasi', $i->mode_verifikasi),
                        $material['lokasi'] ?? null,
                    ])->filter()->implode(' · '),
                    'status' => StatusMap::label('inspections.status', $i->status),
                    'step' => $this->support->flowStep($i->purchaseOrder->status),
                    'step_label' => StatusMap::label('purchase_orders.status', $i->purchaseOrder->status),
                    'time' => $jadwal?->format('H.i'),
                    'date' => $jadwal ? $this->support->dateBlock($jadwal, $today) : null,
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function runningShipments($shipments, Carbon $today): Collection
    {
        return (clone $shipments)->orderByRaw('sm.jadwal IS NULL, sm.jadwal')->limit(DashboardService::LIST_LIMIT)
            ->get(['sm.id_shipment_manifest', 'sm.jadwal', 'sm.rute', 'sm.armada', 'sm.berat_dikirim_kg', 'po.id_purchase_order', 'po.status AS po_status', 's.nama AS seller', 'b.nama AS buyer'])
            ->map(function ($sm) use ($today) {
                $jadwal = $sm->jadwal ? Carbon::parse($sm->jadwal)->timezone(self::TIMEZONE) : null;

                return [
                    'id' => 'kirim-'.$sm->id_shipment_manifest,
                    'sort' => $jadwal->timestamp ?? PHP_INT_MAX,
                    'kind' => 'Pengiriman',
                    'title' => 'Pengiriman PO-'.$sm->id_purchase_order,
                    'meta' => collect([($sm->seller ?? '–').' → '.($sm->buyer ?? '–'), $sm->rute, Format::kg($sm->berat_dikirim_kg)])->filter()->implode(' · '),
                    'status' => 'Dalam Perjalanan',
                    'step' => $this->support->flowStep($sm->po_status),
                    'step_label' => $sm->po_status ? StatusMap::label('purchase_orders.status', $sm->po_status) : null,
                    'time' => $jadwal?->format('H.i'),
                    'date' => $jadwal ? $this->support->dateBlock($jadwal, $today) : null,
                ];
            });
    }
}
