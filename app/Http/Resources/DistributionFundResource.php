<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistributionFundResource extends JsonResource
{
    /**
     * Transformasi data pencairan dana penyaluran ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assistance_distribution_id' => $this->assistance_distribution_id,
            'amount' => (float) $this->amount,
            'payment_method' => $this->payment_method,
            'disbursement_reference' => $this->disbursement_reference,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

