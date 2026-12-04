<?php

namespace App\Http\Requests\Beneficiary;

use Illuminate\Foundation\Http\FormRequest;

class AssignWorkerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'worker_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'worker_id.required' => 'ID Petugas Sosial wajib dipilih.',
            'worker_id.exists' => 'Petugas Sosial tidak terdaftar dalam sistem.',
        ];
    }
}

