<?php

namespace Database\Factories;

use App\Models\Beneficiary;
use App\Models\BeneficiaryDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BeneficiaryDocument>
 */
class BeneficiaryDocumentFactory extends Factory
{
    protected $model = BeneficiaryDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'beneficiary_id' => Beneficiary::factory(),
            'document_type' => 'ktp',
            'document_number' => fake()->numerify('317101############'),
            'file_path' => 'beneficiary_documents/sample_ktp.jpg',
            'file_name' => 'ktp_asli.jpg',
            'verification_status' => 'pending',
            'notes' => 'Menunggu verifikasi lapangan.',
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}

