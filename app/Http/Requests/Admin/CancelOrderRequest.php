<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'admin' && ! $user->is_blocked;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('cancel_reason')) {
            $this->merge([
                'cancel_reason' => trim((string) $this->input('cancel_reason')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancel_reason.required' => 'Alasan pembatalan pesanan wajib diisi.',
            'cancel_reason.string'   => 'Alasan pembatalan pesanan harus berupa teks yang valid.',
            'cancel_reason.min'      => 'Alasan pembatalan minimal :min karakter agar jelas bagi Client dan Artist.',
            'cancel_reason.max'      => 'Alasan pembatalan maksimal :max karakter.',
        ];
    }
}
