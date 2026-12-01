<?php

namespace App\Http\Requests\Artist;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdatePortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'image_url'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'  => 'Judul karya wajib diisi.',
            'image_url.image' => 'File harus berupa gambar.',
            'image_url.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image_url.max'   => 'Ukuran gambar maksimal 2MB.',
        ];
    }
}