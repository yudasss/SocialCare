<?php

namespace App\Http\Requests\Donation;

use Illuminate\Foundation\Http\FormRequest;

class CreateMoneyDonationRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pembuatan transaksi donasi uang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'donor_name' => ['nullable', 'string', 'max:255'],
            'donor_email' => ['nullable', 'email', 'max:255'],
            'donor_phone' => ['nullable', 'string', 'max:30'],
            'is_anonymous' => ['nullable', 'boolean'],
            'nominal_amount' => ['required', 'numeric', 'min:10000'],
            'payment_method' => ['required', 'string', 'in:manual_bank_transfer,qris,payment_gateway,bca_va,bni_va,bri_va,mandiri_va,gopay,shopeepay'],
            'donor_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Pesan validasi kustom dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'organization_id.required' => 'Organisasi tujuan donasi wajib dipilih.',
            'organization_id.exists' => 'Organisasi yang dipilih tidak ditemukan dalam sistem.',
            'donation_program_id.exists' => 'Program donasi yang dipilih tidak ditemukan.',
            'nominal_amount.required' => 'Nominal donasi wajib diisi.',
            'nominal_amount.min' => 'Nominal donasi minimal adalah Rp 10.000.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran harus salah satu dari: qris, bca_va, bni_va, bri_va, mandiri_va, gopay, shopeepay, atau manual_bank_transfer.',
        ];
    }
}

