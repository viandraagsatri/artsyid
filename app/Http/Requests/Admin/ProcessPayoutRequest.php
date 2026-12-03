<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'admin' && ! $user->is_blocked;
    }

    public function rules(): array
    {
        return [
            'proof_of_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'payout_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'proof_of_transfer.required' => 'Bukti transfer wajib diunggah sebelum menandai payout selesai.',
            'proof_of_transfer.file' => 'Berkas bukti transfer tidak valid.',
            'proof_of_transfer.mimes' => 'Bukti transfer harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'proof_of_transfer.max' => 'Ukuran berkas bukti transfer maksimal 5 MB.',
        ];
    }
}
