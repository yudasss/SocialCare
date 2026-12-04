<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoodsDonationResource extends JsonResource
{
    /**
     * Transformasi data transaksi donasi barang ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isOwner = $user && $this->user_id === $user->id;
        $isAdmin = $user && ($user->isSuperAdmin() || $user->hasRole('Admin Organisasi') || $user->hasRole('Petugas Sosial'));

        $displayName = ($this->is_anonymous && ! $isOwner && ! $isAdmin)
            ? 'Hamba Allah (Anonim)'
            : $this->donor_name;

        $displayEmail = ($this->is_anonymous && ! $isOwner && ! $isAdmin)
            ? null
            : $this->donor_email;

        $displayPhone = ($this->is_anonymous && ! $isOwner && ! $isAdmin)
            ? null
            : $this->donor_phone;

        return [
            'id' => $this->id,
            'donation_code' => $this->donation_code,
            'type' => $this->type,
            'status' => $this->status,
            'is_anonymous' => (bool) $this->is_anonymous,
            'donor_name' => $displayName,
            'donor_email' => $displayEmail,
            'donor_phone' => $displayPhone,
            'delivery_method' => $this->delivery_method,
            'courier_name' => $this->courier_name,
            'tracking_number' => $this->tracking_number,
            'donor_notes' => $this->donor_notes,
            'program' => $this->whenLoaded('program', function () {
                return $this->program ? [
                    'id' => $this->program->id,
                    'title' => $this->program->title,
                    'slug' => $this->program->slug,
                ] : null;
            }),
            'organization' => $this->whenLoaded('organization', function () {
                return $this->organization ? [
                    'id' => $this->organization->id,
                    'name' => $this->organization->name,
                    'slug' => $this->organization->slug,
                    'address' => $this->organization->address,
                    'city' => $this->organization->city,
                ] : null;
            }),
            'items' => DonationItemResource::collection($this->whenLoaded('items')),
            'received_at' => $this->received_at?->toIso8601String(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'verified_by' => $this->whenLoaded('verifiedByUser', fn () => $this->verifiedByUser?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

