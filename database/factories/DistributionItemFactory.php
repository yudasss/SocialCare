<?php

namespace Database\Factories;

use App\Models\AssistanceDistribution;
use App\Models\DistributionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DistributionItem>
 */
class DistributionItemFactory extends Factory
{
    protected $model = DistributionItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assistance_distribution_id' => AssistanceDistribution::factory(),
            'donation_item_id' => null,
            'item_name' => 'Paket Sembako Sejahtera (Beras 10kg, Minyak 2L, Gula 2kg)',
            'quantity' => 1.00,
            'unit' => 'paket',
            'notes' => 'Diserahkan langsung dalam kondisi baik.',
        ];
    }
}

