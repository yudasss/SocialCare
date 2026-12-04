<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class RecordAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'final_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'eligibility_decision' => ['required', 'string', 'in:eligible,ineligible,pending_data'],
            'assessment_summary' => ['required', 'string', 'max:5000'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'final_score.required' => 'Skor kelayakan akhir wajib diisi.',
            'eligibility_decision.required' => 'Keputusan kelayakan wajib dipilih (eligible, ineligible, atau pending_data).',
            'assessment_summary.required' => 'Ringkasan pertimbangan penilaian wajib diuraikan.',
        ];
    }
}

