<?php

namespace App\Http\Requests\User;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class StoreRefundAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $order = $this->route('order');

        return $user !== null
            && $user->role === 'user'
            && ! $user->is_blocked
            && $order instanceof Order
            && (int) $order->client_id === (int) $user->id;
    }

    protected function prepareForValidation(): void
    {
        $rawAccountNumber = $this->input('refund_account_number');
        $cleanAccountNumber = is_scalar($rawAccountNumber)
            ? preg_replace('/[\s-]+/', '', trim((string) $rawAccountNumber))
            : $rawAccountNumber;

        $this->merge([
            'refund_bank_name' => is_scalar($this->input('refund_bank_name'))
                ? trim((string) $this->input('refund_bank_name'))
                : $this->input('refund_bank_name'),
            'refund_account_number' => $cleanAccountNumber,
            'refund_account_holder' => is_scalar($this->input('refund_account_holder'))
                ? trim((string) $this->input('refund_account_holder'))
                : $this->input('refund_account_holder'),
        ]);
    }

    public function rules(): array
    {
        return [
            'refund_bank_name' => ['required', 'string', 'min:2', 'max:100'],
            'refund_account_number' => ['required', 'regex:/^[0-9]{6,30}$/'],
            'refund_account_holder' => ['required', 'string', 'min:2', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'refund_bank_name.required' => 'Nama bank atau e-wallet tujuan refund wajib diisi.',
            'refund_bank_name.min' => 'Nama bank atau e-wallet minimal :min karakter.',
            'refund_bank_name.max' => 'Nama bank atau e-wallet maksimal :max karakter.',
            'refund_account_number.required' => 'Nomor rekening atau nomor e-wallet tujuan wajib diisi.',
            'refund_account_number.regex' => 'Nomor rekening / e-wallet hanya boleh berisi 6 sampai 30 digit angka.',
            'refund_account_holder.required' => 'Nama pemilik rekening / e-wallet wajib diisi.',
            'refund_account_holder.min' => 'Nama pemilik rekening minimal :min karakter.',
            'refund_account_holder.max' => 'Nama pemilik rekening maksimal :max karakter.',
        ];
    }
}
