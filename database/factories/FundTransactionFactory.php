<?php

namespace Database\Factories;

use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FundTransaction>
 */
class FundTransactionFactory extends Factory
{
    protected $model = FundTransaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'donation_program_id' => null,
            'created_by' => User::factory(),
            'transaction_code' => 'TXN-'.date('Ymd').'-'.strtoupper(Str::random(5)),
            'type' => 'credit_donation',
            'amount' => 5000000.00,
            'balance_after' => 5000000.00,
            'reference_type' => null,
            'reference_id' => null,
            'description' => 'Saldo awal penerimaan donasi kas organisasi.',
            'transaction_date' => now(),
        ];
    }
}

