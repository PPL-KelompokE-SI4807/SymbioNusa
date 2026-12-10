<?php

namespace App\Http\Requests;

final class ImpactFactorRules
{
    /** @return array<string, list<string>> */
    public static function parameters(): array
    {
        $emissionFactor = ['bail', 'required', 'numeric', 'decimal:0,4', 'min:0', 'max:9999.9999'];
        $referencePrice = ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];

        return [
            'ef_buang' => $emissionFactor,
            'ef_virgin' => $emissionFactor,
            'ef_proses' => $emissionFactor,
            'ef_trans' => $emissionFactor,
            'substitution_rate' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:1'],
            'harga_virgin_ref' => $referencePrice,
            'biaya_buang_ref' => $referencePrice,
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'required' => 'Isi :attribute.',
            'numeric' => 'Nilai :attribute harus berupa angka.',
            'decimal' => 'Jumlah desimal untuk :attribute harus :decimal digit.',
            'min' => 'Nilai :attribute tidak boleh kurang dari :min.',
            'max' => 'Nilai :attribute tidak boleh lebih dari :max.',
            'substitution_rate.min' => 'Substitution rate harus antara 0 dan 1.',
            'substitution_rate.max' => 'Substitution rate harus antara 0 dan 1.',
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'ef_buang' => 'faktor emisi pembuangan awal',
            'ef_virgin' => 'faktor emisi bahan primer',
            'ef_proses' => 'faktor emisi pemrosesan',
            'ef_trans' => 'faktor emisi angkutan',
            'substitution_rate' => 'substitution rate',
            'harga_virgin_ref' => 'harga bahan primer pembanding',
            'biaya_buang_ref' => 'biaya buang',
        ];
    }
}
