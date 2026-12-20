<?php

namespace App\Http\Requests;

use App\Enums\ComplianceNoteKind;
use App\Models\ComplianceNote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplianceNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ComplianceNote::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'companies_id_company' => ['required', 'integer', Rule::exists('companies', 'id_company')],
            'jenis' => ['required', 'string', Rule::enum(ComplianceNoteKind::class)],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'tenggat' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'companies_id_company.required' => 'Perusahaan wajib dipilih.',
            'companies_id_company.integer' => 'Perusahaan yang dipilih tidak valid.',
            'companies_id_company.exists' => 'Perusahaan yang dipilih tidak ditemukan.',
            'jenis.required' => 'Jenis catatan wajib dipilih.',
            'jenis.enum' => 'Jenis catatan harus Temuan atau Peringatan.',
            'deskripsi.required' => 'Deskripsi temuan atau peringatan wajib diisi.',
            'deskripsi.max' => 'Deskripsi maksimal 5.000 karakter.',
            'tenggat.required' => 'Tanggal tenggat wajib diisi.',
            'tenggat.date_format' => 'Format tanggal tenggat harus YYYY-MM-DD yang valid.',
        ];
    }
}
