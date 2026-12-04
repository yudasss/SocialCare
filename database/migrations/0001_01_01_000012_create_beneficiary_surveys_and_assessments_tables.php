<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Survei Lapangan Petugas Sosial
        Schema::create('beneficiary_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assistance_application_id')->constrained('assistance_applications')->cascadeOnDelete();
            $table->foreignId('surveyor_id')->constrained('users')->restrictOnDelete();
            $table->date('survey_date');
            $table->text('location_address');
            $table->decimal('housing_score', 5, 2)->default(0.00)->comment('Skor kondisi fisik tempat tinggal');
            $table->decimal('economic_score', 5, 2)->default(0.00)->comment('Skor kondisi ekonomi / penghasilan');
            $table->decimal('total_score', 5, 2)->default(0.00);
            $table->enum('recommendation', ['highly_recommended', 'recommended', 'consideration', 'not_recommended'])->default('recommended');
            $table->text('field_findings');
            $table->json('survey_photos')->nullable();
            $table->timestamps();

            $table->index(['assistance_application_id', 'survey_date']);
        });

        // 2. Penilaian Kelayakan Formal & Approval
        Schema::create('beneficiary_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assistance_application_id')->constrained('assistance_applications')->cascadeOnDelete();
            $table->foreignId('assessor_id')->constrained('users')->restrictOnDelete();
            $table->decimal('final_score', 5, 2);
            $table->enum('eligibility_decision', ['eligible', 'ineligible', 'pending_data']);
            $table->text('assessment_summary');
            $table->timestamp('assessed_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beneficiary_assessments');
        Schema::dropIfExists('beneficiary_surveys');
    }
};

