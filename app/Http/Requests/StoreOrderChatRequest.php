<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->is_blocked || ! in_array($user->role, ['user', 'artist'], true)) {
            return false;
        }

        $order = $this->route('order');
        if ($order instanceof Order) {
            return (int) $order->client_id === (int) $user->id
                || (int) $order->artist_id === (int) $user->id;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('message'))) {
            $trimmed = trim($this->input('message'));
            $this->merge([
                'message' => $trimmed !== '' ? $trimmed : null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'redirect_to' => ['nullable', 'string', 'in:tracker,order'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required_without' => 'Tulis pesan atau lampirkan gambar terlebih dahulu.',
            'message.string' => 'Format pesan chat tidak valid.',
            'message.max' => 'Pesan chat maksimal 2000 karakter.',
            'attachment.file' => 'Berkas lampiran chat tidak valid.',
            'attachment.image' => 'Lampiran chat harus berupa berkas gambar (JPG, PNG, atau WebP).',
            'attachment.mimes' => 'Format lampiran gambar hanya mendukung JPG, JPEG, PNG, atau WebP.',
            'attachment.max' => 'Ukuran lampiran gambar chat maksimal 5 MB.',
            'redirect_to.in' => 'Tujuan pengalihan halaman tidak valid.',
        ];
    }
}
