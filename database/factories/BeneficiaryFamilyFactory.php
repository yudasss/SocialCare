<?php

namespace Database\Factories;

use App\Models\Beneficiary;
use App\Models\BeneficiaryFamily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BeneficiaryFamily>
 */
class BeneficiaryFamilyFactory extends Factory
{
    protected $model = BeneficiaryFamily::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'beneficiary_id' => Beneficiary::factory(),
            'nik' => fake()->numerify('317101############'),
            'full_name' => fake()->name(),
            'relationship' => fake()->randomElement(['Istri', 'Anak', 'Orang Tua']),
            'gender' => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->date('Y-m-d', '-10 years'),
            'education' => 'SMA/SMK',
            'occupation' => 'Pelajar',
            'is_dependent' => true,
        ];
    }
}

