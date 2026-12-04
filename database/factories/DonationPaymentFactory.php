<?php

namespace Database\Factories;

use App\Models\Donation;
use App\Models\DonationPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DonationPayment>
 */
class DonationPaymentFactory extends Factory
{
    protected $model = DonationPayment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nominal = 100000.00;
        $unique = 123;

        return [
            'donation_id' => Donation::factory(),
            'payment_method' => 'manual_bank_transfer',
            'nominal_amount' => $nominal,
            'unique_code' => $unique,
            'total_amount' => $nominal + $unique,
            'payment_status' => 'paid',
            'paid_at' => now(),
        ];
    }
}

