<?php

namespace App\Services\Invoice;

use App\Models\Company;
use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SellerInvoiceList
{
    /** @return LengthAwarePaginator<int, Invoice> */
    public function paginate(int $seller, ?string $search, ?string $status, ?int $buyer, ?string $period): LengthAwarePaginator
    {
        $query = Invoice::query()
            ->whereHas('purchaseOrder', fn ($po) => $po->where('companies_id_seller', $seller))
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
