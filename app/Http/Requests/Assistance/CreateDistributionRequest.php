<?php

namespace App\Http\Requests\Assistance;

use Illuminate\Foundation\Http\FormRequest;

class CreateDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'distribution_date' => ['required', 'date'],
            'channel' => ['required', 'string', 'in:cash,bank_transfer,direct_goods,courier'],
            'status' => ['nullable', 'string', 'in:planned,in_transit,completed,failed'],
            'officer_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'handover_proof' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'recipient_signature' => ['nullable', 'file', 'mimes:jpeg,png,jpg', 'max:3072'],
            'items' => ['nullable', 'array'],
            'items.*.donation_item_id' => ['nullable', 'integer', 'exists:donation_items,id'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required_with:items', 'string', 'max:30'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'funds' => ['nullable', 'array'],
            'funds.*.amount' => ['required_with:funds', 'numeric', 'min:1'],
            'funds.*.payment_method' => ['required_with:funds', 'string', 'in:cash,bank_transfer'],
            'funds.*.disbursement_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'distribution_date.required' => 'Tanggal rencana / pelaksanaan penyaluran wajib diisi.',
            'channel.required' => 'Kanal penyaluran bantuan wajib dipilih (cash, bank_transfer, direct_goods, atau courier).',
            'channel.in' => 'Kanal penyaluran tidak valid.',
            'items.*.item_name.required_with' => 'Nama item barang bantuan wajib diisi.',
            'items.*.quantity.required_with' => 'Jumlah barang bantuan wajib diisi minimal 0.01.',
            'items.*.unit.required_with' => 'Satuan barang bantuan wajib diisi.',
            'funds.*.amount.required_with' => 'Nominal dana bantuan wajib diisi minimal 1.',
            'funds.*.payment_method.required_with' => 'Metode pencairan dana wajib dipilih (cash atau bank_transfer).',
        ];
    }
}

