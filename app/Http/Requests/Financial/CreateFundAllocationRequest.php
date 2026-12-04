<?php

namespace App\Http\Requests\Financial;

use Illuminate\Foundation\Http\FormRequest;

class CreateFundAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'donation_program_id' => ['required', 'integer', 'exists:donation_programs,id'],
            'allocated_amount' => ['required', 'numeric', 'min:1'],
            'allocation_date' => ['required', 'date'],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'donation_program_id.required' => 'Program donasi sumber alokasi dana wajib dipilih.',
            'allocated_amount.required' => 'Nominal alokasi dana wajib diisi.',
            'allocated_amount.min' => 'Nominal alokasi dana minimal Rp 1.',
            'allocation_date.required' => 'Tanggal alokasi dana wajib diisi.',
            'purpose.required' => 'Tujuan peruntukan alokasi dana wajib diisi.',
        ];
    }
}

