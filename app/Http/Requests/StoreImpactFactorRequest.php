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
        $emissionFactor = ['bail', 'required', 'numeric', 'decimal:0,4', 'min:0', 'max:9999.9999'];
        $referencePrice = ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];

        return [
            'categories_id_categories' => [
                'bail',
                'required',
                'integer',
                Rule::exists('categories', 'id_categories')->where('status', 'AKTIF')->where('is_b3_prohibited', 0),
            ],
            'ef_buang' => $emissionFactor,
            'ef_virgin' => $emissionFactor,
            'ef_proses' => $emissionFactor,
            'ef_trans' => $emissionFactor,
            'substitution_rate' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:1'],
            'harga_virgin_ref' => $referencePrice,
            'biaya_buang_ref' => $referencePrice,
            'berlaku_dari' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Isi :attribute.',
            'numeric' => 'Nilai :attribute harus berupa angka.',
            'decimal' => 'Jumlah desimal untuk :attribute harus :decimal digit.',
            'min' => 'Nilai :attribute tidak boleh kurang dari :min.',
            'max' => 'Nilai :attribute tidak boleh lebih dari :max.',
            'categories_id_categories.integer' => 'Kategori material yang dipilih tidak valid.',
            'categories_id_categories.exists' => 'Pilih kategori material aktif dan non-B3.',
            'substitution_rate.min' => 'Substitution rate harus antara 0 dan 1.',
            'substitution_rate.max' => 'Substitution rate harus antara 0 dan 1.',
            'berlaku_dari.date_format' => 'Tanggal berlaku tidak valid.',
            'berlaku_dari.after_or_equal' => 'Tanggal berlaku tidak valid.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'categories_id_categories' => 'kategori material',
            'ef_buang' => 'faktor emisi pembuangan awal',
            'ef_virgin' => 'faktor emisi bahan primer',
            'ef_proses' => 'faktor emisi pemrosesan',
            'ef_trans' => 'faktor emisi angkutan',
            'substitution_rate' => 'substitution rate',
            'harga_virgin_ref' => 'harga bahan primer pembanding',
            'biaya_buang_ref' => 'biaya buang',
            'berlaku_dari' => 'tanggal berlaku',
        ];
    }
}
