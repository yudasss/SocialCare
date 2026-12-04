<?php

namespace Database\Factories;

use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DonationItem>
 */
class DonationItemFactory extends Factory
{
    protected $model = DonationItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory(),
            'item_category_id' => ItemCategory::factory(),
            'item_name' => fake()->words(2, true),
            'quantity' => 10,
            'unit' => 'pcs',
            'estimated_value' => 500000.00,
            'condition' => 'good',
            'storage_location' => null,
            'distributed_quantity' => 0.00,
            'status' => 'received',
            'notes' => 'Barang dalam kondisi baik.',
        ];
    }
}

