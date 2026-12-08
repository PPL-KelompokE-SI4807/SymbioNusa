<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PoPolicy
{
    /**
     * Memeriksa apakah pengguna berhak melihat daftar Purchase Order.
     */
    public function viewAny(User $user): bool
    {
        $role = $user->activeRole();

        return in_array($role, ['BUYER', 'SELLER', 'ADMIN'], true)
            && ($role === 'ADMIN' || $user->id_company !== null);
    }

    /**
     * Memeriksa apakah pengguna berhak melihat detail Purchase Order tertentu.
     */
    public function view(User $user, PurchaseOrder $po): bool
    {
        if ($user->activeRole() === 'ADMIN') {
            return true;
        }

        if (! $user->id_company) {
            return false;
        }

        return (int) $user->id_company === (int) $po->companies_id_buyer
            || (int) $user->id_company === (int) $po->companies_id_seller;
    }

    /**
     * Memeriksa apakah pengguna berhak membuat Purchase Order baru.
     */
    public function create(User $user): bool
    {
        return $user->activeRole() === 'BUYER'
            && $user->id_company !== null
            && $user->status === 'AKTIF';
    }

    /**
     * Memeriksa apakah pengguna adalah Buyer pemilik PO.
     */
    public function send(User $user, PurchaseOrder $po): bool
    {
        return $user->id_company !== null
            && (int) $user->id_company === (int) $po->companies_id_buyer
            && $user->activeRole() === 'BUYER';
    }

    /**
     * Memeriksa apakah pengguna adalah Buyer pemilik PO berstatus Draf yang dapat dihapus.
     */
    public function delete(User $user, PurchaseOrder $po): bool
    {
        return $user->activeRole() === 'BUYER'
            && $user->status === 'AKTIF'
            && $user->id_company !== null
            && (int) $user->id_company === (int) $po->companies_id_buyer
            && $po->canBeDeleted();
    }

    /**
     * Memeriksa apakah pengguna adalah Seller penerima PO.
     */
    public function confirm(User $user, PurchaseOrder $po): bool
    {
        return $user->id_company !== null
            && (int) $user->id_company === (int) $po->companies_id_seller
            && $user->activeRole() === 'SELLER';
    }

    /**
     * Memeriksa apakah pengguna adalah Seller penerima PO.
     */
    public function reject(User $user, PurchaseOrder $po): bool
    {
        return $user->id_company !== null
            && (int) $user->id_company === (int) $po->companies_id_seller
            && $user->activeRole() === 'SELLER';
    }

    /**
     * Memeriksa apakah pengguna adalah Buyer pembuat PO (atau Admin).
     */
    public function cancel(User $user, PurchaseOrder $po): bool
    {
        if ($user->activeRole() === 'ADMIN') {
            return true;
        }

        return $user->activeRole() === 'BUYER'
            && $user->id_company !== null
            && (int) $user->id_company === (int) $po->companies_id_buyer;
    }
}
