<?php

namespace Database\Factories;

use App\Models\DonationProgram;
use App\Models\FundAllocation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FundAllocation>
 */
class FundAllocationFactory extends Factory
{
    protected $model = FundAllocation::class;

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
            'allocation_code' => 'ALC-'.date('Ymd').'-'.strtoupper(Str::random(5)),
            'allocated_amount' => 1000000.00,
            'allocation_date' => now()->toDateString(),
            'purpose' => 'Alokasi paket sembako tahap 1 bagi warga lansia.',
            'approved_by' => User::factory(),
        ];
    }
}

