<?php

namespace Database\Factories;

use App\Models\AssistanceApplication;
use App\Models\BeneficiaryAssessment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BeneficiaryAssessment>
 */
class BeneficiaryAssessmentFactory extends Factory
{
    protected $model = BeneficiaryAssessment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assistance_application_id' => AssistanceApplication::factory(),
            'assessor_id' => User::factory(),
            'final_score' => 85.00,
            'eligibility_decision' => 'eligible',
            'assessment_summary' => 'Berdasarkan hasil survei lapangan dan verifikasi dokumen, pemohon sangat layak menerima bantuan.',
            'assessed_at' => now(),
        ];
    }
}

