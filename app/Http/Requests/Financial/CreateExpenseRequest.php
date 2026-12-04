<?php

namespace App\Http\Requests\Financial;

use Illuminate\Foundation\Http\FormRequest;

class CreateExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->can('finance.create') || $user->isSuperAdmin());
    }

    public function rules(): array
    {
        return [
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date'],
            'paid_to' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'status' => ['nullable', 'string', 'in:pending,approved,rejected'],
        ];
    }

    public function messages(): array
    {
        return [
            'expense_category_id.required' => 'Kategori pengeluaran wajib dipilih.',
            'expense_category_id.exists' => 'Kategori pengeluaran tidak ditemukan.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'paid_to.required' => 'Pihak penerima pembayaran wajib diisi.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'receipt_file.max' => 'Ukuran berkas bukti pengeluaran maksimal 5MB.',
        ];
    }
}

