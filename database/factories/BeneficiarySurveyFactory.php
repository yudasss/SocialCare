<?php

namespace Database\Factories;

use App\Models\AssistanceApplication;
use App\Models\BeneficiarySurvey;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BeneficiarySurvey>
 */
class BeneficiarySurveyFactory extends Factory
{
    protected $model = BeneficiarySurvey::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assistance_application_id' => AssistanceApplication::factory(),
            'surveyor_id' => User::factory(),
            'survey_date' => now()->toDateString(),
            'location_address' => fake()->address(),
            'housing_score' => 35.00,
            'economic_score' => 45.00,
            'total_score' => 80.00,
            'recommendation' => 'highly_recommended',
            'field_findings' => 'Kondisi rumah semi permanen, dinding triplek, lantai semen rusak, dan kepala keluarga sakit.',
            'survey_photos' => ['survey_photos/sample1.jpg', 'survey_photos/sample2.jpg'],
        ];
    }
}

