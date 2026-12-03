<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HandleArtistReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'admin' && ! $user->is_blocked;
    }

    protected function prepareForValidation(): void
    {
        $rawBlockReason = $this->input('block_reason');
        $cleanBlockReason = is_scalar($rawBlockReason) ? trim((string) $rawBlockReason) : null;

        $this->merge([
            'status'       => is_scalar($this->input('status')) ? trim((string) $this->input('status')) : $this->input('status'),
            'admin_notes'  => is_scalar($this->input('admin_notes')) ? trim((string) $this->input('admin_notes')) : $this->input('admin_notes'),
            'block_artist' => filter_var($this->input('block_artist', false), FILTER_VALIDATE_BOOLEAN),
            'block_reason' => ($cleanBlockReason !== null && $cleanBlockReason !== '') ? $cleanBlockReason : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'status'       => ['required', 'in:investigating,resolved,dismissed'],
            'admin_notes'  => ['required', 'string', 'min:10', 'max:2000'],
            'block_artist' => ['nullable', 'boolean'],
            'block_reason' => ['nullable', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required'      => 'Status tindak lanjut laporan wajib dipilih.',
            'status.in'            => 'Status tindak lanjut laporan tidak valid.',
            'admin_notes.required' => 'Catatan tindak lanjut / keputusan Administrator wajib diisi.',
            'admin_notes.min'      => 'Catatan tindak lanjut minimal :min karakter.',
            'admin_notes.max'      => 'Catatan tindak lanjut maksimal :max karakter.',
            'block_artist.boolean' => 'Pilihan pemblokiran artist tidak valid.',
            'block_reason.min'     => 'Alasan pemblokiran akun artist minimal :min karakter bila diisi.',
            'block_reason.max'     => 'Alasan pemblokiran akun artist maksimal :max karakter.',
        ];
    }
}
