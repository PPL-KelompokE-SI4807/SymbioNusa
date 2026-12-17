<?php

namespace App\Models\Concerns;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait HasPurchaseOrderInvoices
{
    /**
     * @return HasOne<OrderStatusHistory, $this>
     */
    public function invoiceIssuance(): HasOne
    {
        return $this->hasOne(OrderStatusHistory::class, 'purchase_orders_id_purchase_order', 'id_purchase_order')
            ->ofMany(['id_order_status_history' => 'min'], fn ($query) => $query->where('ke', OrderStatus::INVOICED->value));
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'purchase_orders_id_purchase_order', 'id_purchase_order');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'purchase_orders_id_purchase_order', 'id_purchase_order');
    }
}
