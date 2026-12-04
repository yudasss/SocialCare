<?php

namespace App\Events;

use App\Models\AssistanceDistribution;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AidDistributedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $distributionId;
    public string $distributionCode;
    public int $organizationId;
    public int $applicationId;
    public ?int $beneficiaryUserId;
    public string $channel;
    public string $status;
    public string $distributedAt;

    /**
     * Create a new event instance.
     */
    public function __construct(AssistanceDistribution $distribution)
    {
        $this->distributionId = $distribution->id;
        $this->distributionCode = $distribution->distribution_code;
        $this->organizationId = (int) $distribution->organization_id;
        $this->applicationId = (int) $distribution->assistance_application_id;
        $this->beneficiaryUserId = $distribution->application?->beneficiary?->user_id;
        $this->channel = $distribution->channel;
        $this->status = $distribution->status;
        $this->distributedAt = ($distribution->distribution_date ?? now())->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [];

        // Private Channel User: Notifikasi konfirmasi penerimaan bantuan kepada mustahik
        if ($this->beneficiaryUserId) {
            $channels[] = new PrivateChannel("user.{$this->beneficiaryUserId}");
        }

        // Private Channel Organization: Operasional yayasan & relawan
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
        return 'AidDistributed';
    }

    /**
     * Get the data to broadcast. Anti Data Leak: Tanpa data gambar tanda tangan mentah.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'distribution_id' => $this->distributionId,
            'distribution_code' => $this->distributionCode,
            'organization_id' => $this->organizationId,
            'application_id' => $this->applicationId,
            'channel' => $this->channel,
            'status' => $this->status,
            'distributed_at' => $this->distributedAt,
            'event' => 'aid.distributed',
        ];
    }
}
