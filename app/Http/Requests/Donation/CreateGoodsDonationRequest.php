<?php

namespace App\Http\Requests\Donation;

use Illuminate\Foundation\Http\FormRequest;

class CreateGoodsDonationRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi inisiasi donasi barang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'delivery_method' => ['required', 'string', 'in:dropoff,courier'],
            'courier_name' => ['nullable', 'string', 'max:50'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'donor_name' => ['nullable', 'string', 'max:255'],
            'donor_email' => ['nullable', 'email', 'max:255'],
            'donor_phone' => ['nullable', 'string', 'max:30'],
            'is_anonymous' => ['nullable', 'boolean'],
            'donor_notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_category_id' => ['required', 'integer', 'exists:item_categories,id'],
            'items.*.item_name' => ['required', 'string', 'max:200'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.1'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.estimated_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.condition' => ['nullable', 'string', 'in:new,like_new,good,fair'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Pesan validasi kustom.
     */
    public function messages(): array
    {
        return [
            'organization_id.required' => 'Organisasi tujuan donasi wajib dipilih.',
            'delivery_method.required' => 'Metode pengantaran donasi wajib dipilih (dropoff atau courier).',
            'delivery_method.in' => 'Metode pengantaran harus dropoff atau courier.',
            'items.required' => 'Rincian barang donasi wajib dilampirkan minimal 1 item.',
            'items.min' => 'Rincian barang donasi minimal 1 item.',
            'items.*.item_name.required' => 'Nama barang donasi wajib diisi.',
            'items.*.quantity.required' => 'Jumlah barang wajib diisi.',
            'items.*.unit.required' => 'Satuan unit barang (contoh: pcs, kg, dus, paket) wajib diisi.',
        ];
    }
}

