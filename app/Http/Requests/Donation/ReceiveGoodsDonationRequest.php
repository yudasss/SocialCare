<?php

namespace App\Http\Requests\Donation;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveGoodsDonationRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi konfirmasi penerimaan barang di gudang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required_with:items', 'integer', 'exists:donation_items,id'],
            'items.*.storage_location' => ['nullable', 'string', 'max:100'],
            'items.*.status' => ['nullable', 'string', 'in:received,in_storage,distributed,disposed'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0.1'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

