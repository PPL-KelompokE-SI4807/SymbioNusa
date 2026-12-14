<?php

namespace App\Services\Review;

use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class ReviewModerationService
{
    public const ACTION_DELETE = 'review.hapus_moderasi';

    public function delete(Review $review, User $admin, string $reason, ?string $ip = null): void
    {
        Gate::forUser($admin)->authorize('delete', $review);

        DB::transaction(function () use ($review, $admin, $reason, $ip): void {
            // Kunci PO agar penulisan ulasan dan moderasi bisa dikoordinasikan per order.
            PurchaseOrder::query()->lockForUpdate()->findOrFail($review->purchase_orders_id_purchase_order);
            $lockedReview = Review::query()->lockForUpdate()->findOrFail($review->getKey());

            DB::table('audit_logs')->insert([
                'waktu' => now(),
                'users_id_user' => $admin->id_user,
                'aksi' => self::ACTION_DELETE,
                'auditable_type' => $lockedReview->getTable(),
                'auditable_id' => $lockedReview->getKey(),
                'nilai_lama' => json_encode(
                    [...$lockedReview->getAttributes(), 'alasan_penghapusan' => $reason],
                    JSON_THROW_ON_ERROR,
                ),
                'ip_address' => $ip,
            ]);

            if ($lockedReview->delete() !== true) {
                throw new RuntimeException('Ulasan gagal dihapus.');
            }
        });
    }
}
