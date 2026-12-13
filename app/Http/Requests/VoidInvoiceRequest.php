<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

class VoidInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice && ($this->user()?->can('void', $invoice) ?? false);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan void wajib diisi.',
            'alasan.string' => 'Alasan void harus berupa teks.',
            'alasan.max' => 'Alasan void maksimal 500 karakter.',
        ];
    }
}
