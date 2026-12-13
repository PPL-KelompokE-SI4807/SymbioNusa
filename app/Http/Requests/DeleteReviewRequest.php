<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class DeleteReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $review = $this->route('review');

        return $review instanceof Review
            && $this->user()?->can('delete', $review) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'max:512'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan penghapusan wajib diisi.',
            'alasan.string' => 'Alasan penghapusan harus berupa teks.',
            'alasan.max' => 'Alasan penghapusan maksimal :max karakter.',
        ];
    }
}
