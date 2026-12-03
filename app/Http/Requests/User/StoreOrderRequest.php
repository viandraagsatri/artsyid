<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'user' && ! $user->is_blocked;
    }

    public function rules(): array
    {
        return [
            'commission_menu_id' => ['required', 'integer', 'exists:commission_menus,id'],
            'concept_description' => ['required', 'string', 'min:20', 'max:3000'],
            'vibes' => ['nullable', 'string', 'max:255'],
            'background_type' => ['nullable', 'string', 'max:100'],
            'character_count' => ['required', 'integer', 'min:1', 'max:20'],
            'selected_addons' => ['nullable', 'array'],
            'selected_addons.*' => ['integer', 'distinct'],
            'addon_qty' => ['nullable', 'array'],
            'addon_qty.*' => ['nullable', 'integer', 'min:1', 'max:10'],
            'references' => ['nullable', 'array', 'max:5'],
            'references.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'agree_tos' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'commission_menu_id.required' => 'Paket komisi wajib dipilih.',
            'commission_menu_id.integer' => 'Paket komisi tidak valid.',
            'commission_menu_id.exists' => 'Paket komisi yang dipilih tidak ditemukan.',
            'concept_description.required' => 'Deskripsi konsep pesanan wajib diisi.',
            'concept_description.min' => 'Deskripsi konsep minimal :min karakter agar artist memahami brief Anda.',
            'concept_description.max' => 'Deskripsi konsep maksimal :max karakter.',
            'vibes.max' => 'Nuansa / vibes maksimal :max karakter.',
            'background_type.max' => 'Tipe background maksimal :max karakter.',
            'character_count.required' => 'Jumlah karakter wajib diisi.',
            'character_count.integer' => 'Jumlah karakter harus berupa angka bulat.',
            'character_count.min' => 'Jumlah karakter minimal :min.',
            'character_count.max' => 'Jumlah karakter maksimal :max.',
            'selected_addons.array' => 'Format pilihan add-ons tidak valid.',
            'selected_addons.*.integer' => 'Add-on yang dipilih tidak valid.',
            'selected_addons.*.distinct' => 'Terdapat duplikasi pada pilihan add-ons.',
            'addon_qty.array' => 'Format jumlah add-ons tidak valid.',
            'addon_qty.*.integer' => 'Jumlah add-on harus berupa angka bulat.',
            'addon_qty.*.min' => 'Jumlah add-on minimal :min.',
            'addon_qty.*.max' => 'Jumlah add-on maksimal :max.',
            'references.array' => 'Format berkas referensi tidak valid.',
            'references.max' => 'Maksimal mengunggah :max gambar referensi.',
            'references.*.file' => 'Berkas referensi harus berupa file yang valid.',
            'references.*.image' => 'Setiap referensi harus berupa file gambar.',
            'references.*.mimes' => 'Format gambar referensi harus JPG, JPEG, PNG, atau WEBP.',
            'references.*.max' => 'Ukuran setiap gambar referensi maksimal 5 MB.',
            'agree_tos.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan (ToS) artist sebelum memesan.',
        ];
    }
}
