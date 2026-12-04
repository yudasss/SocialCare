<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DonationItemResource extends JsonResource
{
    /**
     * Transformasi item barang donasi ke format array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_name' => $this->item_name,
            'category' => $this->whenLoaded('category', function () {
                return $this->category ? [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'slug' => $this->category->slug,
                ] : null;
            }),
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'estimated_value' => (float) $this->estimated_value,
            'condition' => $this->condition,
            'storage_location' => $this->storage_location,
            'distributed_quantity' => (float) $this->distributed_quantity,
            'remaining_quantity' => (float) $this->remaining_quantity,
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}

