<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StoreArtistReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'user' && ! $user->is_blocked;
    }

    protected function prepareForValidation(): void
    {
        $rawOrderId = $this->input('order_id');
        $rawArtistId = $this->input('artist_id');

        $this->merge([
            'order_id' => is_scalar($rawOrderId) && trim((string) $rawOrderId) !== ''
                ? trim((string) $rawOrderId)
                : null,
            'artist_id' => is_scalar($rawArtistId) && trim((string) $rawArtistId) !== ''
                ? trim((string) $rawArtistId)
                : null,
            'reason' => is_scalar($this->input('reason'))
                ? trim((string) $this->input('reason'))
                : $this->input('reason'),
            'description' => is_scalar($this->input('description'))
                ? trim((string) $this->input('description'))
                : $this->input('description'),
        ]);
    }

    public function rules(): array
    {
        return [
            'artist_id'   => ['required_without:order_id', 'nullable', 'integer', 'exists:users,id'],
            'order_id'    => ['nullable', 'integer', 'exists:orders,id'],
            'reason'      => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'evidence'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'artist_id.required_without' => 'Pilih pesanan komisi atau target Artist yang ingin dilaporkan.',
            'artist_id.integer'          => 'Target Artist tidak valid.',
            'artist_id.exists'           => 'Akun Artist yang dipilih tidak ditemukan.',
            'order_id.integer'           => 'Pesanan komisi tidak valid.',
            'order_id.exists'            => 'Pesanan komisi yang dipilih tidak ditemukan.',
            'reason.required'            => 'Alasan pelaporan wajib dipilih atau diisi.',
            'reason.min'                 => 'Alasan pelaporan minimal :min karakter.',
            'reason.max'                 => 'Alasan pelaporan maksimal :max karakter.',
            'description.required'       => 'Kronologi atau penjelasan detail pelaporan wajib diisi.',
            'description.min'            => 'Deskripsi kronologi minimal :min karakter agar Administrator dapat menindaklanjuti.',
            'description.max'            => 'Deskripsi kronologi maksimal :max karakter.',
            'evidence.file'              => 'Berkas bukti lampiran harus berupa file yang valid.',
            'evidence.mimes'             => 'Format bukti lampiran harus JPG, JPEG, PNG, WEBP, atau PDF.',
            'evidence.max'               => 'Ukuran berkas bukti lampiran maksimal 5 MB.',
        ];
    }
}
