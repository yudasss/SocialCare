<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MoneyDonationResource extends JsonResource
{
    /**
     * Transformasi data transaksi donasi uang ke array JSON.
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
            'donor_notes' => $this->donor_notes,
            'program' => $this->whenLoaded('program', function () {
                return $this->program ? [
                    'id' => $this->program->id,
                    'title' => $this->program->title,
                    'slug' => $this->program->slug,
                    'target_amount' => (float) $this->program->target_amount,
                    'collected_amount' => (float) $this->program->collected_amount,
                    'progress_percentage' => $this->program->progress_percentage,
                ] : null;
            }),
            'organization' => $this->whenLoaded('organization', function () {
                return $this->organization ? [
                    'id' => $this->organization->id,
                    'name' => $this->organization->name,
                    'slug' => $this->organization->slug,
                    'bank_accounts' => $this->organization->settings['bank_accounts'] ?? [],
                ] : null;
            }),
            'payment' => $this->whenLoaded('payment', function () {
                if (! $this->payment) {
                    return null;
                }

                $payload = $this->payment->gateway_payload ?: [];

                return [
                    'payment_method' => $this->payment->payment_method,
                    'payment_gateway' => $this->payment->payment_gateway,
                    'gateway_reference' => $this->payment->gateway_reference,
                    'nominal_amount' => (float) $this->payment->nominal_amount,
                    'unique_code' => $this->payment->unique_code,
                    'total_amount' => (float) $this->payment->total_amount,
                    'payment_status' => $this->payment->payment_status,
                    'payment_proof_url' => $this->payment->payment_proof_url,
                    'paid_at' => $this->payment->paid_at?->toIso8601String(),
                    'expired_at' => $this->payment->expired_at?->toIso8601String(),
                    'qr_string' => $payload['qr_string'] ?? null,
                    'qr_url' => $payload['qr_url'] ?? null,
                    'va_number' => $payload['va_number'] ?? null,
                    'bank_code' => $payload['bank_code'] ?? null,
                    'deep_link' => $payload['deep_link'] ?? null,
                    'instructions' => $payload['instructions'] ?? ($this->payment->unique_code > 0
                        ? ["Silakan transfer tepat sebesar Rp ".number_format($this->payment->total_amount, 0, ',', '.')." (termasuk kode unik {$this->payment->unique_code}) ke rekening tujuan."]
                        : ["Silakan selesaikan pembayaran sebesar Rp ".number_format($this->payment->total_amount, 0, ',', '.')."."]),
                    'gateway_payload' => $payload,
                ];
            }),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'verified_by' => $this->whenLoaded('verifiedByUser', fn () => $this->verifiedByUser?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

