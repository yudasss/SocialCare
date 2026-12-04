<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeneficiaryResource extends JsonResource
{
    /**
     * Transformasi data induk penerima bantuan sosial ke JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canViewUnmasked = $user && (
            $user->isSuperAdmin() ||
            $user->hasRole(\App\Enums\RoleEnum::ADMIN_ORGANISASI->value) ||
            $user->hasRole(\App\Enums\RoleEnum::PETUGAS_SOSIAL->value) ||
            $user->hasRole(\App\Enums\RoleEnum::AUDITOR->value) ||
            (int) $user->id === (int) $this->user_id
        );

        $maskedNik = function (?string $val) use ($canViewUnmasked): ?string {
            if (! $val || $canViewUnmasked) {
                return $val;
            }
            return strlen($val) >= 10 ? substr($val, 0, 6) . '******' . substr($val, -4) : '************';
        };

        $maskedPhone = function (?string $val) use ($canViewUnmasked): ?string {
            if (! $val || $canViewUnmasked) {
                return $val;
            }
            return strlen($val) >= 7 ? substr($val, 0, 4) . '****' . substr($val, -3) : '********';
        };

        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'nik' => $maskedNik($this->nik),
            'family_card_number' => $maskedNik($this->family_card_number),
            'full_name' => $this->full_name,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'age' => $this->age,
            'phone_number' => $maskedPhone($this->phone_number),
            'address' => $this->address,
            'rt_rw' => $this->rt_rw,
            'village' => $this->village,
            'district' => $this->district,
            'city' => $this->city,
            'province' => $this->province,
            'postal_code' => $this->postal_code,
            'occupation' => $this->occupation,
            'monthly_income' => (float) $this->monthly_income,
            'dependents_count' => $this->dependents_count,
            'housing_status' => $this->housing_status,
            'status' => $this->status,
            'assigned_worker' => $this->whenLoaded('assignedWorker', function () {
                return $this->assignedWorker ? [
                    'id' => $this->assignedWorker->id,
                    'name' => $this->assignedWorker->name,
                    'email' => $this->assignedWorker->email,
                ] : null;
            }),
            'families' => BeneficiaryFamilyResource::collection($this->whenLoaded('families')),
            'documents' => BeneficiaryDocumentResource::collection($this->whenLoaded('documents')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

