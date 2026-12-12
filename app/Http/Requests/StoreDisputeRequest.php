<?php

namespace App\Http\Requests;

use App\Enums\DisputeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pembukaan tiket sengketa manual (PBI-13 / SYM-17) sesuai DDL `disputes`.
 */
class StoreDisputeRequest extends FormRequest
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
        $maxKb = (int) config('symbionusa.max_upload_size_mb', 5) * 1024;

        return [
            'purchase_orders_id_purchase_order' => ['required', 'integer', 'exists:purchase_orders,id_purchase_order'],
            'jenis' => ['required', Rule::enum(DisputeType::class)],
            'deskripsi' => ['required', 'string', 'max:512'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) config('symbionusa.max_upload_size_mb', 5);

        return [
            'purchase_orders_id_purchase_order.required' => 'Pilih Purchase Order yang disengketakan.',
            'purchase_orders_id_purchase_order.exists' => 'Purchase Order yang dipilih tidak ditemukan.',
            'jenis.required' => 'Jenis sengketa wajib dipilih.',
            'jenis.enum' => 'Jenis sengketa tidak valid.',
            'deskripsi.required' => 'Uraian ketidaksesuaian wajib diisi.',
            'deskripsi.max' => 'Uraian ketidaksesuaian maksimal 512 karakter.',
            'bukti.file' => 'Lampiran bukti harus berupa berkas yang valid.',
            'bukti.mimes' => 'Lampiran bukti harus berformat PDF, JPG, atau PNG.',
            'bukti.max' => "Ukuran lampiran bukti maksimal {$maxMb} MB.",
        ];
    }
}
