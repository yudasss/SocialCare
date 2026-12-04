<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class RecordSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'survey_date' => ['nullable', 'date', 'before_or_equal:today'],
            'location_address' => ['nullable', 'string', 'max:1000'],
            'housing_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'economic_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'total_score' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'recommendation' => ['required', 'string', 'in:highly_recommended,recommended,consideration,not_recommended'],
            'field_findings' => ['required', 'string', 'max:5000'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'housing_score.required' => 'Skor kondisi tempat tinggal wajib diisi.',
            'economic_score.required' => 'Skor kondisi ekonomi wajib diisi.',
            'recommendation.required' => 'Rekomendasi survei wajib ditentukan.',
            'field_findings.required' => 'Temuan hasil survei lapangan wajib diuraikan.',
        ];
    }
}

