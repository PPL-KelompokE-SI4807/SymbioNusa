<?php

namespace App\Services\Review;

use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type ReviewInput array{rating_mutu: int|numeric-string, rating_ketepatan: int|numeric-string, rating_komunikasi: int|numeric-string, komentar?: string|null}
 */
class ReviewService
{
    public function __construct(private readonly ReviewSubmissionGuard $submissions) {}

    /** @param ReviewInput $data Data dari Form Request. */
    public function store(PurchaseOrder $order, User $author, array $data): Review
    {
        return DB::transaction(function () use ($order, $author, $data): Review {
            $lockedOrder = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->getKey());
            Gate::forUser($author)->authorize('create', [Review::class, $lockedOrder]);

            $isBuyer = $author->activeRole() === 'BUYER';
            $authorCompanyId = $isBuyer ? $lockedOrder->companies_id_buyer : $lockedOrder->companies_id_seller;
            $targetCompanyId = $isBuyer ? $lockedOrder->companies_id_seller : $lockedOrder->companies_id_buyer;

            if ($this->submissions->hasSubmitted($lockedOrder->id_purchase_order, $authorCompanyId)) {
                throw ValidationException::withMessages(['ulasan' => ReviewSubmissionGuard::DUPLICATE_MESSAGE]);
            }

            return Review::query()->create([
                ...$this->ratingAttributes($data),
                'purchase_orders_id_purchase_order' => $lockedOrder->id_purchase_order,
                'companies_id_company' => $authorCompanyId,
                'companies_id_target_company' => $targetCompanyId,
                'dibuat_pada' => now(),
            ]);
        });
    }

    /** @param ReviewInput $data Data dari Form Request. */
    public function update(Review $review, User $author, array $data): Review
    {
        return DB::transaction(function () use ($review, $author, $data): Review {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($review->purchase_orders_id_purchase_order);
            $lockedReview = Review::query()->lockForUpdate()->findOrFail($review->getKey());
            $lockedReview->setRelation('purchaseOrder', $order);
            Gate::forUser($author)->authorize('update', $lockedReview);

            $lockedReview->update([
                ...$this->ratingAttributes($data),
                'diubah_pada' => now(),
            ]);

            return $lockedReview;
        });
    }

    /**
     * @param  ReviewInput  $data
     * @return array{rating: int, rating_mutu: int, rating_ketepatan: int, rating_komunikasi: int, komentar: string|null}
     */
    private function ratingAttributes(array $data): array
    {
        $mutu = (int) $data['rating_mutu'];
        $ketepatan = (int) $data['rating_ketepatan'];
        $komunikasi = (int) $data['rating_komunikasi'];

        return [
            'rating' => (int) round(($mutu + $ketepatan + $komunikasi) / 3),
            'rating_mutu' => $mutu,
            'rating_ketepatan' => $ketepatan,
            'rating_komunikasi' => $komunikasi,
            'komentar' => $data['komentar'] ?? null,
        ];
    }
}
