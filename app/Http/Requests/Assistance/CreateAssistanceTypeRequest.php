<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class CreateAssistanceTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:cash,goods,service'],
            'standard_amount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'required_documents' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis bantuan sosial wajib diisi.',
            'category.required' => 'Kategori bantuan wajib dipilih (cash, goods, service).',
            'category.in' => 'Kategori bantuan harus berupa cash, goods, atau service.',
        ];
    }
}

