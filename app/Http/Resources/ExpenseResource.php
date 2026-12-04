<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    /**
     * Transformasi data pengeluaran ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'donation_program_id' => $this->donation_program_id,
            'expense_category_id' => $this->expense_category_id,
            'expense_code' => $this->expense_code,
            'amount' => (float) $this->amount,
            'expense_date' => $this->expense_date?->format('Y-m-d'),
            'paid_to' => $this->paid_to,
            'description' => $this->description,
            'status' => $this->status,
            'receipt_file_path' => $this->receipt_file_path,
            'receipt_file_url' => $this->receipt_file_url,
            'category' => $this->whenLoaded('category', function () {
                return $this->category ? [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'code' => $this->category->code,
                ] : null;
            }),
            'program' => $this->whenLoaded('program', function () {
                return $this->program ? [
                    'id' => $this->program->id,
                    'title' => $this->program->title,
                    'slug' => $this->program->slug,
                ] : null;
            }),
            'creator' => $this->whenLoaded('creator', function () {
                return $this->creator ? [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                    'email' => $this->creator->email,
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

