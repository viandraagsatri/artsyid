<?php

namespace App\Http\Requests\Artist;

use Illuminate\Foundation\Http\FormRequest;

class StorePortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'artist';
    }

    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'image_url'   => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'     => 'Judul karya wajib diisi.',
            'title.max'          => 'Judul karya maksimal 255 karakter.',
            'image_url.required' => 'File gambar karya wajib diunggah.',
            'image_url.image'    => 'File harus berupa gambar.',
            'image_url.mimes'    => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image_url.max'      => 'Ukuran gambar maksimal 2MB.',
            'description.max'    => 'Deskripsi karya maksimal 2000 karakter.',
        ];
    }
}
