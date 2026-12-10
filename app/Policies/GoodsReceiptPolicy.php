<?php

namespace App\Policies;

use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\GoodsReceipt;
use App\Models\ShipmentManifest;
use App\Models\User;

/**
 * Hak akses PBI-12 (SYM-16): Buyer mencatat dan mengoreksi penerimaan barang milik perusahaannya;
 * Seller dan Admin hanya melihat (read-only).
 */
class GoodsReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->activeRole(), ['ADMIN', 'BUYER', 'SELLER'], true);
    }

    public function view(User $user, GoodsReceipt $receipt): bool
    {
        $order = $receipt->shipmentManifest->purchaseOrder;

        return match ($user->activeRole()) {
            'ADMIN' => true,
            'BUYER' => (int) $user->id_company === (int) $order->companies_id_buyer,
            'SELLER' => (int) $user->id_company === (int) $order->companies_id_seller,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->activeRole() === 'BUYER' && $user->id_company !== null;
    }

    public function createForShipment(User $user, ShipmentManifest $shipment): bool
    {
        $order = $shipment->purchaseOrder;

        return $this->create($user)
            && (int) $user->id_company === (int) $order->companies_id_buyer
            && $shipment->status === ShipmentStatus::TIBA
            && in_array($order->status, [OrderStatus::DALAM_PENGIRIMAN, OrderStatus::DITERIMA], true)
            && ! $shipment->goodsReceipt()->exists();
    }

    public function update(User $user, GoodsReceipt $receipt): bool
    {
        $order = $receipt->shipmentManifest->purchaseOrder;

        if ($user->activeRole() !== 'BUYER' || (int) $user->id_company !== (int) $order->companies_id_buyer) {
            return false;
        }

        if (! $receipt->isWithinCorrectionWindow()) {
            return false;
        }

        $hasVerdict = $order->disputes()
            ->where(function ($query): void {
                $query->whereNotNull('putusan')
                    ->orWhere('status', DisputeStatus::SELESAI->value);
            })
            ->exists();

        return ! $hasVerdict;
    }
}
