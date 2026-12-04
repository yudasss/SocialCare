<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeneficiaryFamilyResource extends JsonResource
{
    /**
     * Transformasi anggota keluarga penerima bantuan.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nik' => $this->nik,
            'full_name' => $this->full_name,
            'relationship' => $this->relationship,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'education' => $this->education,
            'occupation' => $this->occupation,
            'is_dependent' => (bool) $this->is_dependent,
        ];
    }
}

