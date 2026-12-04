<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DonorProfileResource extends JsonResource
{
    /**
     * Transformasi data profil donatur menjadi array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource['user'];
        $profile = $this->resource['profile'];
        $stats = $this->resource['statistics'] ?? [];

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
            'profile' => [
                'phone_number' => $profile?->phone_number,
                'gender' => $profile?->gender,
                'birth_date' => $profile?->birth_date?->format('Y-m-d'),
                'address' => $profile?->address,
                'city' => $profile?->city,
                'province' => $profile?->province,
                'postal_code' => $profile?->postal_code,
                'avatar_url' => $profile?->avatar_url,
                'bio' => $profile?->bio,
                'is_anonymous_default' => (bool) ($profile?->is_anonymous_default ?? false),
                'preferences' => $profile?->preferences ?? [],
            ],
            'statistics' => [
                'total_donations_count' => $stats['total_donations_count'] ?? 0,
                'total_donated_amount' => $stats['total_donated_amount'] ?? 0.00,
                'pending_donations_count' => $stats['pending_donations_count'] ?? 0,
                'campaigns_supported_count' => $stats['campaigns_supported_count'] ?? 0,
            ],
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}

