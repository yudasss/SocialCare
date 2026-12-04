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
        // 1. Induk Penyaluran Bantuan
        Schema::create('assistance_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('assistance_application_id')->constrained('assistance_applications')->cascadeOnDelete();
            $table->foreignId('officer_id')->constrained('users')->restrictOnDelete()->comment('Petugas sosial yang menyalurkan');
            $table->string('distribution_code', 40)->unique();
            $table->date('distribution_date');
            $table->enum('channel', ['cash', 'bank_transfer', 'direct_goods', 'courier'])->default('direct_goods');
            $table->string('status', 25)->default('completed')->comment('planned, in_transit, completed, failed');
            $table->string('handover_proof_path')->nullable()->comment('Foto serah terima bantuan');
            $table->string('recipient_signature_path')->nullable()->comment('Foto/Digital tanda tangan penerima');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'distribution_date']);
        });

        // 2. Rincian Penyaluran Barang Donasi
        Schema::create('distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assistance_distribution_id')->constrained('assistance_distributions')->cascadeOnDelete();
            $table->foreignId('donation_item_id')->nullable()->constrained('donation_items')->nullOnDelete();
            $table->string('item_name');
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 30);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Rincian Penyaluran Dana Bantuan
        Schema::create('distribution_funds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assistance_distribution_id')->constrained('assistance_distributions')->cascadeOnDelete();
            $table->foreignId('fund_transaction_id')->nullable()->constrained('fund_transactions')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 50)->comment('cash, bank_transfer');
            $table->string('disbursement_reference', 100)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribution_funds');
        Schema::dropIfExists('distribution_items');
        Schema::dropIfExists('assistance_distributions');
    }
};

