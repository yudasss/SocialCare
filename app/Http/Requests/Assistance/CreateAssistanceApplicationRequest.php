<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class CreateAssistanceApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'beneficiary_id' => ['nullable', 'integer', 'exists:beneficiaries,id'],
            'assistance_type_id' => ['required', 'integer', 'exists:assistance_types,id'],
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'requested_amount' => ['nullable', 'numeric', 'min:0'],
            'urgency_level' => ['nullable', 'string', 'in:low,medium,high,emergency'],
            'reason_of_need' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'organization_id.required' => 'Organisasi tujuan permohonan bantuan wajib dipilih.',
            'assistance_type_id.required' => 'Jenis bantuan sosial wajib dipilih.',
            'assistance_type_id.exists' => 'Jenis bantuan sosial tidak ditemukan.',
            'reason_of_need.required' => 'Alasan latar belakang kebutuhan bantuan wajib diuraikan.',
        ];
    }
}

