<?php

namespace Database\Factories;

use App\Models\AssistanceDistribution;
use App\Models\DistributionFund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DistributionFund>
 */
class DistributionFundFactory extends Factory
{
    protected $model = DistributionFund::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assistance_distribution_id' => AssistanceDistribution::factory(),
            'fund_transaction_id' => null,
            'amount' => 500000.00,
            'payment_method' => 'cash',
            'disbursement_reference' => 'KW-'.now()->format('Ymd').'-001',
        ];
    }
}

