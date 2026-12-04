<?php

namespace App\Http\Requests\Beneficiary;

use Illuminate\Foundation\Http\FormRequest;

class UploadBeneficiaryDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document_type' => ['required', 'string', 'in:ktp,kk,sktm,house_photo,electricity_bill,salary_slip,medical_letter'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'file' => ['required', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'document_type.required' => 'Jenis dokumen wajib dipilih.',
            'document_type.in' => 'Jenis dokumen harus salah satu dari: ktp, kk, sktm, house_photo, electricity_bill, salary_slip, medical_letter.',
            'file.required' => 'Berkas dokumen wajib dilampirkan.',
            'file.mimes' => 'Format berkas harus berupa gambar (jpeg, png, jpg) atau PDF.',
            'file.max' => 'Ukuran berkas maksimal adalah 5 MB.',
        ];
    }
}

