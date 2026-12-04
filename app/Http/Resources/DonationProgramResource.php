<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DonationProgramResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'description' => $this->description,
            'target_amount' => (float) $this->target_amount,
            'collected_amount' => (float) $this->collected_amount,
            'progress_percentage' => $this->progress_percentage,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'days_remaining' => $this->days_remaining,
            'is_expired' => $this->is_expired,
            'status' => $this->status,
            'is_published' => $this->is_published,
            'is_urgent' => $this->is_urgent,
            'featured_image_url' => $this->featured_image_url,
            'category' => new DonationCategoryResource($this->whenLoaded('category')),
            'organization' => new OrganizationResource($this->whenLoaded('organization')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

