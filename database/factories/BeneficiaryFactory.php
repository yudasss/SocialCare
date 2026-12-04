<?php

namespace Database\Factories;

use App\Models\Beneficiary;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Beneficiary>
 */
class BeneficiaryFactory extends Factory
{
    protected $model = Beneficiary::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => null,
            'nik' => fake()->unique()->numerify('317101############'),
            'family_card_number' => fake()->numerify('317101############'),
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->date('Y-m-d', '-20 years'),
            'phone_number' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'rt_rw' => '003/005',
            'village' => 'Kampung Melayu',
            'district' => 'Jatinegara',
            'city' => 'Jakarta Timur',
            'province' => 'DKI Jakarta',
            'postal_code' => '13320',
            'occupation' => 'Buruh Harian Lepas',
            'monthly_income' => 1200000.00,
            'dependents_count' => 3,
            'housing_status' => 'rented',
            'status' => 'pending',
            'assigned_to' => null,
        ];
    }

    /**
     * State untuk penerima bantuan terverifikasi.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'verified',
        ]);
    }
}

