<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProcessRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'admin' && ! $user->is_blocked;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('refund_notes')) {
            $this->merge([
                'refund_notes' => trim((string) $this->input('refund_notes')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'refund_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'refund_notes' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'refund_proof.required' => 'Berkas bukti transfer pengembalian dana (refund) wajib diunggah.',
            'refund_proof.file'     => 'Bukti transfer refund harus berupa file yang valid.',
            'refund_proof.mimes'    => 'Format bukti refund harus JPG, JPEG, PNG, WEBP, atau PDF.',
            'refund_proof.max'      => 'Ukuran file bukti transfer refund maksimal 5 MB.',
            'refund_notes.required' => 'Catatan atau nomor referensi transfer refund wajib diisi.',
            'refund_notes.string'   => 'Catatan refund harus berupa teks yang valid.',
            'refund_notes.min'      => 'Catatan refund minimal :min karakter.',
            'refund_notes.max'      => 'Catatan refund maksimal :max karakter.',
        ];
    }
}
