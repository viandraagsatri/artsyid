<?php

namespace App\Http\Requests\User;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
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
        $rawTip = $this->input('tip_amount');
        $normalizedTip = ($rawTip === null || (is_string($rawTip) && trim($rawTip) === ''))
            ? 0
            : $rawTip;

        $rawComment = $this->input('comment');
        $normalizedComment = is_string($rawComment) ? trim($rawComment) : null;

        $this->merge([
            'tip_amount' => $normalizedTip,
            'comment' => $normalizedComment === '' ? null : $normalizedComment,
        ]);
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'tip_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'review_order_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Rating bintang wajib dipilih (1 sampai 5).',
            'rating.integer' => 'Format rating tidak valid.',
            'rating.min' => 'Rating minimal adalah 1 bintang.',
            'rating.max' => 'Rating maksimal adalah 5 bintang.',
            'comment.string' => 'Teks ulasan harus berupa teks yang valid.',
            'comment.max' => 'Ulasan maksimal 1.000 karakter.',
            'tip_amount.integer' => 'Nominal tip harus berupa angka bulat rupiah.',
            'tip_amount.min' => 'Nominal tip tidak boleh bernilai negatif.',
            'tip_amount.max' => 'Nominal tip maksimal Rp 100.000.000.',
        ];
    }
}
