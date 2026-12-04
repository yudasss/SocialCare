<?php

namespace App\Http\Requests\Beneficiary;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBeneficiaryRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pembaruan data penerima bantuan sosial.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nik' => ['sometimes', 'required', 'string', 'size:16', 'regex:/^[0-9]+$/'],
            'family_card_number' => ['nullable', 'string', 'size:16', 'regex:/^[0-9]+$/'],
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'gender' => ['sometimes', 'required', 'string', 'in:male,female'],
            'birth_date' => ['sometimes', 'required', 'date', 'before:today'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'required', 'string', 'max:1000'],
            'rt_rw' => ['nullable', 'string', 'max:20'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'required', 'string', 'max:100'],
            'province' => ['sometimes', 'required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'monthly_income' => ['nullable', 'numeric', 'min:0'],
            'dependents_count' => ['nullable', 'integer', 'min:0'],
            'housing_status' => ['nullable', 'string', 'in:owned,rented,staying_with_relatives,homeless'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'families' => ['nullable', 'array'],
            'families.*.nik' => ['nullable', 'string', 'size:16'],
            'families.*.full_name' => ['required_with:families', 'string', 'max:255'],
            'families.*.relationship' => ['required_with:families', 'string', 'max:50'],
            'families.*.gender' => ['required_with:families', 'in:male,female'],
            'families.*.birth_date' => ['nullable', 'date'],
            'families.*.is_dependent' => ['nullable', 'boolean'],
        ];
    }
}

