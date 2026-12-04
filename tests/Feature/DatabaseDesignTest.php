<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseDesignTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Memverifikasi keberadaan seluruh tabel inti arsitektur SocialCare.
     */
    public function test_all_core_tables_exist_in_database(): void
    {
        $expectedTables = [
            'organizations',
            'users',
            'user_profiles',
            'roles',
            'permissions',
            'donation_categories',
            'donation_programs',
            'donations',
            'donation_payments',
            'item_categories',
            'donation_items',
            'beneficiaries',
            'beneficiary_families',
            'beneficiary_documents',
            'assistance_types',
            'assistance_applications',
            'beneficiary_surveys',
            'beneficiary_assessments',
            'assistance_distributions',
            'distribution_items',
            'distribution_funds',
            'fund_allocations',
            'expense_categories',
            'expenses',
            'fund_transactions',
            'activity_logs',
            'complaints',
            'payment_reconciliations',
            'notifications',
        ];

        foreach ($expectedTables as $tableName) {
            $this->assertTrue(
                Schema::hasTable($tableName),
                "Tabel '{$tableName}' tidak ditemukan di database."
            );
        }
    }

    /**
     * Memverifikasi keberadaan kolom kunci pada tabel-tabel utama (Tenant Isolation & Financial Audit).
     */
    public function test_core_table_columns_integrity(): void
    {
        // 1. Verifikasi tabel users memiliki organization_id
        $this->assertTrue(Schema::hasColumns('users', ['id', 'organization_id', 'email', 'password']));

        // 2. Verifikasi tabel donation_programs
        $this->assertTrue(Schema::hasColumns('donation_programs', [
            'id', 'organization_id', 'donation_category_id', 'created_by', 'title', 'target_amount', 'collected_amount', 'status'
        ]));

        // 3. Verifikasi tabel donations
        $this->assertTrue(Schema::hasColumns('donations', [
            'id', 'organization_id', 'donation_program_id', 'donation_code', 'type', 'donor_name', 'status'
        ]));

        // 4. Verifikasi tabel beneficiaries
        $this->assertTrue(Schema::hasColumns('beneficiaries', [
            'id', 'organization_id', 'nik', 'full_name', 'gender', 'city', 'status'
        ]));

        // 5. Verifikasi tabel fund_transactions (Keuangan & Saldo)
        $this->assertTrue(Schema::hasColumns('fund_transactions', [
            'id', 'organization_id', 'transaction_code', 'type', 'amount', 'balance_after', 'transaction_date'
        ]));

        // 6. Verifikasi tabel assistance_distributions
        $this->assertTrue(Schema::hasColumns('assistance_distributions', [
            'id', 'organization_id', 'assistance_application_id', 'officer_id', 'distribution_code', 'status'
        ]));

        // 7. Verifikasi tabel complaints (Pengaduan & Tiket)
        $this->assertTrue(Schema::hasColumns('complaints', [
            'id', 'ticket_code', 'organization_id', 'user_id', 'reporter_name', 'reporter_email', 'category', 'status'
        ]));

        // 8. Verifikasi tabel payment_reconciliations (Rekonsiliasi Kas & Gateway)
        $this->assertTrue(Schema::hasColumns('payment_reconciliations', [
            'id', 'reconciliation_code', 'organization_id', 'reconciled_by', 'period_start', 'period_end', 'status'
        ]));
    }
}

