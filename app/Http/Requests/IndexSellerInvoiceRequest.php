<?php

namespace App\Http\Requests;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class IndexSellerInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Invoice::class) ?? false;
    }

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(InvoiceStatus::class)],
            'buyer' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'period' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'q.string' => 'Kata kunci harus berupa teks.',
            'q.max' => 'Kata kunci maksimal 100 karakter.',
            'status.enum' => 'Status invoice yang dipilih tidak valid.',
            'buyer.integer' => 'Buyer yang dipilih tidak valid.',
            'buyer.min' => 'Buyer yang dipilih tidak valid.',
            'buyer.max' => 'Buyer yang dipilih tidak valid.',
            'period.date_format' => 'Periode harus berupa bulan dan tahun yang valid.',
        ];
    }
}
