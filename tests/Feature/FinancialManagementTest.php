<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundAllocation;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinancialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper membuat Admin Organisasi dengan token.
     */
    protected function createAdminOrg(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat Petugas Sosial dengan token.
     */
    protected function createPetugasSosial(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $user->createToken('petugas_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * 1. Admin Organisasi dapat melakukan CRUD Kategori Pengeluaran.
     */
    public function test_admin_organisasi_can_crud_expense_category(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // CREATE
        $responseCreate = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/expense-categories', [
                'name' => 'Transportasi & Logistik',
                'code' => 'TRP',
                'description' => 'Biaya bahan bakar dan sewa armada penyaluran.',
            ]);

        $responseCreate->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Transportasi & Logistik')
            ->assertJsonPath('data.code', 'TRP');

        $categoryId = $responseCreate->json('data.id');

        // READ LIST
        $responseList = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/expense-categories');

        $responseList->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');

        // UPDATE
        $responseUpdate = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/admin/expense-categories/{$categoryId}", [
                'name' => 'Transportasi & Pengiriman',
                'code' => 'TRP',
                'description' => 'Revisi deskripsi armada.',
            ]);

        $responseUpdate->assertStatus(200)
            ->assertJsonPath('data.name', 'Transportasi & Pengiriman');

        // DUPLICATE CODE REJECTION
        $responseDuplicate = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/expense-categories', [
                'name' => 'Duplikat Transport',
                'code' => 'TRP',
            ]);

        $responseDuplicate->assertStatus(422)
            ->assertJsonPath('success', false);

        // DELETE
        $responseDelete = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/expense-categories/{$categoryId}");

        $responseDelete->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('expense_categories', ['id' => $categoryId]);
    }

    /**
     * 2. Kategori pengeluaran tidak dapat dihapus jika masih digunakan pada catatan pengeluaran.
     */
    public function test_cannot_delete_category_with_existing_expenses(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $category = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        Expense::factory()->create([
            'organization_id' => $org->id,
            'expense_category_id' => $category->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/expense-categories/{$category->id}");

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 3. Admin dapat mencatat transaksi kredit penerimaan dana kas (Credit Donation / Saldo Awal).
     */
    public function test_admin_can_record_credit_transaction_to_fund_cash(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/finances/transactions', [
                'type' => 'credit_donation',
                'amount' => 10000000.00,
                'description' => 'Penerimaan dana kas hibah program kemanusiaan.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'credit_donation')
            ->assertJsonPath('data.amount', 10000000)
            ->assertJsonPath('data.balance_after', 10000000);

        $this->assertDatabaseHas('fund_transactions', [
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 10000000.00,
            'balance_after' => 10000000.00,
        ]);
    }

    /**
     * 4. Admin dapat mencatat pengeluaran operasional (approved) dengan upload nota dan memotong saldo kas buku besar.
     */
    public function test_admin_can_record_expense_with_receipt_upload_and_auto_debits_ledger(): void
    {
        Storage::fake('public');

        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // Saldo awal kas 5.000.000
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 5000000.00,
            'balance_after' => 5000000.00,
        ]);

        $category = ExpenseCategory::factory()->create(['organization_id' => $org->id]);
        $receipt = UploadedFile::fake()->image('nota_beli.jpg', 600, 400);

        $payload = [
            'expense_category_id' => $category->id,
            'amount' => 1500000.00,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'CV Logistik Maju',
            'description' => 'Pembelian kardus dan karung kemasan paket sembako.',
            'receipt_file' => $receipt,
            'status' => 'approved',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/expenses', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.amount', 1500000)
            ->assertJsonPath('data.status', 'approved');

        $this->assertNotNull($response->json('data.receipt_file_url'));

        // Saldo akhir harus 5.000.000 - 1.500.000 = 3.500.000
        $this->assertDatabaseHas('fund_transactions', [
            'organization_id' => $org->id,
            'type' => 'debit_expense',
            'amount' => 1500000.00,
            'balance_after' => 3500000.00,
        ]);
    }

    /**
     * 5. Pencatatan pengeluaran 'approved' ditolak jika saldo kas organisasi tidak mencukupi (Insufficient Balance).
     */
    public function test_cannot_record_approved_expense_if_cash_balance_insufficient(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // Saldo kas saat ini hanya 200.000
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 200000.00,
            'balance_after' => 200000.00,
        ]);

        $category = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        $payload = [
            'expense_category_id' => $category->id,
            'amount' => 1000000.00, // Membutuhkan 1.000.000
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Komputer',
            'description' => 'Beli keyboard dan mouse kantor.',
            'status' => 'approved',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/expenses', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 6. Admin dapat menyetujui pengeluaran yang berstatus pending dan memotong saldo kas.
     */
    public function test_admin_can_approve_pending_expense_and_debits_ledger(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // Saldo kas 2.000.000
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 2000000.00,
            'balance_after' => 2000000.00,
        ]);

        $category = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        // Buat pengeluaran pending (belum debit kas)
        $expense = Expense::factory()->create([
            'organization_id' => $org->id,
            'expense_category_id' => $category->id,
            'amount' => 600000.00,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/expenses/{$expense->id}/approve");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'approved');

        // Saldo kas terpotong menjadi 2.000.000 - 600.000 = 1.400.000
        $this->assertDatabaseHas('fund_transactions', [
            'organization_id' => $org->id,
            'type' => 'debit_expense',
            'amount' => 600000.00,
            'balance_after' => 1400000.00,
        ]);
    }

    /**
     * 7. Admin dapat mencatat alokasi dana dari dana terkumpul program donasi (Fund Allocation).
     */
    public function test_admin_can_allocate_funds_from_collected_donation_program(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'collected_amount' => 5000000.00,
        ]);

        // Alokasi 2.000.000 pertama berhasil
        $response1 = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/finances/allocations', [
                'donation_program_id' => $program->id,
                'allocated_amount' => 2000000.00,
                'allocation_date' => now()->toDateString(),
                'purpose' => 'Alokasi paket sembako tahap 1.',
            ]);

        $response1->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.allocated_amount', 2000000);

        // Alokasi kedua mencoba 4.000.000 (melebihi sisa 3.000.000) ditolak (422)
        $response2 = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/finances/allocations', [
                'donation_program_id' => $program->id,
                'allocated_amount' => 4000000.00,
                'allocation_date' => now()->toDateString(),
                'purpose' => 'Alokasi yang melebihi pagu.',
            ]);

        $response2->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 8. Admin dapat melihat ringkasan keuangan (Summary: Saldo, Total Kredit, Total Debit, Breakdown Kategori).
     */
    public function test_admin_can_view_financial_summary(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // Saldo kredit 10.000.000
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 10000000.00,
            'balance_after' => 10000000.00,
        ]);

        $category = ExpenseCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Operasional']);

        Expense::factory()->create([
            'organization_id' => $org->id,
            'expense_category_id' => $category->id,
            'amount' => 1000000.00,
            'status' => 'approved',
        ]);

        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'debit_expense',
            'amount' => 1000000.00,
            'balance_after' => 9000000.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/finances/summary');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_balance', 9000000)
            ->assertJsonPath('data.total_credit', 10000000)
            ->assertJsonPath('data.total_debit', 1000000)
            ->assertJsonPath('data.total_expenses', 1000000);
    }

    /**
     * 9. Anti-IDOR: Admin Organisasi dilarang mengakses atau mengelola data keuangan yayasan lain (404 tenant isolation).
     */
    public function test_anti_idor_cannot_access_or_manage_other_organization_finances(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        [$adminA, $tokenA] = $this->createAdminOrg($orgA);

        $categoryB = ExpenseCategory::factory()->create(['organization_id' => $orgB->id]);
        $expenseB = Expense::factory()->create([
            'organization_id' => $orgB->id,
            'expense_category_id' => $categoryB->id,
        ]);

        // Coba akses kategori Org B oleh Admin Org A -> 404
        $resCat = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/admin/expense-categories/{$categoryB->id}");
        $resCat->assertStatus(404);

        // Coba akses pengeluaran Org B oleh Admin Org A -> 404
        $resExp = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/admin/expenses/{$expenseB->id}");
        $resExp->assertStatus(404);
    }
}

