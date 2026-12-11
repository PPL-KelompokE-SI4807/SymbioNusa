<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activeRole() === 'ADMIN';
    }

    public function viewHistory(User $user): bool
    {
        return $user->id_company !== null && in_array($user->activeRole(), ['BUYER', 'SELLER'], true);
    }

    public function view(User $user, Review $review): bool
    {
        return $user->id_company !== null
            && $user->id_company === $review->companies_id_company
            && $review->purchaseOrder !== null
            && $this->create($user, $review->purchaseOrder);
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

    public function update(User $user, Review $review): bool
    {
        $createdAt = $review->dibuat_pada;

        return $createdAt !== null
            && now()->lte($createdAt->addDays(7))
            && $this->view($user, $review);
    }

    public function delete(User $user): bool
    {
        return $user->activeRole() === 'ADMIN';
    }
}
