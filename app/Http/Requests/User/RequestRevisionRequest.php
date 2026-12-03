<?php

namespace App\Http\Requests\User;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class RequestRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== 'user' || $user->is_blocked) {
            return false;
        }

        $order = $this->route('order');
        if ($order instanceof Order && (int) $order->client_id !== (int) $user->id) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('revision_notes'))) {
            $this->merge([
                'revision_notes' => trim($this->input('revision_notes')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'revision_notes' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'revision_notes.required' => 'Catatan permintaan revisi wajib diisi agar artist mengetahui bagian yang perlu diperbaiki.',
            'revision_notes.string' => 'Format catatan revisi tidak valid.',
            'revision_notes.min' => 'Catatan revisi minimal 10 karakter.',
            'revision_notes.max' => 'Catatan revisi maksimal 1500 karakter.',
        ];
    }
}
