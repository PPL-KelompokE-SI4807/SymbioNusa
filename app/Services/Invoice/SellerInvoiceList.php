<?php

namespace App\Services\Invoice;

use App\Enums\InvoiceStatus;
use App\Models\Company;
use App\Models\Invoice;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SellerInvoiceList
{
    /** @return LengthAwarePaginator<int, Invoice> */
    public function paginate(int $seller, ?string $search, ?string $status, ?int $buyer, ?string $period): LengthAwarePaginator
    {
        $query = $this->forSeller($seller)
            ->with(['purchaseOrder.buyer', 'purchaseOrder.invoiceIssuance']);

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $invoices) use ($search): void {
                $invoices->whereLike('nomor', '%'.addcslashes($search, '\\%_').'%');

                if (preg_match('/\A(?:PO-)?0*([1-9][0-9]{0,9})\z/i', $search, $matches) === 1) {
                    $invoices->orWhere('purchase_orders_id_purchase_order', (int) $matches[1]);
                }
            });
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($buyer !== null) {
            $query->whereHas('purchaseOrder', fn ($po) => $po->where('companies_id_buyer', $buyer));
        }

        if ($period !== null) {
            $start = CarbonImmutable::parse($period.'-01', 'Asia/Jakarta');
            $end = $start->addMonth();
            $query->whereHas('purchaseOrder.invoiceIssuance', fn ($history) => $history
                ->where('waktu', '>=', $start->setTimezone(config('app.timezone')))
                ->where('waktu', '<', $end->setTimezone(config('app.timezone'))));
        }

        return $query->orderByDesc('id_invoice')->paginate(20)->withQueryString();
    }

    /**
     * @return array<string, array{count: int, total: string}>
     */
    public function aging(int $seller, CarbonInterface $today): array
    {
        $buckets = [
            'upcoming' => ['count' => 0, 'total' => '0.00'],
            'late_short' => ['count' => 0, 'total' => '0.00'],
            'late_long' => ['count' => 0, 'total' => '0.00'],
            'paid' => ['count' => 0, 'total' => '0.00'],
            'unpaid' => ['count' => 0, 'total' => '0.00'],
        ];

        $groups = $this->forSeller($seller)
            ->whereIn('status', [InvoiceStatus::TERBIT->value, InvoiceStatus::DIBAYAR->value])
            ->toBase()
            ->selectRaw(
                "CASE
                    WHEN status = ? THEN 'paid'
                    WHEN jatuh_tempo IS NULL THEN 'undated'
                    WHEN jatuh_tempo >= ? THEN 'upcoming'
                    WHEN jatuh_tempo >= ? THEN 'late_short'
                    ELSE 'late_long'
                 END AS age_bucket, COUNT(*) AS invoice_count, SUM(total) AS invoice_total",
                [InvoiceStatus::DIBAYAR->value, $today->toDateString(), $today->copy()->subDays(3)->toDateString()],
            )
            ->groupBy('age_bucket')
            ->get();

        foreach ($groups as $group) {
            $bucket = (string) $group->age_bucket;
            $count = (int) $group->invoice_count;
            $total = (string) $group->invoice_total;

            if ($bucket !== 'undated') {
                $buckets[$bucket] = ['count' => $count, 'total' => $total];
            }

            if ($bucket === 'paid') {
                continue;
            }

            $buckets['unpaid']['count'] += $count;
            $buckets['unpaid']['total'] = (string) BigDecimal::of($buckets['unpaid']['total'])->plus($total);
        }

        return $buckets;
    }

    /** @return Builder<Invoice> */
    private function forSeller(int $seller): Builder
    {
        return Invoice::query()->whereHas('purchaseOrder', fn ($po) => $po->where('companies_id_seller', $seller));
    }

    /** @return Collection<int, Company> */
    public function buyers(int $seller): Collection
    {
        return Company::query()
            ->whereHas('purchaseOrdersAsBuyer', fn ($po) => $po
                ->where('companies_id_seller', $seller)
                ->has('invoice'))
            ->orderBy('nama')
            ->get();
    }
}
