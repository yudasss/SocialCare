<?php

namespace Database\Factories;

use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DonationProgram>
 */
class DonationProgramFactory extends Factory
{
    protected $model = DonationProgram::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);
        $target = fake()->numberBetween(10000000, 100000000);
        $collected = fake()->numberBetween(0, $target);

        return [
            'organization_id' => Organization::factory(),
            'donation_category_id' => DonationCategory::factory(),
            'created_by' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->randomNumber(4),
            'summary' => fake()->paragraph(1),
            'description' => fake()->paragraphs(3, true),
            'target_amount' => $target,
            'collected_amount' => $collected,
            'start_date' => now()->subDays(5)->format('Y-m-d'),
            'end_date' => now()->addDays(30)->format('Y-m-d'),
            'status' => 'active',
            'featured_image' => null,
            'is_published' => true,
            'is_urgent' => false,
        ];
    }
}

