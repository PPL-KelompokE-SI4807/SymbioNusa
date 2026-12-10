<?php

namespace App\Http\Requests;

use App\Models\ImpactFactor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreImpactFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ImpactFactor::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'categories_id_categories' => [
                'bail',
                'required',
                'integer',
                Rule::exists('categories', 'id_categories')->where('status', 'AKTIF')->where('is_b3_prohibited', 0),
            ],
            ...ImpactFactorRules::parameters(),
            'berlaku_dari' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...ImpactFactorRules::messages(),
            'categories_id_categories.integer' => 'Kategori material yang dipilih tidak valid.',
            'categories_id_categories.exists' => 'Pilih kategori material aktif dan non-B3.',
            'berlaku_dari.date_format' => 'Tanggal berlaku tidak valid.',
            'berlaku_dari.after_or_equal' => 'Tanggal berlaku tidak valid.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'categories_id_categories' => 'kategori material',
            ...ImpactFactorRules::attributes(),
            'berlaku_dari' => 'tanggal berlaku',
        ];
    }
}
