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
        // 1. Data Induk Penerima Bantuan Sosial
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('Jika penerima memiliki akun login portal');
            $table->string('nik', 16)->comment('Nomor Induk Kependudukan (Terenkripsi/Tervalidasi)');
            $table->string('family_card_number', 16)->nullable()->comment('Nomor Kartu Keluarga');
            $table->string('full_name');
            $table->enum('gender', ['male', 'female']);
            $table->date('birth_date');
            $table->string('phone_number', 30)->nullable();
            $table->text('address');
            $table->string('rt_rw', 20)->nullable();
            $table->string('village', 100)->nullable()->comment('Kelurahan / Desa');
            $table->string('district', 100)->nullable()->comment('Kecamatan');
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->decimal('monthly_income', 15, 2)->default(0.00);
            $table->unsignedInteger('dependents_count')->default(0)->comment('Jumlah tanggungan keluarga');
            $table->enum('housing_status', ['owned', 'rented', 'staying_with_relatives', 'homeless'])->default('rented');
            $table->string('status', 25)->default('pending')->comment('pending, verified, blacklisted');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'nik']);
            $table->index(['organization_id', 'status']);
            $table->index(['city', 'district']);
        });

        // 2. Anggota Keluarga Penerima Bantuan
        Schema::create('beneficiary_families', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_id')->constrained('beneficiaries')->cascadeOnDelete();
            $table->string('nik', 16)->nullable();
            $table->string('full_name');
            $table->string('relationship', 50)->comment('Istri, Suami, Anak, Orang Tua, dsb.');
            $table->enum('gender', ['male', 'female']);
            $table->date('birth_date')->nullable();
            $table->string('education', 50)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->boolean('is_dependent')->default(true);
            $table->timestamps();
        });

        // 3. Dokumen Pendukung Penerima (KTP, KK, SKTM, Foto Rumah)
        Schema::create('beneficiary_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_id')->constrained('beneficiaries')->cascadeOnDelete();
            $table->string('document_type', 50)->comment('ktp, kk, sktm, house_photo, electricity_bill, salary_slip, medical_letter');
            $table->string('document_number', 100)->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('verification_status', 25)->default('pending')->comment('pending, verified, rejected');
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['beneficiary_id', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beneficiary_documents');
        Schema::dropIfExists('beneficiary_families');
        Schema::dropIfExists('beneficiaries');
    }
};

