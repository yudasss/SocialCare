<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Finance\ExpenseTable;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseManagementFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        return $user;
    }

    protected function createOrganizationAdmin(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        return $user;
    }

    protected function createFinanceStaff(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::FINANCE->value);

        return $user;
    }

    protected function createRegularDonor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        return $user;
    }

    /**
     * Helper untuk mengisi saldo awal kas organisasi.
     */
    protected function depositCash(Organization $organization, float $amount, User $actor): FundTransaction
    {
        return FundTransaction::create([
            'organization_id' => $organization->id,
            'donation_program_id' => null,
            'created_by' => $actor->id,
            'transaction_code' => 'TXN-' . strtoupper(uniqid()),
            'type' => 'credit_donation',
            'amount' => $amount,
            'balance_after' => $amount,
            'reference_type' => 'Donation',
            'reference_id' => 1,
            'description' => 'Saldo awal kas kasir yayasan',
            'transaction_date' => now(),
        ]);
    }

    /**
     * 1. Pengguna tamu dialihkan ke halaman login saat mengakses index pengeluaran.
     */
    public function test_guest_is_redirected_to_login_when_accessing_expenses_page(): void
    {
        $response = $this->get(route('admin.expenses.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tamu dialihkan ke halaman login saat mengakses detail pengeluaran.
     */
    public function test_guest_is_redirected_to_login_when_accessing_expense_detail(): void
    {
        $org = Organization::factory()->create();
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);
        $user = User::factory()->create(['organization_id' => $org->id]);

        $expense = Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $user->id,
            'expense_code' => 'EXP-20261111-00001',
            'amount' => 500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Alat Tulis Berkah',
            'description' => 'Pembelian ATK kantor',
            'status' => 'pending',
        ]);

        $response = $this->get(route('admin.expenses.show', $expense));
        $response->assertRedirect(route('login'));
    }

    /**
     * 3. Pengguna tanpa izin finance.view ditolak dengan 403 Forbidden.
     */
    public function test_user_without_finance_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.expenses.index'));
        $response->assertStatus(403);
    }

    /**
     * 4. Super Admin dapat mengakses halaman index pengeluaran dan melihat komponen Livewire.
     */
    public function test_super_admin_can_access_expenses_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.expenses.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(ExpenseTable::class);
        $response->assertSee('Buku Kas &amp; Pengeluaran Operasional', false);
    }

    /**
     * 5. Admin Organisasi dapat mengakses halaman index pengeluaran lembaganya.
     */
    public function test_organization_admin_can_access_expenses_page(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Peduli Umat']);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.expenses.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(ExpenseTable::class);
    }

    /**
     * 6. Staf Keuangan dapat mengakses halaman index pengeluaran.
     */
    public function test_finance_staff_can_access_expenses_page(): void
    {
        $org = Organization::factory()->create();
        $finance = $this->createFinanceStaff($org);

        $response = $this->actingAs($finance)->get(route('admin.expenses.index'));
        $response->assertStatus(200);
    }

    /**
     * 7. Komponen Livewire menampilkan metrik ringkasan pengeluaran dengan tepat.
     */
    public function test_expense_table_displays_metrics_correctly(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Transportasi Lapangan']);

        // Setor kas 10.000.000
        $this->depositCash($org, 10000000, $admin);

        // Buat 1 expense approved Rp 2.000.000 dan 1 pending Rp 1.500.000
        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-20261111-00001',
            'amount' => 2000000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'SPBU Pertamina',
            'description' => 'BBM operasional ambulans',
            'status' => 'approved',
        ]);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-20261111-00002',
            'amount' => 1500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Bengkel Mobil Maju Jaya',
            'description' => 'Servis berkala ambulans',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->assertSee('Total Beban Disetujui')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Saldo Kas Tersedia')
            ->assertSee('Rp 2.000.000')
            ->assertSee('Rp 1.500.000')
            ->assertSee('EXP-20261111-00001')
            ->assertSee('EXP-20261111-00002');
    }

    /**
     * 8. Filter status pada tabel menyaring data pending vs approved secara reaktif.
     */
    public function test_expense_table_filters_by_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-APPROVED-99',
            'amount' => 500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Vendor A',
            'description' => 'Beban A',
            'status' => 'approved',
        ]);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-PENDING-88',
            'amount' => 750000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Vendor B',
            'description' => 'Beban B',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->set('statusFilter', 'pending')
            ->assertSee('EXP-PENDING-88')
            ->assertDontSee('EXP-APPROVED-99')
            ->set('statusFilter', 'approved')
            ->assertSee('EXP-APPROVED-99')
            ->assertDontSee('EXP-PENDING-88');
    }

    /**
     * 9. Filter kategori menyaring pengeluaran berdasarkan pos beban.
     */
    public function test_expense_table_filters_by_category(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat1 = ExpenseCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Konsumsi Lapangan']);
        $cat2 = ExpenseCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Sewa Gudang']);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat1->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-KONSUMSI-1',
            'amount' => 300000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Katering Ibu Sari',
            'description' => 'Makan siang relawan',
            'status' => 'approved',
        ]);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat2->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-SEWA-2',
            'amount' => 4500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Bapak Haji Mansur',
            'description' => 'Sewa gudang logistik',
            'status' => 'approved',
        ]);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->set('categoryFilter', (string) $cat1->id)
            ->assertSee('EXP-KONSUMSI-1')
            ->assertDontSee('EXP-SEWA-2')
            ->set('categoryFilter', (string) $cat2->id)
            ->assertSee('EXP-SEWA-2')
            ->assertDontSee('EXP-KONSUMSI-1');
    }

    /**
     * 10. Pencarian tabel dapat mencocokkan kode pengeluaran dan pihak penerima.
     */
    public function test_expense_table_searches_by_code_and_recipient(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-ALPHA-001',
            'amount' => 1200000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'PT Semen Perkasa',
            'description' => 'Material semen',
            'status' => 'approved',
        ]);

        Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-BETA-002',
            'amount' => 850000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Cat Warna Abadi',
            'description' => 'Cat tembok posko',
            'status' => 'approved',
        ]);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->set('search', 'Semen Perkasa')
            ->assertSee('EXP-ALPHA-001')
            ->assertDontSee('EXP-BETA-002')
            ->set('search', 'EXP-BETA')
            ->assertSee('EXP-BETA-002')
            ->assertDontSee('EXP-ALPHA-001');
    }

    /**
     * 11. Staf yang berwenang dapat mencatat pengeluaran langsung disetujui (debit kas) jika saldo mencukupi.
     */
    public function test_authorized_user_can_create_approved_expense_with_sufficient_balance(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);
        $program = DonationProgram::factory()->create(['organization_id' => $org->id, 'title' => 'Program Bantuan Gempa']);

        // Kas awal Rp 5.000.000
        $this->depositCash($org, 5000000, $admin);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->call('openCreateModal')
            ->set('expense_category_id', $cat->id)
            ->set('donation_program_id', $program->id)
            ->set('amount', 2500000)
            ->set('expense_date', now()->toDateString())
            ->set('paid_to', 'CV Tenda Mandiri')
            ->set('description', 'Sewa tenda darurat pengungsi')
            ->set('status', 'approved')
            ->call('saveExpense')
            ->assertHasNoErrors()
            ->assertSet('showCreateModal', false);

        $this->assertDatabaseHas('expenses', [
            'organization_id' => $org->id,
            'paid_to' => 'CV Tenda Mandiri',
            'amount' => 2500000,
            'status' => 'approved',
        ]);

        // Pastikan entri mutasi kas buku besar otomatis terbuat
        $this->assertDatabaseHas('fund_transactions', [
            'organization_id' => $org->id,
            'type' => 'debit_expense',
            'amount' => 2500000,
            'balance_after' => 2500000,
        ]);
    }

    /**
     * 12. Mencatat pengeluaran langsung disetujui gagal jika saldo kas tidak mencukupi.
     */
    public function test_create_approved_expense_with_insufficient_balance_shows_error(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        // Kas awal hanya Rp 1.000.000
        $this->depositCash($org, 1000000, $admin);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->call('openCreateModal')
            ->set('expense_category_id', $cat->id)
            ->set('amount', 3000000) // Meminta 3 juta saat saldo hanya 1 juta
            ->set('expense_date', now()->toDateString())
            ->set('paid_to', 'Vendor Komputer')
            ->set('description', 'Beli laptop operasional')
            ->set('status', 'approved')
            ->call('saveExpense')
            ->assertHasErrors(['amount']);

        $this->assertDatabaseMissing('expenses', [
            'organization_id' => $org->id,
            'paid_to' => 'Vendor Komputer',
        ]);
    }

    /**
     * 13. Mencatat pengeluaran berstatus pending dapat dilakukan tanpa memotong saldo kas saat ini.
     */
    public function test_authorized_user_can_create_pending_expense_without_immediate_debit(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        // Kas awal Rp 500.000 (lebih kecil dari tagihan pengeluaran)
        $this->depositCash($org, 500000, $admin);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->call('openCreateModal')
            ->set('expense_category_id', $cat->id)
            ->set('amount', 2000000)
            ->set('expense_date', now()->toDateString())
            ->set('paid_to', 'Toko Obat Sehat Farma')
            ->set('description', 'Pengadaan obat-obatan posko medis')
            ->set('status', 'pending')
            ->call('saveExpense')
            ->assertHasNoErrors()
            ->assertSet('showCreateModal', false);

        $this->assertDatabaseHas('expenses', [
            'organization_id' => $org->id,
            'paid_to' => 'Toko Obat Sehat Farma',
            'amount' => 2000000,
            'status' => 'pending',
        ]);

        // Kas belum terpotong (tidak ada mutasi debit_expense)
        $this->assertDatabaseMissing('fund_transactions', [
            'organization_id' => $org->id,
            'type' => 'debit_expense',
        ]);
    }

    /**
     * 14. Quick approval pada pengeluaran pending mengubah status menjadi approved dan memotong saldo kas.
     */
    public function test_quick_approve_expense_debits_cash_balance(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $finance = $this->createFinanceStaff($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        // Kas awal Rp 5.000.000
        $this->depositCash($org, 5000000, $admin);

        $expense = Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $finance->id,
            'expense_code' => 'EXP-PENDING-001',
            'amount' => 1800000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Katering Sejahtera',
            'description' => 'Paket sembako dapur umum',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(ExpenseTable::class)
            ->call('approveExpense', $expense->id)
            ->assertSee('berhasil disetujui');

        $this->assertEquals('approved', $expense->fresh()->status);

        $this->assertDatabaseHas('fund_transactions', [
            'organization_id' => $org->id,
            'type' => 'debit_expense',
            'amount' => 1800000,
            'balance_after' => 3200000,
        ]);
    }

    /**
     * 15. Halaman detail rincian pengeluaran menampilkan rincian data lengkap, mutasi ledger, dan bukti nota.
     */
    public function test_authorized_user_can_view_expense_detail_page(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Sahabat Insan']);
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Logistik Bahan Pangan']);
        $program = DonationProgram::factory()->create(['organization_id' => $org->id, 'title' => 'Dapur Umum Ramadhan']);

        $this->depositCash($org, 10000000, $admin);

        $expense = Expense::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-DETAIL-999',
            'amount' => 3500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Grosir Beras Nusantara',
            'description' => 'Pengadaan 35 karung beras super untuk dapur umum',
            'status' => 'approved',
        ]);

        $txn = FundTransaction::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'created_by' => $admin->id,
            'transaction_code' => 'TXN-MUTASI-001',
            'type' => 'debit_expense',
            'amount' => 3500000,
            'balance_after' => 6500000,
            'reference_type' => 'Expense',
            'reference_id' => $expense->id,
            'description' => 'Pengeluaran EXP-DETAIL-999',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.expenses.show', $expense));
        $response->assertStatus(200);
        $response->assertSee('EXP-DETAIL-999');
        $response->assertSee('Grosir Beras Nusantara');
        $response->assertSee('Rp 3.500.000');
        $response->assertSee('Dapur Umum Ramadhan');
        $response->assertSee('Logistik Bahan Pangan');
        $response->assertSee('TXN-MUTASI-001');
        $response->assertSee('Rp 6.500.000');
    }

    /**
     * 16. Anti-IDOR: Pengguna dari organisasi lain ditolak (404) saat mengakses detail pengeluaran organisasi lain.
     */
    public function test_tenant_isolation_prevents_viewing_expense_of_another_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Organisasi A']);
        $orgB = Organization::factory()->create(['name' => 'Organisasi B']);

        $adminA = $this->createOrganizationAdmin($orgA);
        $adminB = $this->createOrganizationAdmin($orgB);

        $catB = ExpenseCategory::factory()->create(['organization_id' => $orgB->id]);

        $expenseB = Expense::create([
            'organization_id' => $orgB->id,
            'expense_category_id' => $catB->id,
            'created_by' => $adminB->id,
            'expense_code' => 'EXP-ORGB-001',
            'amount' => 1000000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Vendor Rahasia B',
            'description' => 'Beban internal Org B',
            'status' => 'pending',
        ]);

        // Admin A mencoba melihat pengeluaran milik Org B -> Wajib 404
        $response = $this->actingAs($adminA)->get(route('admin.expenses.show', $expenseB));
        $response->assertStatus(404);
    }

    /**
     * 17. Anti-IDOR: Pengguna tidak dapat menyetujui pengeluaran organisasi lain via Controller.
     */
    public function test_tenant_isolation_prevents_approving_expense_of_another_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Organisasi A']);
        $orgB = Organization::factory()->create(['name' => 'Organisasi B']);

        $adminA = $this->createOrganizationAdmin($orgA);
        $adminB = $this->createOrganizationAdmin($orgB);

        $catB = ExpenseCategory::factory()->create(['organization_id' => $orgB->id]);

        $expenseB = Expense::create([
            'organization_id' => $orgB->id,
            'expense_category_id' => $catB->id,
            'created_by' => $adminB->id,
            'expense_code' => 'EXP-ORGB-002',
            'amount' => 1000000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Vendor Rahasia B',
            'description' => 'Beban internal Org B',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($adminA)->post(route('admin.expenses.approve', $expenseB));
        $response->assertStatus(404);
        $this->assertEquals('pending', $expenseB->fresh()->status);
    }

    /**
     * 18. Pengguna berwenang dapat menghapus catatan pengeluaran (soft delete).
     */
    public function test_authorized_user_can_delete_expense(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        $expense = Expense::create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'created_by' => $admin->id,
            'expense_code' => 'EXP-TO-DELETE',
            'amount' => 200000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Warung Kopi',
            'description' => 'Snack rapat relawan',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.expenses.destroy', $expense));
        $response->assertRedirect(route('admin.expenses.index'));

        $this->assertSoftDeleted('expenses', [
            'id' => $expense->id,
            'expense_code' => 'EXP-TO-DELETE',
        ]);
    }
}

