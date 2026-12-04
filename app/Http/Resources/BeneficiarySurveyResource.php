<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeneficiarySurveyResource extends JsonResource
{
    /**
     * Transformasi model survei lapangan ke JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assistance_application_id' => $this->assistance_application_id,
            'surveyor' => $this->whenLoaded('surveyor', function () {
                return $this->surveyor ? [
                    'id' => $this->surveyor->id,
                    'name' => $this->surveyor->name,
                    'email' => $this->surveyor->email,
                ] : null;
            }),
            'survey_date' => $this->survey_date?->format('Y-m-d'),
            'location_address' => $this->location_address,
            'housing_score' => (float) $this->housing_score,
            'economic_score' => (float) $this->economic_score,
            'total_score' => (float) $this->total_score,
            'recommendation' => $this->recommendation,
            'field_findings' => $this->field_findings,
            'survey_photos' => $this->survey_photos ?? [],
            'survey_photo_urls' => $this->survey_photo_urls ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

