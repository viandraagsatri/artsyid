<?php

namespace App\Http\Requests\Artist;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class StoreDynamicInvoiceRequest extends FormRequest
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
        if (is_string($this->input('title'))) {
            $this->merge([
                'title' => trim($this->input('title')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'qty' => ['required', 'integer', 'min:1', 'max:10'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Nama biaya add-on tambahan wajib diisi.',
            'title.string' => 'Format nama biaya tambahan tidak valid.',
            'title.min' => 'Nama biaya tambahan minimal 3 karakter.',
            'title.max' => 'Nama biaya tambahan maksimal 150 karakter.',
            'qty.required' => 'Jumlah unit add-on wajib diisi.',
            'qty.integer' => 'Jumlah unit add-on harus berupa angka bulat.',
            'qty.min' => 'Jumlah unit minimal 1.',
            'qty.max' => 'Jumlah unit maksimal 10.',
            'price.required' => 'Harga satuan biaya tambahan wajib diisi.',
            'price.integer' => 'Harga satuan harus berupa angka bulat rupiah.',
            'price.min' => 'Harga satuan minimal Rp 1.000.',
            'price.max' => 'Harga satuan maksimal Rp 100.000.000.',
        ];
    }
}
