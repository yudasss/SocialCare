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
        // 1. Header Transaksi Donasi (Uang & Barang)
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('donation_program_id')->nullable()->constrained('donation_programs')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('Null jika donatur tamu / anonim');
            $table->string('donation_code', 40)->unique();
            $table->enum('type', ['money', 'goods'])->default('money');
            $table->string('donor_name');
            $table->string('donor_email')->nullable();
            $table->string('donor_phone', 30)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('status', 25)->default('pending')->comment('pending, verified, rejected, cancelled');
            $table->text('donor_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'type']);
        });

        // 2. Pembayaran Donasi Uang
        Schema::create('donation_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained('donations')->cascadeOnDelete();
            $table->string('payment_method', 50)->comment('manual_bank_transfer, midtrans, xendit, qris');
            $table->string('payment_gateway', 30)->nullable();
            $table->string('gateway_reference', 100)->nullable()->comment('Order ID / Reference ID Gateway');
            $table->decimal('nominal_amount', 15, 2);
            $table->unsignedInteger('unique_code')->default(0)->comment('Kode unik transfer 3 digit');
            $table->decimal('total_amount', 15, 2);
            $table->string('payment_status', 25)->default('pending')->comment('pending, paid, expired, failed');
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamps();

            $table->index(['donation_id', 'payment_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donation_payments');
        Schema::dropIfExists('donations');
    }
};

