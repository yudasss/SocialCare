<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistributionItemResource extends JsonResource
{
    /**
     * Transformasi data item penyaluran ke array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assistance_distribution_id' => $this->assistance_distribution_id,
            'donation_item_id' => $this->donation_item_id,
            'item_name' => $this->item_name,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'notes' => $this->notes,
            'donation_item' => $this->whenLoaded('donationItem', function () {
                return $this->donationItem ? [
                    'id' => $this->donationItem->id,
                    'item_name' => $this->donationItem->item_name,
                    'condition' => $this->donationItem->condition,
                    'storage_location' => $this->donationItem->storage_location,
                ] : null;
            }),
        ];
    }
}

