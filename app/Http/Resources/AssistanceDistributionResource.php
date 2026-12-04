<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssistanceDistributionResource extends JsonResource
{
    /**
     * Transformasi data penyaluran bantuan sosial ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'distribution_code' => $this->distribution_code,
            'assistance_application_id' => $this->assistance_application_id,
            'distribution_date' => $this->distribution_date?->format('Y-m-d'),
            'channel' => $this->channel,
            'status' => $this->status,
            'handover_proof_path' => $this->handover_proof_path,
            'handover_proof_url' => $this->handover_proof_url,
            'recipient_signature_path' => $this->recipient_signature_path,
            'recipient_signature_url' => $this->recipient_signature_url,
            'notes' => $this->notes,
            'officer' => $this->whenLoaded('officer', function () {
                return $this->officer ? [
                    'id' => $this->officer->id,
                    'name' => $this->officer->name,
                    'email' => $this->officer->email,
                ] : null;
            }),
            'application' => $this->whenLoaded('application', function () {
                return $this->application ? [
                    'id' => $this->application->id,
                    'application_code' => $this->application->application_code,
                    'status' => $this->application->status,
                    'approved_amount' => $this->application->approved_amount !== null ? (float) $this->application->approved_amount : null,
                    'beneficiary' => $this->application->relationLoaded('beneficiary') && $this->application->beneficiary ? [
                        'id' => $this->application->beneficiary->id,
                        'nik' => $this->application->beneficiary->nik,
                        'full_name' => $this->application->beneficiary->full_name,
                        'phone_number' => $this->application->beneficiary->phone_number,
                        'address' => $this->application->beneficiary->address,
                        'city' => $this->application->beneficiary->city,
                    ] : null,
                ] : null;
            }),
            'items' => DistributionItemResource::collection($this->whenLoaded('items')),
            'funds' => DistributionFundResource::collection($this->whenLoaded('funds')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

