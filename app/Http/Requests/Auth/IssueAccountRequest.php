<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\Auth\AccountIssuer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueAccountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => $this->string('email', strict: true)->trim()->lower()->toString()]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::in(array_keys(AccountIssuer::ROLES))],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.string' => 'Nama lengkap harus berupa teks.',
            'nama.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'role.required' => 'Pilih peran akun.',
            'role.in' => 'Pilih Buyer, Seller, atau Inspector.',
        ];
    }
}
