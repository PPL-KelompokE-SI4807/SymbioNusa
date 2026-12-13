<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Models\PurchaseOrder;
use App\Services\Impact\OrderImpactRecorder;

class PurchaseOrderImpactObserver
{
    public function __construct(private readonly OrderImpactRecorder $recorder) {}

    public function updated(PurchaseOrder $order): void
    {
        if ($order->wasChanged('status') && $order->status === OrderStatus::SELESAI) {
            $this->recorder->record($order);
        }
    }
}
