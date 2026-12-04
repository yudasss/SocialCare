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
        // 1. Tambah Kolom Maker-Checker (Approved By & At) pada Tabel Expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->text('rejection_reason')->nullable()->after('approved_at');
        });

        // 2. Tabel Layanan Pengaduan & Aspirasi Publik (Complaints & Grievances)
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 50)->unique();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_name');
            $table->string('reporter_email');
            $table->string('reporter_phone', 30)->nullable();
            $table->enum('category', [
                'donation_issue',       // Masalah pembayaran donasi / kuitansi
                'distribution_fraud',   // Dugaan penyelewengan bantuan / salah sasaran
                'service_quality',      // Keluhan pelayanan petugas
                'transparency',         // Permintaan transparansi laporan
                'technical',            // Kendala website / akun
                'other',                // Lainnya
            ])->default('other');
            $table->string('subject');
            $table->text('description');
            $table->string('attachment_path')->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', ['submitted', 'in_investigation', 'resolved', 'rejected'])->default('submitted');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['ticket_code', 'reporter_email']);
        });

        // 3. Tabel Rekonsiliasi Keuangan Gateway (Financial Settlement & Reconciliation)
        Schema::create('payment_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->string('reconciliation_code', 50)->unique();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('reconciled_by')->constrained('users')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('total_gateway_transactions')->default(0);
            $table->decimal('total_gateway_amount', 15, 2)->default(0);
            $table->decimal('total_ledger_amount', 15, 2)->default(0);
            $table->decimal('total_gateway_fee', 15, 2)->default(0);
            $table->decimal('net_settlement_amount', 15, 2)->default(0);
            $table->decimal('discrepancy_amount', 15, 2)->default(0);
            $table->enum('status', ['matched', 'discrepancy_found', 'settled'])->default('matched');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'period_start', 'period_end'], 'pay_recon_org_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_reconciliations');
        Schema::dropIfExists('complaints');

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['approved_by', 'approved_at', 'rejection_reason']);
        });
    }
};
