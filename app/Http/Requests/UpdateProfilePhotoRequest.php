<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'foto_url' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto_url.required' => 'Silakan pilih file foto terlebih dahulu.',
            'foto_url.image'    => 'File yang diunggah harus berupa gambar.',
            'foto_url.mimes'    => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto_url.max'      => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
