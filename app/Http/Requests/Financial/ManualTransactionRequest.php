<?php

namespace App\Http\Requests\Financial;

use Illuminate\Foundation\Http\FormRequest;

class ManualTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'type' => ['required', 'string', 'in:credit_donation,debit_distribution,debit_expense,reversal'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:2000'],
            'transaction_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis transaksi kas wajib dipilih (credit_donation, debit_distribution, debit_expense, reversal).',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.min' => 'Nominal transaksi minimal Rp 1.',
            'description.required' => 'Keterangan transaksi wajib diisi.',
        ];
    }
}

