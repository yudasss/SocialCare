<?php

namespace App\Events;

use App\Models\FundTransaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LedgerEntryCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $transactionId;
    public int $organizationId;
    public string $type;
    public float $amount;
    public string $recordedAt;

    /**
     * Create a new event instance.
     */
    public function __construct(FundTransaction $transaction)
    {
        $this->transactionId = $transaction->id;
        $this->organizationId = (int) $transaction->organization_id;
        $this->type = $transaction->type;
        $this->amount = (float) $transaction->amount;
        $this->recordedAt = ($transaction->transaction_date ?? now())->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("organization.{$this->organizationId}"),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'LedgerEntryCreated';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'transaction_id' => $this->transactionId,
            'organization_id' => $this->organizationId,
            'type' => $this->type,
            'amount' => $this->amount,
            'recorded_at' => $this->recordedAt,
            'event' => 'ledger.entry_created',
        ];
    }
}
