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
        // 1. Composite Index pada tabel donation_programs
        Schema::table('donation_programs', function (Blueprint $table) {
            $table->index(['is_published', 'status'], 'idx_programs_published_status');
            $table->index(['organization_id', 'is_published', 'status'], 'idx_programs_org_published_status');
        });

        // 2. Composite Index pada tabel donations
        Schema::table('donations', function (Blueprint $table) {
            $table->index(['donation_program_id', 'status'], 'idx_donations_program_status');
            $table->index(['organization_id', 'type', 'status'], 'idx_donations_org_type_status');
        });

        // 3. Composite Index pada tabel assistance_applications
        Schema::table('assistance_applications', function (Blueprint $table) {
            $table->index(['donation_program_id', 'status'], 'idx_applications_program_status');
            $table->index(['organization_id', 'urgency_level', 'status'], 'idx_applications_org_urgency_status');
        });

        // 4. Composite Index pada tabel expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['organization_id', 'status', 'expense_date'], 'idx_expenses_org_status_date');
        });

        // 5. Composite Index pada tabel fund_transactions
        Schema::table('fund_transactions', function (Blueprint $table) {
            $table->index(['organization_id', 'type', 'transaction_date'], 'idx_fund_tx_org_type_date');
        });

        // 6. Composite Index pada tabel assistance_distributions
        Schema::table('assistance_distributions', function (Blueprint $table) {
            $table->index(['organization_id', 'status', 'distribution_date'], 'idx_distributions_org_status_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assistance_distributions', function (Blueprint $table) {
            $table->dropIndex('idx_distributions_org_status_date');
        });

        Schema::table('fund_transactions', function (Blueprint $table) {
            $table->dropIndex('idx_fund_tx_org_type_date');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_expenses_org_status_date');
        });

        Schema::table('assistance_applications', function (Blueprint $table) {
            $table->dropIndex('idx_applications_org_urgency_status');
            $table->dropIndex('idx_applications_program_status');
        });

        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex('idx_donations_org_type_status');
            $table->dropIndex('idx_donations_program_status');
        });

        Schema::table('donation_programs', function (Blueprint $table) {
            $table->dropIndex('idx_programs_org_published_status');
            $table->dropIndex('idx_programs_published_status');
        });
    }
};

