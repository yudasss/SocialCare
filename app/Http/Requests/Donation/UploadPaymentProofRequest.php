<?php

namespace App\Http\Requests\Donation;

use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentProofRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pengunggahan bukti pembayaran.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'proof' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ];
    }

    /**
     * Pesan validasi kustom.
     */
    public function messages(): array
    {
        return [
            'proof.required' => 'Berkas bukti pembayaran wajib dilampirkan.',
            'proof.image' => 'Berkas bukti pembayaran harus berupa gambar.',
            'proof.mimes' => 'Format gambar yang diperbolehkan adalah: jpeg, png, jpg, atau webp.',
            'proof.max' => 'Ukuran gambar maksimal adalah 3 MB.',
        ];
    }
}

