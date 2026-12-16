<?php

namespace App\Http\Requests;

use App\Enums\InspectionEvidenceSource;
use App\Models\Inspection;
use App\Models\InspectionResult;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInspectionResultRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna berwenang menyimpan atau memfinalisasi laporan mutu.
     */
    public function authorize(): bool
    {
        $inspection = $this->route('inspection');

        if (! $inspection instanceof Inspection) {
            return false;
        }

        return $this->user()?->can('save', [InspectionResult::class, $inspection]) ?? false;
    }

    /**
     * Aturan validasi penyimpanan draf dan finalisasi laporan hasil verifikasi mutu.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxMb = (int) config('symbionusa.max_upload_size_mb', 5);
        $maxKb = $maxMb * 1024;
        $evidenceValues = array_column(InspectionEvidenceSource::cases(), 'value');

        return [
            'aksi' => ['required', 'string', Rule::in(['draf', 'final'])],
            'sumber_bukti' => [
                'nullable',
                'string',
                Rule::in($evidenceValues),
                'required_if:aksi,final',
            ],
            'nilai' => ['nullable', 'array'],
            'nilai.*' => ['nullable', 'string', 'max:255'],
            'sumber_bukti_param' => ['nullable', 'array'],
            'sumber_bukti_param.*' => ['nullable', 'string', Rule::in($evidenceValues)],
            'ringkasan' => ['nullable', 'string', 'max:2000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
            'lampiran_param' => ['nullable', 'array'],
            'lampiran_param.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
        ];
    }

    /**
     * Pesan error validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) config('symbionusa.max_upload_size_mb', 5);

        return [
            'aksi.required' => 'Tindakan penyimpanan laporan wajib ditentukan.',
            'aksi.in' => 'Tindakan penyimpanan harus berupa simpan draf atau finalisasi.',
            'sumber_bukti.required_if' => 'Sumber bukti utama wajib dipilih sebelum laporan difinalisasi.',
            'sumber_bukti.in' => 'Sumber bukti harus berupa Foto, Lab, atau Lapangan.',
            'nilai.array' => 'Format nilai parameter pemeriksaan tidak valid.',
            'nilai.*.max' => 'Nilai parameter tidak boleh melebihi 255 karakter.',
            'sumber_bukti_param.*.in' => 'Sumber bukti parameter harus berupa Foto, Lab, atau Lapangan.',
            'ringkasan.max' => 'Ringkasan hasil tidak boleh melebihi 2000 karakter.',
            'lampiran.file' => 'Lampiran hasil pemeriksaan harus berupa berkas yang valid.',
            'lampiran.mimes' => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran.max' => "Ukuran berkas lampiran maksimal {$maxMb} MB.",
            'lampiran_param.*.file' => 'Lampiran parameter harus berupa berkas yang valid.',
            'lampiran_param.*.mimes' => 'Lampiran parameter harus berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran_param.*.max' => "Ukuran lampiran parameter maksimal {$maxMb} MB.",
        ];
    }
}
