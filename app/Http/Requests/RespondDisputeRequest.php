<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tanggapan pihak lawan atas tiket sengketa (PBI-13 / SYM-17).
 */
class RespondDisputeRequest extends FormRequest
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
            'tanggapan' => ['required', 'string', 'max:1000'],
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
            'tanggapan.required' => 'Tanggapan wajib diisi.',
            'tanggapan.max' => 'Tanggapan maksimal 1.000 karakter.',
            'bukti.file' => 'Lampiran tanggapan harus berupa berkas yang valid.',
            'bukti.mimes' => 'Lampiran tanggapan harus berformat PDF, JPG, atau PNG.',
            'bukti.max' => "Ukuran lampiran tanggapan maksimal {$maxMb} MB.",
        ];
    }
}
