<?php

namespace App\Http\Requests;

use App\Enums\ComplianceNoteStatus;
use App\Models\ComplianceNote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplianceNoteStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $note = $this->route('complianceNote');

        if (! $note instanceof ComplianceNote) {
            return false;
        }

        return $this->user()?->can('update', $note) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_tindak_lanjut' => ['required', 'string', Rule::enum(ComplianceNoteStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_tindak_lanjut.required' => 'Status tindak lanjut wajib dipilih.',
            'status_tindak_lanjut.enum' => 'Status tindak lanjut tidak valid.',
        ];
    }
}
