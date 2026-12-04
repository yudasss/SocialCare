<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeneficiaryAssessmentResource extends JsonResource
{
    /**
     * Transformasi model penilaian kelayakan formal ke JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assistance_application_id' => $this->assistance_application_id,
            'assessor' => $this->whenLoaded('assessor', function () {
                return $this->assessor ? [
                    'id' => $this->assessor->id,
                    'name' => $this->assessor->name,
                    'email' => $this->assessor->email,
                ] : null;
            }),
            'final_score' => (float) $this->final_score,
            'eligibility_decision' => $this->eligibility_decision,
            'assessment_summary' => $this->assessment_summary,
            'assessed_at' => $this->assessed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

