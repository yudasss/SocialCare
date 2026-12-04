<?php

namespace Database\Factories;

use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AssistanceApplication>
 */
class AssistanceApplicationFactory extends Factory
{
    protected $model = AssistanceApplication::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'beneficiary_id' => Beneficiary::factory(),
            'assistance_type_id' => AssistanceType::factory(),
            'donation_program_id' => null,
            'application_code' => 'APP-'.date('Ymd').'-'.strtoupper(Str::random(6)),
            'submission_date' => now()->toDateString(),
            'requested_amount' => 1500000.00,
            'approved_amount' => null,
            'urgency_level' => 'medium',
            'reason_of_need' => 'Membutuhkan bantuan untuk melunasi biaya berobat dan modal usaha kecil.',
            'status' => 'submitted',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'officer_notes' => null,
            'rejection_reason' => null,
        ];
    }
}

