<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Organization;
use App\Models\User;
use App\Services\FinancialService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeparationOfDutiesTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $orgA;
    protected Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->orgA = Organization::factory()->create(['name' => 'Yayasan Peduli Insan', 'status' => 'active']);
        $this->orgB = Organization::factory()->create(['name' => 'Yayasan Amanah Mandiri', 'status' => 'active']);
    }

    /**
     * Memverifikasi Auditor memiliki akses BACA (Read-Only) terhadap keuangan, laporan, donasi, dan jejak audit.
     */
    public function test_auditor_has_read_only_access_to_finances_and_reports(): void
    {
        $auditor = User::factory()->create(['organization_id' => $this->orgA->id]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);
        $token = $auditor->createToken('auditor_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        // 1. Auditor dapat membaca ringkasan keuangan
        $responseFinance = $this->withHeaders($headers)->getJson('/api/v1/admin/finances/summary');
        $responseFinance->assertStatus(200);

        // 2. Auditor dapat membaca laporan cash-flow
        $responseReports = $this->withHeaders($headers)->getJson('/api/v1/admin/reports/cash-flow');
        $responseReports->assertStatus(200);

        // 3. Auditor dapat membaca jejak audit (Audit Trail)
        $responseAudit = $this->withHeaders($headers)->getJson('/api/v1/admin/audit-logs');
        $responseAudit->assertStatus(200);

        // 4. Auditor dapat membaca daftar donasi
        $responseDonations = $this->withHeaders($headers)->getJson('/api/v1/admin/donations/money');
        $responseDonations->assertStatus(200);

        // 5. Auditor dapat membaca data penerima manfaat
        $responseBeneficiaries = $this->withHeaders($headers)->getJson('/api/v1/admin/beneficiaries');
        $responseBeneficiaries->assertStatus(200);
    }

    /**
     * Memverifikasi Auditor DITOLAK (403 Forbidden) saat mencoba menulis/menyetujui transaksi keuangan.
     */
    public function test_auditor_is_forbidden_from_creating_or_approving_expenses(): void
    {
        $auditor = User::factory()->create(['organization_id' => $this->orgA->id]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);
        $token = $auditor->createToken('auditor_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        $cat = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);
        $expense = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $cat->id,
            'status' => 'pending',
            'amount' => 100000,
        ]);

        // 1. Ditolak mencatat pengeluaran
        $responseStore = $this->withHeaders($headers)->postJson('/api/v1/admin/expenses', [
            'expense_category_id' => $cat->id,
            'amount' => 100000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Alat Tulis',
            'description' => 'Beli kertas HVS',
        ]);
        $responseStore->assertStatus(403);

        // 2. Ditolak menyetujui pengeluaran
        $responseApprove = $this->withHeaders($headers)->postJson("/api/v1/admin/expenses/{$expense->id}/approve");
        $responseApprove->assertStatus(403);

        // 3. Ditolak mencatat mutasi kas manual
        $responseTxn = $this->withHeaders($headers)->postJson('/api/v1/admin/finances/transactions', [
            'type' => 'credit_donation',
            'amount' => 50000,
            'description' => 'Manual audit test',
        ]);
        $responseTxn->assertStatus(403);
    }

    /**
     * Memverifikasi Auditor DITOLAK (403 Forbidden) saat mencoba memverifikasi atau menolak transaksi donasi.
     */
    public function test_auditor_is_forbidden_from_verifying_or_rejecting_donations(): void
    {
        $auditor = User::factory()->create(['organization_id' => $this->orgA->id]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);
        $token = $auditor->createToken('auditor_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);
        $donation = Donation::factory()->pending()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
        ]);

        $responseVerify = $this->withHeaders($headers)->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");
        $responseVerify->assertStatus(403);

        $responseReject = $this->withHeaders($headers)->postJson("/api/v1/admin/donations/money/{$donation->id}/reject", [
            'rejection_reason' => 'Audit check',
        ]);
        $responseReject->assertStatus(403);
    }

    /**
     * Memverifikasi Finance dapat memverifikasi donasi dan menyetujui pengeluaran, tetapi TIDAK BISA menghapus penerima bantuan atau melihat audit trail.
     */
    public function test_finance_can_verify_and_approve_but_cannot_delete_beneficiaries_or_view_audit(): void
    {
        $finance = User::factory()->create(['organization_id' => $this->orgA->id]);
        $finance->assignRole(RoleEnum::FINANCE->value);
        $token = $finance->createToken('finance_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        // Saldo awal kas yayasan
        app(FinancialService::class)->recordTransaction(
            $this->orgA->id,
            'credit_donation',
            2000000,
            'Saldo Awal Kas',
            $finance
        );

        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);
        $donation = Donation::factory()->pending()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 500000,
            'payment_status' => 'pending',
        ]);

        // 1. Finance berhasil memverifikasi donasi
        $verifyRes = $this->withHeaders($headers)->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");
        $verifyRes->assertStatus(200);

        // 2. Finance berhasil menyetujui pengeluaran
        $cat = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);
        $expense = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $cat->id,
            'status' => 'pending',
            'amount' => 150000,
        ]);

        $approveRes = $this->withHeaders($headers)->postJson("/api/v1/admin/expenses/{$expense->id}/approve");
        $approveRes->assertStatus(200);

        // 3. Finance DITOLAK saat mencoba menghapus penerima bantuan
        $beneficiary = Beneficiary::factory()->create(['organization_id' => $this->orgA->id]);
        $deleteBenRes = $this->withHeaders($headers)->deleteJson("/api/v1/admin/beneficiaries/{$beneficiary->id}");
        $deleteBenRes->assertStatus(403);

        // 4. Finance DITOLAK saat mencoba mengakses audit logs
        $auditRes = $this->withHeaders($headers)->getJson('/api/v1/admin/audit-logs');
        $auditRes->assertStatus(403);
    }

    /**
     * Memverifikasi Verifikator Donasi dapat memverifikasi donasi, tetapi DITOLAK menyetujui pengeluaran atau survei bansos.
     */
    public function test_verifikator_donasi_can_verify_donation_but_cannot_approve_expenses(): void
    {
        $verifikator = User::factory()->create(['organization_id' => $this->orgA->id]);
        $verifikator->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);
        $token = $verifikator->createToken('verifikator_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);
        $donation = Donation::factory()->pending()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 200000,
            'payment_status' => 'pending',
        ]);

        // 1. Verifikator berhasil memverifikasi donasi uang
        $verifyRes = $this->withHeaders($headers)->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");
        $verifyRes->assertStatus(200);

        // 2. Verifikator DITOLAK menyetujui pengeluaran (SoD)
        $cat = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);
        $expense = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $cat->id,
            'status' => 'pending',
            'amount' => 50000,
        ]);
        $approveRes = $this->withHeaders($headers)->postJson("/api/v1/admin/expenses/{$expense->id}/approve");
        $approveRes->assertStatus(403);

        // 3. Verifikator DITOLAK mengakses ringkasan kas (SoD)
        $summaryRes = $this->withHeaders($headers)->getJson('/api/v1/admin/finances/summary');
        $summaryRes->assertStatus(403);
    }

    /**
     * Memverifikasi Manajer Program dapat membuat & mempublikasikan program, tetapi DITOLAK memutasi keuangan.
     */
    public function test_manajer_program_can_manage_programs_but_cannot_mutate_finances(): void
    {
        $manajer = User::factory()->create(['organization_id' => $this->orgA->id]);
        $manajer->assignRole(RoleEnum::MANAJER_PROGRAM->value);
        $token = $manajer->createToken('manajer_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        $cat = DonationCategory::factory()->create(['organization_id' => $this->orgA->id]);

        // 1. Manajer Program dapat membuat program donasi baru
        $storeRes = $this->withHeaders($headers)->postJson('/api/v1/admin/programs', [
            'donation_category_id' => $cat->id,
            'title' => 'Program Beasiswa Pelajar Berprestasi',
            'target_amount' => 50000000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'description' => 'Program bantuan beasiswa pendidikan komprehensif bagi anak dhuafa.',
        ]);
        $storeRes->assertStatus(201);
        $programId = $storeRes->json('data.id');

        // 2. Manajer Program dapat mempublikasikan program
        $publishRes = $this->withHeaders($headers)->patchJson("/api/v1/admin/programs/{$programId}/publish");
        $publishRes->assertStatus(200);

        // 3. Manajer Program DITOLAK menyetujui pengeluaran kas (SoD)
        $expenseCat = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);
        $expense = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $expenseCat->id,
            'status' => 'pending',
            'amount' => 75000,
        ]);

        $approveRes = $this->withHeaders($headers)->postJson("/api/v1/admin/expenses/{$expense->id}/approve");
        $approveRes->assertStatus(403);

        $financeRes = $this->withHeaders($headers)->getJson('/api/v1/admin/finances/summary');
        $financeRes->assertStatus(403);
    }

    /**
     * Memverifikasi Petugas Sosial DITOLAK menyentuh modul keuangan dan DITOLAK menghapus penerima bansos.
     */
    public function test_petugas_sosial_cannot_touch_finances_or_delete_beneficiaries(): void
    {
        $petugas = User::factory()->create(['organization_id' => $this->orgA->id]);
        $petugas->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $petugas->createToken('petugas_token')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        // 1. Petugas Sosial DITOLAK mengakses ringkasan kas (SoD)
        $financeRes = $this->withHeaders($headers)->getJson('/api/v1/admin/finances/summary');
        $financeRes->assertStatus(403);

        // 2. Petugas Sosial DITOLAK menyetujui pengeluaran kas (SoD)
        $cat = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);
        $expense = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $cat->id,
            'status' => 'pending',
            'amount' => 50000,
        ]);
        $approveRes = $this->withHeaders($headers)->postJson("/api/v1/admin/expenses/{$expense->id}/approve");
        $approveRes->assertStatus(403);

        // 3. Petugas Sosial DITOLAK menghapus data penerima manfaat (SoD)
        $beneficiary = Beneficiary::factory()->create(['organization_id' => $this->orgA->id]);
        $deleteRes = $this->withHeaders($headers)->deleteJson("/api/v1/admin/beneficiaries/{$beneficiary->id}");
        $deleteRes->assertStatus(403);
    }

    /**
     * Memverifikasi Isolasi Data Antar Organisasi (Multi-Tenant Data Isolation).
     */
    public function test_organization_data_isolation_between_different_tenants(): void
    {
        $financeOrgA = User::factory()->create(['organization_id' => $this->orgA->id]);
        $financeOrgA->assignRole(RoleEnum::FINANCE->value);

        $financeOrgB = User::factory()->create(['organization_id' => $this->orgB->id]);
        $financeOrgB->assignRole(RoleEnum::FINANCE->value);

        // Buat pengeluaran di Organisasi A
        $catA = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);
        $expenseA = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $catA->id,
            'status' => 'pending',
            'amount' => 300000,
        ]);

        // 1. Finance Org B mengakses list pengeluaran -> Pengeluaran Org A TIDAK BOLEH muncul
        \Laravel\Sanctum\Sanctum::actingAs($financeOrgB);
        $indexResB = $this->getJson('/api/v1/admin/expenses');
        $indexResB->assertStatus(200);
        $this->assertCount(0, $indexResB->json('data'));

        // 2. Finance Org B mencoba melihat detail pengeluaran Organisasi A -> 404 (Terisolasi dari scope tenant)
        $showRes = $this->getJson("/api/v1/admin/expenses/{$expenseA->id}");
        $showRes->assertStatus(404);

        // 3. Finance Org B mencoba menyetujui pengeluaran Organisasi A -> 404 (Terisolasi dari scope tenant)
        $approveRes = $this->postJson("/api/v1/admin/expenses/{$expenseA->id}/approve");
        $approveRes->assertStatus(404);

        // 4. Finance Org A dapat melihat dan menyetujui pengeluaran organisasinya sendiri
        app(FinancialService::class)->recordTransaction(
            $this->orgA->id,
            'credit_donation',
            1000000,
            'Saldo Kas Peduli',
            $financeOrgA
        );

        \Laravel\Sanctum\Sanctum::actingAs($financeOrgA);

        $showResA = $this->getJson("/api/v1/admin/expenses/{$expenseA->id}");
        $showResA->assertStatus(200);

        $approveResA = $this->postJson("/api/v1/admin/expenses/{$expenseA->id}/approve");
        $approveResA->assertStatus(200);
    }
}
