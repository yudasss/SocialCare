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
        // 1. Jenis Bantuan Sosial (Sembako, BLT, Beasiswa Pendidikan, Biaya Pengobatan, Renovasi Rumah)
        Schema::create('assistance_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->enum('category', ['cash', 'goods', 'service'])->default('cash');
            $table->decimal('standard_amount', 15, 2)->default(0.00)->comment('Plafon atau taksiran nominal bantuan');
            $table->text('description')->nullable();
            $table->json('required_documents')->nullable()->comment('Daftar tipe dokumen yang wajib diunggah');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'slug']);
        });

        // 2. Berkas Pengajuan Bantuan Sosial
        Schema::create('assistance_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('beneficiary_id')->constrained('beneficiaries')->cascadeOnDelete();
            $table->foreignId('assistance_type_id')->constrained('assistance_types')->restrictOnDelete();
            $table->foreignId('donation_program_id')->nullable()->constrained('donation_programs')->nullOnDelete();
            $table->string('application_code', 40)->unique();
            $table->date('submission_date');
            $table->decimal('requested_amount', 15, 2)->default(0.00);
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->enum('urgency_level', ['low', 'medium', 'high', 'emergency'])->default('medium');
            $table->longText('reason_of_need')->comment('Alasan atau latar belakang pengajuan bantuan');
            $table->string('status', 30)->default('submitted')->comment('submitted, in_review, surveyed, approved, rejected, distributed, completed');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('officer_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['beneficiary_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assistance_applications');
        Schema::dropIfExists('assistance_types');
    }
};

