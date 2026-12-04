<?php

namespace App\Events;

use App\Models\Complaint;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ComplaintCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $complaintId;
    public string $ticketCode;
    public ?int $organizationId;
    public ?int $userId;
    public string $category;
    public string $priority;
    public string $status;
    public string $createdAt;

    /**
     * Create a new event instance.
     */
    public function __construct(Complaint $complaint)
    {
        $this->complaintId = $complaint->id;
        $this->ticketCode = $complaint->ticket_code;
        $this->organizationId = $complaint->organization_id;
        $this->userId = $complaint->user_id;
        $this->category = $complaint->category;
        $this->priority = $complaint->priority;
        $this->status = $complaint->status;
        $this->createdAt = ($complaint->created_at ?? now())->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [];

        // Private Channel Organization: Pengaduan masuk ke yayasan terkait
        if ($this->organizationId) {
            $channels[] = new PrivateChannel("organization.{$this->organizationId}");
        }

        // Private Channel Platform: Super Admin Platform (eskalasi anti-conflict dan audit)
        $channels[] = new PrivateChannel('platform');

        // Private Channel User: Konfirmasi pelapor jika terdaftar
        if ($this->userId) {
            $channels[] = new PrivateChannel("user.{$this->userId}");
        }

        return $channels;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'ComplaintCreated';
    }

    /**
     * Get the data to broadcast. Anti Data Leak: Tanpa nama/nomor telepon pelapor untuk menjaga kerahasiaan whistleblowing.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'complaint_id' => $this->complaintId,
            'ticket_code' => $this->ticketCode,
            'organization_id' => $this->organizationId,
            'category' => $this->category,
            'priority' => $this->priority,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'event' => 'complaint.created',
        ];
    }
}
