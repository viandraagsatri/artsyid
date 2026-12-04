<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArtistProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'artist';
    }

    public function rules(): array
    {
        return [
            'bank_name'      => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'regex:/^[0-9]{6,25}$/'],
            'account_holder' => ['required', 'string', 'max:255'],
            'tos_bisa'       => ['required', 'string', 'max:2000'],
            'tos_tidak'      => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'             => ':attribute wajib diisi.',
            'max'                  => ':attribute terlalu panjang.',
            'account_number.regex' => 'Nomor rekening hanya boleh angka (6-25 digit).',
        ];
    }

    public function attributes(): array
    {
        return [
            'bank_name'      => 'Nama bank',
            'account_number' => 'Nomor rekening',
            'account_holder' => 'Nama pemilik rekening',
            'tos_bisa'       => 'Daftar "Bisa Digambar"',
            'tos_tidak'      => 'Daftar "Tidak Menerima"',
        ];
    }
}
