<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DonorHistoryResource extends JsonResource
{
    /**
     * Transformasi riwayat donasi pengguna menjadi array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donation_code' => $this->donation_code,
            'type' => $this->type,
            'status' => $this->status,
            'is_anonymous' => (bool) $this->is_anonymous,
            'donor_name' => $this->is_anonymous ? 'Hamba Allah (Anonim)' : $this->donor_name,
            'donor_notes' => $this->donor_notes,
            'program' => $this->whenLoaded('program', function () {
                return $this->program ? [
                    'id' => $this->program->id,
                    'title' => $this->program->title,
                    'slug' => $this->program->slug,
                ] : null;
            }),
            'organization' => $this->whenLoaded('organization', function () {
                return $this->organization ? [
                    'id' => $this->organization->id,
                    'name' => $this->organization->name,
                    'slug' => $this->organization->slug,
                ] : null;
            }),
            'payment' => $this->whenLoaded('payment', function () {
                return $this->payment ? [
                    'payment_method' => $this->payment->payment_method,
                    'nominal_amount' => (float) $this->payment->nominal_amount,
                    'unique_code' => $this->payment->unique_code,
                    'total_amount' => (float) $this->payment->total_amount,
                    'payment_status' => $this->payment->payment_status,
                    'payment_proof_url' => $this->payment->payment_proof_url,
                    'paid_at' => $this->payment->paid_at?->toIso8601String(),
                ] : null;
            }),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

