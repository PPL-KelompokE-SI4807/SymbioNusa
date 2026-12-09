<?php

namespace App\Http\Requests;

use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Services\Review\ReviewSubmissionGuard;
use Illuminate\Validation\Validator;

class StoreReviewRequest extends ReviewRatingRequest
{
    public function authorize(): bool
    {
        $order = $this->route('purchaseOrder');

        return $order instanceof PurchaseOrder
            && $this->user()?->can('create', [Review::class, $order]) === true;
    }

    /** @return list<callable(Validator): void> */
    public function after(ReviewSubmissionGuard $guard): array
    {
        return [function (Validator $validator) use ($guard): void {
            $order = $this->route('purchaseOrder');
            $companyId = $this->user()?->id_company;

            if ($validator->errors()->isEmpty() && $order instanceof PurchaseOrder && $companyId !== null
                && $guard->hasSubmitted($order->getKey(), $companyId)) {
                $validator->errors()->add('ulasan', ReviewSubmissionGuard::DUPLICATE_MESSAGE);
            }
        }];
    }
}
