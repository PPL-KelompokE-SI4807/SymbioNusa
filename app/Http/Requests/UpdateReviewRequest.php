<?php

namespace App\Http\Requests;

use App\Models\Review;

class UpdateReviewRequest extends ReviewRatingRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof Review && $this->user()?->can('update', $review) === true;
    }
}
