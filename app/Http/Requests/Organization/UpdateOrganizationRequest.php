<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganizationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $orgId = $this->route('organization');
        $id = $orgId instanceof \App\Models\Organization ? $orgId->id : $orgId;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('organizations', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'legal_number' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in(['pending', 'active', 'suspended', 'inactive'])],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'bank_accounts' => ['nullable', 'array'],
            'settings' => ['nullable', 'array'],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama organisasi / yayasan wajib diisi.',
            'email.required' => 'Email organisasi wajib diisi.',
            'email.unique' => 'Email organisasi ini sudah terdaftar oleh yayasan lain.',
            'status.in' => 'Status organisasi tidak valid.',
            'logo.image' => 'File logo harus berupa gambar valid.',
            'logo.mimes' => 'Format logo harus berupa jpeg, png, jpg, webp, atau svg.',
            'logo.max' => 'Ukuran file logo maksimal 2MB.',
        ];
    }
}

