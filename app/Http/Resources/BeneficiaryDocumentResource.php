<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeneficiaryDocumentResource extends JsonResource
{
    /**
     * Transformasi berkas dokumen pendukung penerima bantuan.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'file_name' => $this->file_name,
            'file_url' => $this->file_url,
            'verification_status' => $this->verification_status,
            'notes' => $this->notes,
            'verified_by' => $this->whenLoaded('verifiedByUser', fn () => $this->verifiedByUser?->name),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

