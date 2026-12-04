<?php

namespace Database\Factories;

use App\Models\Donation;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Donation>
 */
class DonationFactory extends Factory
{
    protected $model = Donation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'donation_program_id' => DonationProgram::factory(),
            'user_id' => User::factory(),
            'donation_code' => 'DON-'.strtoupper(Str::random(10)),
            'type' => 'money',
            'donor_name' => fake()->name(),
            'donor_email' => fake()->safeEmail(),
            'donor_phone' => fake()->phoneNumber(),
            'is_anonymous' => false,
            'status' => 'verified',
            'donor_notes' => 'Semoga berkah dan bermanfaat.',
            'verified_at' => now(),
        ];
    }

    /**
     * State untuk donasi pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    /**
     * State untuk donasi anonim.
     */
    public function anonymous(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_anonymous' => true,
        ]);
    }
}

