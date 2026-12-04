<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDistributionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:planned,in_transit,completed,failed'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'handover_proof' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'recipient_signature' => ['nullable', 'file', 'mimes:jpeg,png,jpg', 'max:3072'],
            'recipient_signature_base64' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status penyaluran wajib dipilih (planned, in_transit, completed, atau failed).',
            'status.in' => 'Status penyaluran yang dipilih tidak valid.',
        ];
    }
}

