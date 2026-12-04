<?php

namespace App\Events;

use App\Models\Donation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DonationSettledEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $donationId;
    public string $donationCode;
    public ?int $organizationId;
    public ?int $donationProgramId;
    public string $type;
    public string $status;
    public float $nominalAmount;
    public ?int $donorUserId;
    public string $settledAt;

    /**
     * Create a new event instance.
     */
    public function __construct(Donation $donation)
    {
        $this->donationId = $donation->id;
        $this->donationCode = $donation->donation_code;
        $this->organizationId = $donation->organization_id;
        $this->donationProgramId = $donation->donation_program_id;
        $this->type = $donation->type;
        $this->status = $donation->status;
        $this->nominalAmount = (float) ($donation->payment?->nominal_amount ?? 0);
        $this->donorUserId = $donation->user_id;
        $this->settledAt = ($donation->verified_at ?? now())->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [];

        // Public Channel: Live agregasi donasi kampanye publik
        if ($this->donationProgramId) {
            $channels[] = new Channel("campaign.{$this->donationProgramId}");
        }

        // Private Channel User: Notifikasi personal donatur
        if ($this->donorUserId) {
            $channels[] = new PrivateChannel("user.{$this->donorUserId}");
        }

        // Private Channel Organization: Operasional yayasan (donasi masuk)
        if ($this->organizationId) {
            $channels[] = new PrivateChannel("organization.{$this->organizationId}");
        }

        return $channels;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'DonationSettled';
    }

    /**
     * Get the data to broadcast. Anti Data Leak: Tanpa NIK, telepon, atau kredensial perbankan.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'donation_id' => $this->donationId,
            'donation_code' => $this->donationCode,
            'organization_id' => $this->organizationId,
            'donation_program_id' => $this->donationProgramId,
            'type' => $this->type,
            'status' => $this->status,
            'nominal_amount' => $this->nominalAmount,
            'settled_at' => $this->settledAt,
            'event' => 'donation.settled',
        ];
    }
}
