<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyResetCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('email') && is_scalar($this->input('email'))) {
            $updates['email'] = strtolower(trim((string) $this->input('email')));
        }

        if ($this->has('code') && is_scalar($this->input('code'))) {
            $updates['code'] = trim((string) $this->input('code'));
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'code'  => ['required', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.max'      => 'Email maksimal 255 karakter.',
            'code.required'  => 'Kode verifikasi wajib diisi.',
            'code.digits'    => 'Kode verifikasi harus berupa 6 digit angka.',
        ];
    }
}
