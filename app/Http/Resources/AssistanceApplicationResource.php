<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssistanceApplicationResource extends JsonResource
{
    /**
     * Transformasi data pengajuan bantuan sosial ke JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'application_code' => $this->application_code,
            'submission_date' => $this->submission_date?->format('Y-m-d'),
            'requested_amount' => (float) $this->requested_amount,
            'approved_amount' => $this->approved_amount !== null ? (float) $this->approved_amount : null,
            'urgency_level' => $this->urgency_level,
            'reason_of_need' => $this->reason_of_need,
            'status' => $this->status,
            'officer_notes' => $this->officer_notes,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reviewer' => $this->whenLoaded('reviewer', function () {
                return $this->reviewer ? [
                    'id' => $this->reviewer->id,
                    'name' => $this->reviewer->name,
                ] : null;
            }),
            'beneficiary' => $this->whenLoaded('beneficiary', function () {
                return $this->beneficiary ? [
                    'id' => $this->beneficiary->id,
                    'nik' => $this->beneficiary->nik,
                    'full_name' => $this->beneficiary->full_name,
                    'phone_number' => $this->beneficiary->phone_number,
                    'city' => $this->beneficiary->city,
                    'district' => $this->beneficiary->district,
                ] : null;
            }),
            'assistance_type' => $this->whenLoaded('assistanceType', function () {
                return $this->assistanceType ? [
                    'id' => $this->assistanceType->id,
                    'name' => $this->assistanceType->name,
                    'slug' => $this->assistanceType->slug,
                    'category' => $this->assistanceType->category,
                    'standard_amount' => (float) $this->assistanceType->standard_amount,
                ] : null;
            }),
            'donation_program' => $this->whenLoaded('donationProgram', function () {
                return $this->donationProgram ? [
                    'id' => $this->donationProgram->id,
                    'title' => $this->donationProgram->title,
                    'slug' => $this->donationProgram->slug,
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

