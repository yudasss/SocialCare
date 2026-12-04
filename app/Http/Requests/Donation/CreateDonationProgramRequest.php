<?php

namespace App\Http\Requests\Donation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateDonationProgramRequest extends FormRequest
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
        return [
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'donation_category_id' => ['required', 'exists:donation_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'target_amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'active', 'completed', 'suspended'])],
            'is_published' => ['nullable', 'boolean'],
            'is_urgent' => ['nullable', 'boolean'],
            'featured_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donation_category_id.required' => 'Kategori program donasi wajib dipilih.',
            'donation_category_id.exists' => 'Kategori donasi yang dipilih tidak valid.',
            'title.required' => 'Judul program donasi wajib diisi.',
            'description.required' => 'Deskripsi program donasi wajib diisi.',
            'target_amount.required' => 'Target dana donasi wajib diisi.',
            'target_amount.numeric' => 'Target dana harus berupa angka.',
            'start_date.required' => 'Tanggal mulai program donasi wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai program tidak boleh mendahului tanggal mulai.',
            'featured_image.image' => 'File gambar unggulan harus berformat gambar (jpeg, png, jpg, webp).',
            'featured_image.max' => 'Ukuran gambar unggulan maksimal 2MB.',
        ];
    }
}

