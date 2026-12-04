<?php

namespace Database\Factories;

use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AssistanceDistribution>
 */
class AssistanceDistributionFactory extends Factory
{
    protected $model = AssistanceDistribution::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'assistance_application_id' => AssistanceApplication::factory(),
            'officer_id' => User::factory(),
            'distribution_code' => 'DIST-'.date('Ymd').'-'.strtoupper(Str::random(5)),
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'planned',
            'handover_proof_path' => null,
            'recipient_signature_path' => null,
            'notes' => 'Rencana penyaluran bantuan ke lokasi penerima bantuan.',
        ];
    }
}

