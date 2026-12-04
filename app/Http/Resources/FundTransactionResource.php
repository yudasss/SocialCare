<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundTransactionResource extends JsonResource
{
    /**
     * Transformasi data mutasi buku besar kas ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'donation_program_id' => $this->donation_program_id,
            'transaction_code' => $this->transaction_code,
            'type' => $this->type,
            'amount' => (float) $this->amount,
            'balance_after' => (float) $this->balance_after,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'description' => $this->description,
            'transaction_date' => $this->transaction_date?->toIso8601String(),
            'program' => $this->whenLoaded('program', function () {
                return $this->program ? [
                    'id' => $this->program->id,
                    'title' => $this->program->title,
                ] : null;
            }),
            'creator' => $this->whenLoaded('creator', function () {
                return $this->creator ? [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

