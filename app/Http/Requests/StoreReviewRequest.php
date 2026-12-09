<?php

namespace App\Http\Requests;

use App\Models\PurchaseOrder;
use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('purchaseOrder');

        return $order instanceof PurchaseOrder
            && $this->user()?->can('create', [Review::class, $order]) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'rating_mutu' => ['required', 'integer', 'between:1,5'],
            'rating_ketepatan' => ['required', 'integer', 'between:1,5'],
            'rating_komunikasi' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:512'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'between' => ':attribute harus antara :min dan :max.',
            'komentar.string' => 'Komentar harus berupa teks.',
            'komentar.max' => 'Komentar maksimal :max karakter.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'rating_mutu' => 'Rating mutu',
            'rating_ketepatan' => 'Rating ketepatan',
            'rating_komunikasi' => 'Rating komunikasi',
        ];
    }
}
