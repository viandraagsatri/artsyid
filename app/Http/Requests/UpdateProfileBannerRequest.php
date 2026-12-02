<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'banner_url' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'banner_url.required' => 'Silakan pilih file foto terlebih dahulu.',
            'banner_url.image'    => 'File yang diunggah harus berupa gambar.',
            'banner_url.mimes'    => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'banner_url.max'      => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
