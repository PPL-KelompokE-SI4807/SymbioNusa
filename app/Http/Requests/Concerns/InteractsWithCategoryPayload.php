<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Normalisasi payload dan aturan/pesan validasi bersama untuk StoreCategoryRequest dan UpdateCategoryRequest.
 */
trait InteractsWithCategoryPayload
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        foreach (['spec_schema_json', 'spec_schema'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $raw = trim($this->input($field));
                if ($raw === '') {
                    $this->merge(['spec_schema' => null]);
                } else {
                    $decoded = json_decode($raw, true);
                    $this->merge(['spec_schema' => is_array($decoded) ? $decoded : $raw]);
                }

                break;
            }
        }

        $this->merge([
            'is_b3_prohibited' => $this->boolean('is_b3_prohibited'),
            'wajib_sertifikat_lab' => $this->boolean('wajib_sertifikat_lab'),
        ]);
    }

    /**
     * @param  list<mixed>  $parentExtraRules
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function categoryRules(array $parentExtraRules = []): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'categories_id_categories' => array_merge(
                ['nullable', 'integer', 'exists:categories,id_categories'],
                $parentExtraRules
            ),
            'is_b3_prohibited' => ['boolean'],
            'toleransi_susut_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'kadar_air_maks_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'toleransi_kadar_air_poin' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tingkat_risiko' => ['required', 'in:RENDAH,TINGGI'],
            'wajib_sertifikat_lab' => ['boolean'],
            'status' => ['nullable', 'in:AKTIF,ARSIP'],
            'spec_schema' => ['nullable', 'array'],
            'spec_schema.*.nama' => ['required_with:spec_schema', 'string', 'max:100'],
            'spec_schema.*.tipe' => ['required_with:spec_schema', 'string', 'max:50'],
            'spec_schema.*.satuan' => ['nullable', 'string', 'max:50'],
            'spec_schema.*.wajib' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 100 karakter.',
            'categories_id_categories.exists' => 'Kategori induk yang dipilih tidak valid.',
            'toleransi_susut_persen.required' => 'Toleransi susut tonase wajib diisi.',
            'toleransi_susut_persen.numeric' => 'Toleransi susut harus berupa angka.',
            'toleransi_susut_persen.min' => 'Toleransi susut minimal 0%.',
            'toleransi_susut_persen.max' => 'Toleransi susut maksimal 100%.',
            'kadar_air_maks_persen.numeric' => 'Kadar air maksimum harus berupa angka.',
            'kadar_air_maks_persen.min' => 'Kadar air maksimum minimal 0%.',
            'kadar_air_maks_persen.max' => 'Kadar air maksimum maksimal 100%.',
            'toleransi_kadar_air_poin.numeric' => 'Toleransi poin kadar air harus berupa angka.',
            'toleransi_kadar_air_poin.min' => 'Toleransi poin kadar air minimal 0.',
            'toleransi_kadar_air_poin.max' => 'Toleransi poin kadar air maksimal 100.',
            'tingkat_risiko.required' => 'Tingkat risiko wajib dipilih.',
            'tingkat_risiko.in' => 'Tingkat risiko harus bernilai RENDAH atau TINGGI.',
            'spec_schema.array' => 'Format templat spesifikasi harus berupa array atau JSON valid.',
            'spec_schema.*.nama.required_with' => 'Nama parameter spesifikasi wajib diisi.',
            'spec_schema.*.tipe.required_with' => 'Tipe parameter spesifikasi wajib diisi.',
        ];
    }
}
