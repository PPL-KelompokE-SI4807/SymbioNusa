<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'AKTIF'
            && $user->id_company !== null
            && in_array($user->activeRole(), ['SELLER', 'BUYER'], true);
    }

    public function viewBuyerList(User $user): bool
    {
        return $this->viewAny($user) && $user->activeRole() === 'BUYER';
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        $po = $invoice->purchaseOrder;

        return $user->activeRole() === 'SELLER'
            ? $user->id_company === $po?->companies_id_seller
            : $user->id_company === $po?->companies_id_buyer;
    }

    public function create(User $user, ?PurchaseOrder $po = null): bool
    {
        return $this->viewAny($user)
            && $user->activeRole() === 'SELLER'
            && ($po === null || $user->id_company === $po->companies_id_seller);
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $user->activeRole() === 'SELLER' && $this->view($user, $invoice);
    }

    public function download(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice) && $invoice->invoiceStatus() !== InvoiceStatus::VOID;
    }
}
