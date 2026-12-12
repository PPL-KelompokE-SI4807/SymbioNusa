<?php

namespace App\Http\Requests;

use App\Services\Dispute\DisputeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi penetapan putusan sengketa oleh Admin (PBI-13 / SYM-17).
 */
class ResolveDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'string', Rule::in(DisputeService::ACTIVE_DECISIONS)],
            'nilai_penyesuaian_rp' => [
                'nullable',
                Rule::requiredIf(fn () => $this->input('keputusan') === DisputeService::DECISION_ADJUSTMENT),
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],
            'dasar_putusan' => ['required', 'string', 'max:400'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $inMessage = $this->input('keputusan') === DisputeService::DECISION_REPLACEMENT
            ? 'Opsi Penggantian barang belum tersedia sementara karena alur pengiriman pengganti masih menunggu keputusan tim.'
            : 'Jenis putusan tidak valid.';

        return [
            'keputusan.required' => 'Jenis putusan wajib dipilih.',
            'keputusan.in' => $inMessage,
            'nilai_penyesuaian_rp.required' => 'Nilai penyesuaian wajib diisi untuk putusan penyesuaian harga.',
            'nilai_penyesuaian_rp.numeric' => 'Nilai penyesuaian harus berupa angka.',
            'nilai_penyesuaian_rp.min' => 'Nilai penyesuaian tidak boleh negatif.',
            'dasar_putusan.required' => 'Dasar putusan wajib diisi.',
            'dasar_putusan.max' => 'Dasar putusan maksimal 400 karakter.',
        ];
    }
}
