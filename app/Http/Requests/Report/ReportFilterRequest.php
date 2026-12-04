<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'status' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'channel' => ['nullable', 'string'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'assistance_type_id' => ['nullable', 'integer', 'exists:assistance_types,id'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ];
    }
}

