<?php

namespace App\Http\Requests\Artist;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class RejectOrderRequest extends FormRequest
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
        if (is_string($this->input('rejection_reason'))) {
            $this->merge([
                'rejection_reason' => trim($this->input('rejection_reason')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar client memahami pertimbangan Anda.',
            'rejection_reason.string' => 'Format alasan penolakan tidak valid.',
            'rejection_reason.min' => 'Alasan penolakan minimal terdiri dari 10 karakter.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ];
    }
}
