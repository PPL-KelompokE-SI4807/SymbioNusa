<?php

namespace App\Services\Dashboard;

use App\Models\DemandRequest;
use App\Models\ImpactLog;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\RfqContract;
use App\Support\Format;
use App\Support\MaterialPhoto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Membangun data dasbor Buyer (Senja di Sawah).
 */
final class BuyerDashboardBuilder
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly DashboardSupport $support,
        private readonly OrderFlowBuilder $flowBuilder,
        private readonly OrderRunningBuilder $runningBuilder,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(int $companyId): array
    {
        $today = Carbon::now(self::TIMEZONE)->startOfDay();
        $flow = $this->flowBuilder->build($today, 'companies_id_buyer', $companyId);
        $byKey = collect([...$flow['stages'], ...$flow['exits']])->keyBy('key');
        $demandCategories = DemandRequest::where('companies_id_company', $companyId)
            ->where('status', 'TERBUKA')
            ->pluck('categories_id_categories')
            ->all();

        return [
            'flow' => $flow,
            'queue' => $this->queue($companyId, $today, $byKey['DITERIMA']),
            'shipments' => $this->shipments($companyId, $today),
            'running' => $this->runningBuilder->build(
                'companies_id_buyer',
                $companyId,
                $today,
                ['MENUNGGU_KONFIRMASI', 'DIKONFIRMASI', 'INSPEKSI', 'LOLOS_INSPEKSI', 'DIBAYAR'],
                'seller',
            ),
            'metrics' => $this->buildMetrics($companyId, $today, $byKey),
            'recommend' => $this->buildRecommendations($companyId, $demandCategories),
            'demand_count' => count($demandCategories),
        ];
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $byKey
     * @return array<string, mixed>
     */
    private function buildMetrics(int $companyId, Carbon $today, Collection $byKey): array
    {
        $sum = fn (array $keys, string $field) => (float) collect($keys)->sum(fn ($k) => $byKey[$k][$field] ?? 0);
        $activeStatuses = DashboardService::ACTIVE_ORDER_STATUSES;
        $invoices = $this->support->invoiceMetrics($companyId, 'buyer', $today);
        $impact = ImpactLog::whereHas('purchaseOrder', fn ($q) => $q->where('companies_id_buyer', $companyId))
            ->selectRaw('COALESCE(SUM(tonase_ton), 0) AS ton, COALESCE(SUM(hemat_buyer_rp), 0) AS hemat')
            ->first();

        return [
            'nilai_selesai' => $sum(['SELESAI'], 'nilai'),
            'order_selesai' => (int) ($byKey['SELESAI']['count'] ?? 0),
            'nilai_berjalan' => $sum($activeStatuses, 'nilai'),
            'ton_diterima' => (float) ($impact->ton ?? 0),
            'ton_berjalan' => $sum($activeStatuses, 'kg') / 1000,
            'tagihan_terbuka' => $invoices['issued'],
            'tagihan_dibayar' => $invoices['paid'],
            'tagihan_lewat' => $invoices['overdue'],
            'hemat' => (float) ($impact->hemat ?? 0),
        ];
    }

    /**
     * @param  list<int>  $demandCategories
     * @return array<string, mixed>
     */
    private function buildRecommendations(int $companyId, array $demandCategories): array
    {
        $recommend = Listing::with(['category', 'company'])
            ->where('status', 'PUBLISHED')
            ->where('companies_id_company', '!=', $companyId)
            ->where('stok_kg', '>', 0);
        $canRfq = Route::has('rfq.create');

        return [
            'by_demand' => $demandCategories !== [],
            'count' => (clone $recommend)->count(),
            'items' => (clone $recommend)
                ->when($demandCategories !== [], fn ($q) => $q->orderByRaw('categories_id_categories IN ('.implode(',', array_map('intval', $demandCategories)).') DESC'))
                ->orderByDesc('id_listings')->limit(3)->get()
                ->map(fn (Listing $l) => [
                    'id' => (int) $l->id_listings,
                    'judul' => $l->judul,
                    'kategori' => $l->category->nama ?? null,
                    'seller' => $l->company->nama ?? null,
                    'verified' => ($l->company->status_verifikasi ?? null) === 'TERVERIFIKASI',
                    'lokasi' => $l->lokasi,
                    'stok_kg' => (float) $l->stok_kg,
                    'volume_kg' => (float) $l->volume_kg,
                    'harga_per_kg' => (float) $l->harga_per_kg,
                    'terjual' => (float) $l->volume_kg > 0 ? max(0, ((float) $l->volume_kg - (float) $l->stok_kg) / (float) $l->volume_kg) : 0.0,
                    'photo' => MaterialPhoto::forCategory($l->category->nama ?? $l->judul),
                    'match' => in_array($l->categories_id_categories, $demandCategories, true),
                    'url' => $canRfq ? route('rfq.create', ['listing_id' => $l->id_listings]) : null,
                ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $received
     * @return array{groups: list<array<string, mixed>>}
     */
    private function queue(int $companyId, Carbon $today, array $received): array
    {
        $soon = $today->copy()->addDay()->endOfDay();
        $groups = [
            $this->invoiceGroup($companyId, $today, $soon),
            $this->offerGroup($companyId, $today, $soon),
            $this->receiptGroup($received),
        ];

        return ['groups' => array_values(array_filter($groups, fn (array $g) => $g['count'] > 0))];
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceGroup(int $companyId, Carbon $today, Carbon $soon): array
    {
        $open = Invoice::with('purchaseOrder.seller')
            ->whereHas('purchaseOrder', fn ($q) => $q->where('companies_id_buyer', $companyId))
            ->where('status', 'TERBIT');
        $canPay = Route::has('buyer.invoices.pay');

        return [
            'key' => 'bayar',
            'title' => 'Bayar tagihan',
            'count' => (clone $open)->count(),
            'urgent' => (clone $open)->whereNotNull('jatuh_tempo')->where('jatuh_tempo', '<=', $soon->toDateString())->count(),
            'reason' => ':n invoice menunggu pembayaran Anda',
            'action' => $canPay ? 'Bayar' : null,
            'pending_page' => $canPay ? null : 'Halaman pembayaran segera hadir',
            'items' => (clone $open)->orderByRaw('jatuh_tempo IS NULL, jatuh_tempo')->limit(DashboardService::LIST_LIMIT)->get()
                ->map(fn (Invoice $inv) => $this->mapInvoiceItem($inv, $today, $soon, $canPay))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapInvoiceItem(Invoice $inv, Carbon $today, Carbon $soon, bool $canPay): array
    {
        $due = $inv->jatuh_tempo ? Carbon::parse($inv->jatuh_tempo) : null;

        return [
            'id' => 'bayar-'.$inv->id_invoice,
            'po' => (int) $inv->purchase_orders_id_purchase_order,
            'title' => $inv->nomor.' · '.Format::rupiahShort($inv->total),
            'meta' => ($inv->purchaseOrder->seller->nama ?? '–').' · PO-'.$inv->purchase_orders_id_purchase_order,
            'party' => $inv->purchaseOrder->seller->nama ?? 'Invoice',
            'person' => false,
            'urgent' => $due !== null && $due->lte($soon),
            'date' => $due ? $this->support->dateBlock($due, $today) : null,
            'date_caption' => $due ? 'jatuh tempo' : null,
            'url' => $canPay ? route('buyer.invoices.pay', $inv->id_invoice) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function offerGroup(int $companyId, Carbon $today, Carbon $soon): array
    {
        $offers = RfqContract::with(['listing.company', 'listing.category'])
            ->where('companies_id_company', $companyId)
            ->where('status', 'NEGOSIASI');
        $canReply = Route::has('rfq.show');

        return [
            'key' => 'rfq',
            'title' => 'Tanggapi penawaran',
            'count' => (clone $offers)->count(),
            'urgent' => (clone $offers)->whereNotNull('tenggat')->where('tenggat', '<=', $soon)->count(),
            'reason' => ':n RFQ dibalas Seller, menunggu tanggapan Anda',
            'action' => $canReply ? 'Tanggapi' : null,
            'pending_page' => $canReply ? null : 'Halaman RFQ segera hadir',
            'items' => (clone $offers)->orderByRaw('tenggat IS NULL, tenggat')->limit(DashboardService::LIST_LIMIT)->get()
                ->map(fn (RfqContract $rfq) => $this->mapOfferItem($rfq, $today, $soon, $canReply))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapOfferItem(RfqContract $rfq, Carbon $today, Carbon $soon, bool $canReply): array
    {
        $due = $rfq->tenggat ? Carbon::parse($rfq->tenggat)->timezone(self::TIMEZONE) : null;

        return [
            'id' => 'rfq-'.$rfq->id_rfq_contract,
            'po' => null,
            'title' => 'RFQ-'.$rfq->id_rfq_contract.' · '.($rfq->listing->category->nama ?? $rfq->listing->judul ?? 'Listing'),
            'meta' => ($rfq->listing->company->nama ?? '–').($rfq->volume_kg_disepakati ? ' · '.Format::kg($rfq->volume_kg_disepakati) : '').($rfq->harga_disepakati ? ' · '.Format::rupiah($rfq->harga_disepakati).'/kg' : ''),
            'party' => $rfq->listing->company->nama ?? 'RFQ',
            'person' => false,
            'urgent' => $due !== null && $due->lte($soon),
            'date' => $due ? $this->support->dateBlock($due, $today) : null,
            'date_caption' => $due ? 'tenggat' : null,
            'url' => $canReply ? route('rfq.show', $rfq->id_rfq_contract) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $received
     * @return array<string, mixed>
     */
    private function receiptGroup(array $received): array
    {
        return [
            'key' => 'terima',
            'title' => 'Konfirmasi penerimaan',
            'count' => $received['count'],
            'urgent' => 0,
            'reason' => ':n order sudah diterima, menunggu konfirmasi Anda',
            'action' => null,
            'pending_page' => 'Halaman konfirmasi penerimaan segera hadir',
            'items' => $this->support->orderQueueItems($received['orders'], 'terima', 'seller'),
        ];
    }

    /**
     * @return array{count: int, items: list<array<string, mixed>>}
     */
    private function shipments(int $companyId, Carbon $today): array
    {
        $base = DB::table('shipments_manifests AS sm')
            ->join('purchase_orders AS po', 'po.id_purchase_order', '=', 'sm.purchase_orders_id_purchase_order')
            ->leftJoin('companies AS s', 's.id_company', '=', 'po.companies_id_seller')
            ->leftJoin('goods_receipts AS gr', 'gr.shipments_manifests_id_shipment_manifest', '=', 'sm.id_shipment_manifest')
            ->where('po.companies_id_buyer', $companyId)
            ->whereIn('sm.status', ['DRAF', 'DALAM_PERJALANAN', 'TIBA'])
            ->whereNotIn('po.status', ['SELESAI', 'DIBATALKAN', 'DITOLAK']);

        $rows = (clone $base)->orderByRaw('sm.jadwal IS NULL, sm.jadwal')->limit(DashboardService::LIST_LIMIT)
            ->get(['sm.id_shipment_manifest AS id', 'sm.status', 'sm.jadwal', 'sm.rute', 'sm.armada', 'sm.plat', 'sm.berat_dikirim_kg',
                'po.id_purchase_order AS po', 'po.volume_kg', 'po.jarak_km', 's.nama AS seller', 'gr.waktu AS tiba']);
        $materials = $this->support->orderMaterials($rows->pluck('po')->map(fn ($id) => (int) $id)->all());

        return [
            'count' => (clone $base)->count(),
            'items' => $rows->map(fn (object $r) => $this->mapShipmentRow($r, $materials, $today))->all(),
        ];
    }

    /**
     * @param  array<int, array{nama: ?string, lokasi: ?string, photo: ?string}>  $materials
     * @return array<string, mixed>
     */
    private function mapShipmentRow(object $r, array $materials, Carbon $today): array
    {
        $jadwal = $r->jadwal ? Carbon::parse($r->jadwal)->timezone(self::TIMEZONE) : null;
        $tiba = $r->tiba ? Carbon::parse($r->tiba)->timezone(self::TIMEZONE) : null;
        $stage = $this->shipmentStage($r->status, $tiba);
        [$from, $to] = array_pad(array_map('trim', explode('→', (string) $r->rute)), 2, null);
        $material = $materials[(int) $r->po] ?? null;
        $stamp = fn (?Carbon $t) => $t ? Format::date($t).', '.$t->format('H.i').' WIB' : null;

        return [
            'id' => (int) $r->id,
            'po' => (int) $r->po,
            'title' => 'PO-'.$r->po.($material['nama'] ?? null ? ' · '.$material['nama'] : ''),
            'seller' => $r->seller,
            'from' => $from ?: ($material['lokasi'] ?? 'Lokasi Seller'),
            'to' => $to ?: 'Gudang Anda',
            'armada' => $r->armada,
            'plat' => $r->plat,
            'muatan' => (float) $r->berat_dikirim_kg > 0 ? Format::kg($r->berat_dikirim_kg) : Format::kg($r->volume_kg).' (dipesan)',
            'jarak' => $r->jarak_km !== null ? Format::number($r->jarak_km).' km' : null,
            'progress' => [0, 0.5, 1][$stage],
            'stage' => $stage,
            'status' => ['Dijadwalkan', 'Dalam Perjalanan', 'Tiba'][$stage],
            'date' => $jadwal ? $this->support->dateBlock($jadwal, $today) : null,
            'milestones' => [
                ['label' => 'Dijadwalkan', 'time' => $stamp($jadwal)],
                ['label' => 'Dalam perjalanan', 'time' => null],
                ['label' => 'Tiba', 'time' => $stamp($tiba)],
            ],
        ];
    }

    private function shipmentStage(?string $status, ?Carbon $arrival): int
    {
        return match (true) {
            $status === 'TIBA' || $arrival !== null => 2,
            $status === 'DALAM_PERJALANAN' => 1,
            default => 0,
        };
    }
}
