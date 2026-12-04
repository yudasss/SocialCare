<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminDonorResource extends JsonResource
{
    /**
     * Transformasi daftar ringkasan donatur bagi admin.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone_number' => $this->profile?->phone_number,
            'city' => $this->profile?->city,
            'province' => $this->profile?->province,
            'avatar_url' => $this->profile?->avatar_url,
            'total_donations_count' => $this->total_donations_count ?? 0,
            'total_donated_amount' => $this->total_donated_amount ?? 0.00,
            'last_donation_date' => $this->last_donation_date ? \Carbon\Carbon::parse($this->last_donation_date)->toIso8601String() : null,
            'registered_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

