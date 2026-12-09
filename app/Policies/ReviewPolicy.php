<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\PurchaseOrder;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activeRole() === 'ADMIN';
    }

    public function create(User $user, PurchaseOrder $order): bool
    {
        if ($order->status !== OrderStatus::SELESAI || $user->id_company === null) {
            return false;
        }

        return match ($user->activeRole()) {
            'BUYER' => $user->id_company === $order->companies_id_buyer,
            'SELLER' => $user->id_company === $order->companies_id_seller,
            default => false,
        };
    }

    public function delete(User $user): bool
    {
        return $user->activeRole() === 'ADMIN';
    }
}
