<?php

namespace App\Events;

use App\Models\AssistanceApplication;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $applicationId;
    public string $applicationCode;
    public int $organizationId;
    public ?int $beneficiaryUserId;
    public string $previousStatus;
    public string $newStatus;
    public ?string $notes;
    public string $updatedAt;

    /**
     * Create a new event instance.
     */
    public function __construct(
        AssistanceApplication $application,
        string $previousStatus,
        string $newStatus,
        ?string $notes = null
    ) {
        $this->applicationId = $application->id;
        $this->applicationCode = $application->application_code;
        $this->organizationId = (int) $application->organization_id;
        $this->beneficiaryUserId = $application->beneficiary?->user_id;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus;
        $this->notes = $notes;
        $this->updatedAt = ($application->updated_at ?? now())->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [];

        // Private Channel User: Notifikasi personal penerima bantuan (mustahik)
        if ($this->beneficiaryUserId) {
            $channels[] = new PrivateChannel("user.{$this->beneficiaryUserId}");
        }

        // Private Channel Organization: Petugas sosial & Admin yayasan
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
        return 'ApplicationStatusUpdated';
    }

    /**
     * Get the data to broadcast. Anti Data Leak: Tanpa NIK, KK, atau alamat sensitif.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'application_id' => $this->applicationId,
            'application_code' => $this->applicationCode,
            'organization_id' => $this->organizationId,
            'previous_status' => $this->previousStatus,
            'new_status' => $this->newStatus,
            'notes' => $this->notes,
            'updated_at' => $this->updatedAt,
            'event' => 'application.status_updated',
        ];
    }
}
