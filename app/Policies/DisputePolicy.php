<?php

namespace App\Policies;

use App\Enums\DisputeStatus;
use App\Models\Dispute;
use App\Models\PurchaseOrder;
use App\Models\User;

/**
 * Hak akses PBI-13 (SYM-17): Buyer/Seller membuka dan menarik tiket miliknya,
 * pihak lawan menanggapi, dan Admin memutus penyelesaian sengketa.
 */
class DisputePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->activeRole(), ['ADMIN', 'BUYER', 'SELLER'], true);
    }

    public function view(User $user, Dispute $dispute): bool
    {
        $order = $dispute->purchaseOrder;

        return match ($user->activeRole()) {
            'ADMIN' => true,
            'BUYER' => (int) $user->id_company === (int) $order->companies_id_buyer,
            'SELLER' => (int) $user->id_company === (int) $order->companies_id_seller,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return in_array($user->activeRole(), ['BUYER', 'SELLER'], true) && $user->id_company !== null;
    }

    public function createForOrder(User $user, PurchaseOrder $order): bool
    {
        if (! $this->create($user)) {
            return false;
        }

        return match ($user->activeRole()) {
            'BUYER' => (int) $user->id_company === (int) $order->companies_id_buyer,
            'SELLER' => (int) $user->id_company === (int) $order->companies_id_seller,
            default => false,
        };
    }

    public function respond(User $user, Dispute $dispute): bool
    {
        if (! $dispute->isActive()) {
            return false;
        }

        $order = $dispute->purchaseOrder;
        $isParticipant = match ($user->activeRole()) {
            'BUYER' => (int) $user->id_company === (int) $order->companies_id_buyer,
            'SELLER' => (int) $user->id_company === (int) $order->companies_id_seller,
            default => false,
        };

        return $isParticipant && (int) $user->id_company !== (int) $dispute->companies_id_company;
    }

    public function withdraw(User $user, Dispute $dispute): bool
    {
        if ($dispute->status !== DisputeStatus::DIBUKA || $dispute->putusan !== null) {
            return false;
        }

        if ((int) $user->id_company !== (int) $dispute->companies_id_company) {
            return false;
        }

        $order = $dispute->purchaseOrder;
        $matchesOrderParty = match ($user->activeRole()) {
            'BUYER' => (int) $user->id_company === (int) $order->companies_id_buyer,
            'SELLER' => (int) $user->id_company === (int) $order->companies_id_seller,
            default => false,
        };

        return $matchesOrderParty && ! $dispute->hasResponse();
    }

    public function resolve(User $user, Dispute $dispute): bool
    {
        return $user->activeRole() === 'ADMIN' && $dispute->isActive();
    }
}
