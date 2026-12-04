<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundAllocationResource extends JsonResource
{
    /**
     * Transformasi data alokasi dana program ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'donation_program_id' => $this->donation_program_id,
            'allocation_code' => $this->allocation_code,
            'allocated_amount' => (float) $this->allocated_amount,
            'allocation_date' => $this->allocation_date?->format('Y-m-d'),
            'purpose' => $this->purpose,
            'program' => $this->whenLoaded('program', function () {
                return $this->program ? [
                    'id' => $this->program->id,
                    'title' => $this->program->title,
                    'slug' => $this->program->slug,
                    'collected_amount' => (float) $this->program->collected_amount,
                ] : null;
            }),
            'approver' => $this->whenLoaded('approver', function () {
                return $this->approver ? [
                    'id' => $this->approver->id,
                    'name' => $this->approver->name,
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

