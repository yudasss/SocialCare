<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'donation_program_id' => null,
            'expense_category_id' => ExpenseCategory::factory(),
            'created_by' => User::factory(),
            'expense_code' => 'EXP-'.date('Ymd').'-'.strtoupper(Str::random(5)),
            'amount' => 250000.00,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Alat Tulis Mitra',
            'description' => 'Pembelian kertas HVS dan tinta printer untuk operasional kantor.',
            'receipt_file_path' => null,
            'status' => 'approved',
        ];
    }
}

