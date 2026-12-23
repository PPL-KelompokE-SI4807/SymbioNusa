<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResendAccountLinkRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email_ulang' => $this->string('email_ulang', strict: true)->trim()->lower()->toString()]);
    }

    public function rules(): array
    {
        return ['email_ulang' => ['required', 'email', 'max:255']];
    }

    public function messages(): array
    {
        return [
            'email_ulang.required' => 'Email akun wajib diisi.',
            'email_ulang.email' => 'Format email akun tidak valid.',
            'email_ulang.max' => 'Email akun maksimal 255 karakter.',
        ];
    }
}
