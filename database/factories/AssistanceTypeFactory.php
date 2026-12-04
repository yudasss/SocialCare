<?php

namespace Database\Factories;

use App\Models\AssistanceType;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AssistanceType>
 */
class AssistanceTypeFactory extends Factory
{
    protected $model = AssistanceType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'organization_id' => Organization::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'category' => 'cash',
            'standard_amount' => 1000000.00,
            'description' => 'Program bantuan pemenuhan kebutuhan dasar masyarakat rentan.',
            'required_documents' => ['ktp', 'kk', 'sktm'],
            'is_active' => true,
        ];
    }
}

