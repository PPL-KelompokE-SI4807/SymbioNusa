<?php

namespace App\Services\Dashboard;

use App\Models\DemandRequest;
use App\Models\ImpactLog;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\RfqContract;
use App\Support\Format;
use App\Support\MaterialPhoto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Membangun data dasbor Seller (Senja di Sawah).
 */
final class SellerDashboardBuilder
{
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
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $flow = $this->flowBuilder->build($today, 'companies_id_seller', $companyId);
        $byKey = collect([...$flow['stages'], ...$flow['exits']])->keyBy('key');
        $activeStatuses = array_values(array_diff(DashboardService::ACTIVE_ORDER_STATUSES, ['MENUNGGU_KONFIRMASI']));

        $published = Listing::with('category')->where('companies_id_company', $companyId)->where('status', 'PUBLISHED');
        $negotiations = RfqContract::with(['company', 'listing.category'])
            ->where('status', 'NEGOSIASI')
            ->whereHas('listing', fn ($q) => $q->where('companies_id_company', $companyId));

        return [
            'flow' => $flow,
            'queue' => $this->queue($companyId, $today, $byKey['MENUNGGU_KONFIRMASI']),
            'running' => $this->runningBuilder->build('companies_id_seller', $companyId, $today, $activeStatuses, 'buyer', $negotiations),
            'metrics' => $this->buildMetrics($companyId, $today, $byKey, $activeStatuses, $published),
            'listings' => $this->buildListings($published),
            'demands' => DemandRequest::with(['category', 'company'])
                ->where('status', 'TERBUKA')
                ->where('companies_id_company', '!=', $companyId)
                ->orderByDesc('id_demand_request')->limit(3)->get(),
            'demands_count' => DemandRequest::where('status', 'TERBUKA')->where('companies_id_company', '!=', $companyId)->count(),
        ];
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $byKey
     * @param  list<string>  $activeStatuses
     * @return array<string, mixed>
     */
    private function buildMetrics(int $companyId, Carbon $today, Collection $byKey, array $activeStatuses, $published): array
    {
        $sum = fn (array $keys, string $field) => (float) collect($keys)->sum(fn ($k) => $byKey[$k][$field] ?? 0);
        $invoices = $this->support->invoiceMetrics($companyId, 'seller', $today);
        $stokKg = (float) (clone $published)->sum('stok_kg');
        $volumeKg = (float) (clone $published)->sum('volume_kg');

        return [
            'nilai_selesai' => $sum(['SELESAI'], 'nilai'),
            'order_selesai' => (int) ($byKey['SELESAI']['count'] ?? 0),
            'nilai_berjalan' => $sum($activeStatuses, 'nilai'),
            'ton_terdaur' => (float) ImpactLog::whereHas('purchaseOrder', fn ($q) => $q->where('companies_id_seller', $companyId))->sum('tonase_ton'),
            'ton_berjalan' => $sum($activeStatuses, 'kg') / 1000,
            'invoice_belum' => $invoices['issued'],
            'invoice_dibayar' => $invoices['paid'],
            'invoice_lewat' => $invoices['overdue'],
            'stok_ton' => $stokKg / 1000,
            'terjual_ton' => max(0, $volumeKg - $stokKg) / 1000,
            'listing_aktif' => (clone $published)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildListings($published): array
    {
        return [
            'count' => (clone $published)->count(),
            'items' => (clone $published)->orderByDesc('id_listings')->limit(6)->get()->map(fn (Listing $l) => [
                'id' => (int) $l->id_listings,
                'judul' => $l->judul,
                'kategori' => $l->category->nama ?? null,
                'lokasi' => $l->lokasi,
                'stok_kg' => (float) $l->stok_kg,
                'volume_kg' => (float) $l->volume_kg,
                'harga_per_kg' => (float) $l->harga_per_kg,
                'terjual' => (float) $l->volume_kg > 0 ? max(0, ((float) $l->volume_kg - (float) $l->stok_kg) / (float) $l->volume_kg) : 0.0,
                'photo' => MaterialPhoto::forCategory($l->category->nama ?? $l->judul),
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $waiting
     * @return array{groups: list<array<string, mixed>>}
     */
    private function queue(int $companyId, Carbon $today, array $waiting): array
    {
        $groups = [
            $this->confirmationGroup($waiting),
            $this->rfqGroup($companyId, $today),
            $this->paymentProofGroup($companyId, $today),
        ];

        return ['groups' => array_values(array_filter($groups, fn (array $g) => $g['count'] > 0))];
    }

    /**
     * @param  array<string, mixed>  $waiting
     * @return array<string, mixed>
     */
    private function confirmationGroup(array $waiting): array
    {
        return [
            'key' => 'konfirmasi',
            'title' => 'Konfirmasi order masuk',
            'count' => $waiting['count'],
            'urgent' => 0,
            'reason' => ':n order menunggu konfirmasi Anda',
            'action' => null,
            'pending_page' => 'Halaman konfirmasi PO segera hadir',
            'items' => $this->support->orderQueueItems($waiting['orders'], 'konfirmasi', 'buyer'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rfqGroup(int $companyId, Carbon $today): array
    {
        $rfqs = RfqContract::with(['company', 'listing.category'])
            ->where('status', 'TERBUKA')
            ->whereHas('listing', fn ($q) => $q->where('companies_id_company', $companyId));
        $soon = $today->copy()->addDay()->endOfDay();
        $canReply = Route::has('rfq.show');

        return [
            'key' => 'rfq',
            'title' => 'Balas RFQ',
            'count' => (clone $rfqs)->count(),
            'urgent' => (clone $rfqs)->whereNotNull('tenggat')->where('tenggat', '<=', $soon)->count(),
            'reason' => ':n permintaan penawaran menunggu balasan',
            'action' => $canReply ? 'Balas' : null,
            'pending_page' => $canReply ? null : 'Halaman RFQ segera hadir',
            'items' => (clone $rfqs)->orderByRaw('tenggat IS NULL, tenggat')->limit(DashboardService::LIST_LIMIT)->get()
                ->map(fn (RfqContract $rfq) => $this->mapRfqItem($rfq, $today, $soon, $canReply))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRfqItem(RfqContract $rfq, Carbon $today, Carbon $soon, bool $canReply): array
    {
        $due = $rfq->tenggat ? Carbon::parse($rfq->tenggat)->timezone('Asia/Jakarta') : null;

        return [
            'id' => 'rfq-'.$rfq->id_rfq_contract,
            'po' => null,
            'title' => 'RFQ-'.$rfq->id_rfq_contract.' · '.($rfq->listing->category->nama ?? $rfq->listing->judul ?? 'Listing'),
            'meta' => ($rfq->company->nama ?? '–').($rfq->volume_kg_disepakati ? ' · '.Format::kg($rfq->volume_kg_disepakati) : '').($due ? ' · tenggat '.$due->format('H.i').' WIB' : ''),
            'party' => $rfq->company->nama ?? 'RFQ',
            'person' => false,
            'urgent' => $due !== null && $due->lte($soon),
            'date' => $due ? $this->support->dateBlock($due, $today) : null,
            'date_caption' => 'tenggat',
            'url' => $canReply ? route('rfq.show', $rfq->id_rfq_contract) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentProofGroup(int $companyId, Carbon $today): array
    {
        $proofs = Payment::with('invoice.purchaseOrder.buyer')
            ->where('status_verifikasi', 'MENUNGGU')
            ->whereHas('invoice.purchaseOrder', fn ($q) => $q->where('companies_id_seller', $companyId));
        $canVerify = Route::has('seller.payments.verify');

        return [
            'key' => 'bukti',
            'title' => 'Periksa bukti bayar',
            'count' => (clone $proofs)->count(),
            'urgent' => 0,
            'reason' => ':n bukti transfer menunggu diperiksa',
            'action' => $canVerify ? 'Periksa' : null,
            'pending_page' => $canVerify ? null : 'Halaman verifikasi pembayaran segera hadir',
            'items' => (clone $proofs)->orderBy('id_payment')->limit(DashboardService::LIST_LIMIT)->get()->map(fn (Payment $pay) => [
                'id' => 'bukti-'.$pay->id_payment,
                'po' => $pay->invoice->purchase_orders_id_purchase_order ?? null,
                'title' => ($pay->invoice->nomor ?? 'Invoice').' · '.Format::rupiahShort($pay->nominal),
                'meta' => ($pay->invoice->purchaseOrder->buyer->nama ?? '–').($pay->rekening_asal ? ' · dari '.$pay->rekening_asal : ''),
                'party' => $pay->invoice->purchaseOrder->buyer->nama ?? 'Pembayaran',
                'person' => false,
                'urgent' => false,
                'date' => $pay->tgl_transfer ? ['overdue' => false] + $this->support->dateBlock(Carbon::parse($pay->tgl_transfer), $today) : null,
                'date_caption' => 'ditransfer',
                'url' => $canVerify ? route('seller.payments.verify', $pay->id_payment) : null,
            ])->all(),
        ];
    }
}
