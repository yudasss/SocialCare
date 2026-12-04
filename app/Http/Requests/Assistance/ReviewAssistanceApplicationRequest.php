<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class ReviewAssistanceApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:in_review,surveyed,approved,rejected,distributed,completed'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:1000'],
            'officer_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status review permohonan bantuan wajib dipilih.',
            'status.in' => 'Status review harus salah satu dari: in_review, surveyed, approved, rejected, distributed, atau completed.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib dicantumkan jika status permohonan ditolak (rejected).',
        ];
    }
}

