<?php

namespace App\Http\Requests\Artist;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class UploadTrackDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== 'artist' || $user->is_blocked) {
            return false;
        }

        $order = $this->route('order');
        if ($order instanceof Order && (int) $order->artist_id !== (int) $user->id) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $this->merge([
                'notes' => $trimmed !== '' ? $trimmed : null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'draft_image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'draft_image.required' => 'Berkas gambar draf progres wajib dipilih terlebih dahulu.',
            'draft_image.file' => 'Berkas gambar draf tidak valid.',
            'draft_image.image' => 'Berkas yang diunggah harus berupa gambar (JPG, PNG, atau WebP).',
            'draft_image.mimes' => 'Format gambar draf hanya mendukung JPG, JPEG, PNG, atau WebP.',
            'draft_image.max' => 'Ukuran gambar draf maksimal 10 MB.',
            'notes.string' => 'Format catatan artist tidak valid.',
            'notes.max' => 'Catatan artist maksimal 1000 karakter.',
        ];
    }
}
