<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Finance\FinancialOverview;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundAllocation;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinancialSummaryFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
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

    protected function createAuditor(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::AUDITOR->value);

        return $user;
    }

    protected function createRegularDonor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        return $user;
    }

    /**
     * 1. Pengguna tamu dialihkan ke halaman login saat mengakses modul keuangan.
     */
    public function test_guest_is_redirected_to_login_when_accessing_finances_page(): void
    {
        $response = $this->get(route('admin.finances.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin finance.view ditolak dengan 403 Forbidden.
     */
    public function test_user_without_finance_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.finances.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin dapat mengakses halaman ringkasan keuangan.
     */
    public function test_super_admin_can_access_finances_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.finances.index'));
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Keuangan, Arus Kas &amp; Alokasi Dana', false);
    }

    /**
     * 4. Admin Organisasi dapat mengakses halaman ringkasan keuangan organisasinya.
     */
    public function test_admin_organisasi_can_access_finances_page(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Peduli Insan Mandiri']);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.finances.index'));
        $response->assertStatus(200);
        $response->assertSee('Saldo Kas Kumulatif');
        $response->assertSee('Kas Masuk (Inflow)');
        $response->assertSee('Kas Keluar (Outflow)');
    }

    /**
     * 5. Staf Keuangan (Finance) dapat mengakses halaman ringkasan keuangan.
     */
    public function test_finance_staff_can_access_finances_page(): void
    {
        $org = Organization::factory()->create();
        $finance = $this->createFinanceStaff($org);

        $response = $this->actingAs($finance)->get(route('admin.finances.index'));
        $response->assertStatus(200);
    }

    /**
     * 6. Auditor dapat mengakses ringkasan keuangan dalam mode audit/read-only.
     */
    public function test_auditor_can_access_finances_page(): void
    {
        $org = Organization::factory()->create();
        $auditor = $this->createAuditor($org);

        $response = $this->actingAs($auditor)->get(route('admin.finances.index'));
        $response->assertStatus(200);
    }

    /**
     * 7. Multi-Tenant: Admin Organisasi hanya melihat transaksi kas organisasinya sendiri.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_transactions(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Lembaga A']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga B']);

        $adminA = $this->createOrganizationAdmin($orgA);

        FundTransaction::create([
            'organization_id' => $orgA->id,
            'transaction_code' => 'TXN-ORGA-001',
            'type' => 'credit_donation',
            'amount' => 15000000,
            'balance_after' => 15000000,
            'description' => 'Donasi Infaq Program Org A',
            'transaction_date' => now(),
            'created_by' => $adminA->id,
        ]);

        FundTransaction::create([
            'organization_id' => $orgB->id,
            'transaction_code' => 'TXN-ORGB-999',
            'type' => 'credit_donation',
            'amount' => 50000000,
            'balance_after' => 50000000,
            'description' => 'Donasi Rahasia Org B',
            'transaction_date' => now(),
            'created_by' => $adminA->id,
        ]);

        Livewire::actingAs($adminA)
            ->test(FinancialOverview::class, ['defaultTab' => 'cash_flow'])
            ->assertSee('TXN-ORGA-001')
            ->assertSee('Donasi Infaq Program Org A')
            ->assertDontSee('TXN-ORGB-999')
            ->assertDontSee('Donasi Rahasia Org B');
    }

    /**
     * 8. Super Admin dapat memfilter ringkasan keuangan berdasarkan organisasi.
     */
    public function test_super_admin_can_filter_finances_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Lembaga A']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga B']);

        $superAdmin = $this->createSuperAdmin();

        FundTransaction::create([
            'organization_id' => $orgA->id,
            'transaction_code' => 'TXN-A-TARGET',
            'type' => 'credit_donation',
            'amount' => 1000000,
            'balance_after' => 1000000,
            'description' => 'Transaksi Khusus Lembaga A',
            'transaction_date' => now(),
            'created_by' => $superAdmin->id,
        ]);

        FundTransaction::create([
            'organization_id' => $orgB->id,
            'transaction_code' => 'TXN-B-TARGET',
            'type' => 'credit_donation',
            'amount' => 2000000,
            'balance_after' => 2000000,
            'description' => 'Transaksi Khusus Lembaga B',
            'transaction_date' => now(),
            'created_by' => $superAdmin->id,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(FinancialOverview::class, ['defaultTab' => 'cash_flow'])
            ->set('selectedOrgId', $orgA->id)
            ->assertSee('TXN-A-TARGET')
            ->assertDontSee('TXN-B-TARGET')
            ->set('selectedOrgId', $orgB->id)
            ->assertSee('TXN-B-TARGET')
            ->assertDontSee('TXN-A-TARGET');
    }

    /**
     * 9. Livewire dapat berpindah antar tab: summary, cash_flow, allocations, categories.
     */
    public function test_livewire_can_switch_tabs(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        Livewire::actingAs($admin)
            ->test(FinancialOverview::class)
            ->assertSet('activeTab', 'summary')
            ->call('switchTab', 'cash_flow')
            ->assertSet('activeTab', 'cash_flow')
            ->call('switchTab', 'allocations')
            ->assertSet('activeTab', 'allocations')
            ->call('switchTab', 'categories')
            ->assertSet('activeTab', 'categories');
    }

    /**
     * 10. Livewire dapat memfilter transaksi berdasarkan tipe mutasi kas.
     */
    public function test_livewire_can_filter_transactions_by_type(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        FundTransaction::create([
            'organization_id' => $org->id,
            'transaction_code' => 'TXN-CR-01',
            'type' => 'credit_donation',
            'amount' => 5000000,
            'balance_after' => 5000000,
            'description' => 'Donasi Tunai Donatur',
            'transaction_date' => now(),
            'created_by' => $admin->id,
        ]);

        FundTransaction::create([
            'organization_id' => $org->id,
            'transaction_code' => 'TXN-DB-01',
            'type' => 'debit_expense',
            'amount' => 1000000,
            'balance_after' => 4000000,
            'description' => 'Pembelian ATK dan Logistik',
            'transaction_date' => now(),
            'created_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(FinancialOverview::class, ['defaultTab' => 'cash_flow'])
            ->assertSee('TXN-CR-01')
            ->assertSee('TXN-DB-01')
            ->set('typeFilter', 'debit_expense')
            ->assertSee('TXN-DB-01')
            ->assertDontSee('TXN-CR-01');
    }

    /**
     * 11. Livewire dapat mencari transaksi kas berdasarkan kode atau deskripsi.
     */
    public function test_livewire_can_search_transactions(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        FundTransaction::create([
            'organization_id' => $org->id,
            'transaction_code' => 'TXN-SEARCH-123',
            'type' => 'credit_donation',
            'amount' => 3000000,
            'balance_after' => 3000000,
            'description' => 'Uraian Spesifik Kata Kunci ABC',
            'transaction_date' => now(),
            'created_by' => $admin->id,
        ]);

        FundTransaction::create([
            'organization_id' => $org->id,
            'transaction_code' => 'TXN-OTHER-456',
            'type' => 'credit_donation',
            'amount' => 2000000,
            'balance_after' => 5000000,
            'description' => 'Uraian Lainnya XYZ',
            'transaction_date' => now(),
            'created_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(FinancialOverview::class, ['defaultTab' => 'cash_flow'])
            ->set('searchTx', 'Kata Kunci ABC')
            ->assertSee('TXN-SEARCH-123')
            ->assertDontSee('TXN-OTHER-456');
    }

    /**
     * 12. Pengguna berwenang dapat mencatat alokasi dana program baru via modal Livewire.
     */
    public function test_authorized_user_can_create_fund_allocation_via_livewire_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Program Bantuan Pangan Dhuafa',
            'collected_amount' => 25000000,
        ]);

        Livewire::actingAs($admin)
            ->test(FinancialOverview::class, ['defaultTab' => 'allocations'])
            ->call('openAllocationModal')
            ->assertSet('showAllocationModal', true)
            ->set('allocation_program_id', $program->id)
            ->set('allocation_amount', 10000000)
            ->set('allocation_date', now()->toDateString())
            ->set('allocation_purpose', 'Alokasi paket sembako gelombang I')
            ->call('saveAllocation')
            ->assertHasNoErrors()
            ->assertSet('showAllocationModal', false);

        $this->assertDatabaseHas('fund_allocations', [
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'allocated_amount' => 10000000,
            'purpose' => 'Alokasi paket sembako gelombang I',
        ]);
    }

    /**
     * 13. Alokasi dana ditolak jika nominal melebihi sisa dana terkumpul pada program.
     */
    public function test_allocation_fails_when_amount_exceeds_available_collected_funds(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Program Bantuan Air Bersih',
            'collected_amount' => 5000000,
        ]);

        Livewire::actingAs($admin)
            ->test(FinancialOverview::class, ['defaultTab' => 'allocations'])
            ->call('openAllocationModal')
            ->set('allocation_program_id', $program->id)
            ->set('allocation_amount', 10000000) // Melebihi 5.000.000
            ->set('allocation_date', now()->toDateString())
            ->set('allocation_purpose', 'Pengadaan pipa air')
            ->call('saveAllocation')
            ->assertHasErrors(['allocation_amount']);

        $this->assertDatabaseMissing('fund_allocations', [
            'donation_program_id' => $program->id,
            'allocated_amount' => 10000000,
        ]);
    }

    /**
     * 14. Pemilihan program pada modal alokasi otomatis menghitung sisa dana yang tersedia.
     */
    public function test_allocation_modal_updates_available_funds_when_program_selected(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'collected_amount' => 15000000,
        ]);

        FundAllocation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'allocation_code' => 'ALC-TEST-001',
            'allocated_amount' => 5000000,
            'allocation_date' => now()->toDateString(),
            'purpose' => 'Alokasi awal',
            'approved_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(FinancialOverview::class)
            ->call('openAllocationModal')
            ->set('allocation_program_id', $program->id)
            ->assertSet('availableProgramFunds', 10000000.00); // 15jt - 5jt = 10jt
    }

    /**
     * 15. Pengguna berwenang dapat mengunduh berkas ekspor CSV arus kas.
     */
    public function test_authorized_user_can_export_cash_flow_csv(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        FundTransaction::create([
            'organization_id' => $org->id,
            'transaction_code' => 'TXN-EXPORT-TEST',
            'type' => 'credit_donation',
            'amount' => 7500000,
            'balance_after' => 7500000,
            'description' => 'Transaksi untuk testing ekspor CSV',
            'transaction_date' => now(),
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.finances.export.cashflow'));
        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type') ?? '', 'text/csv'));
    }

    /**
     * 16. Web controller dapat menyimpan alokasi dana via form POST.
     */
    public function test_web_controller_can_store_allocation_via_post(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'collected_amount' => 20000000,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.finances.allocations.store'), [
            'donation_program_id' => $program->id,
            'allocated_amount' => 8000000,
            'allocation_date' => now()->toDateString(),
            'purpose' => 'Alokasi operasional distribusi bantuan',
        ]);

        $response->assertRedirect(route('admin.finances.index', ['tab' => 'allocations']));
        $this->assertDatabaseHas('fund_allocations', [
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'allocated_amount' => 8000000,
        ]);
    }

    /**
     * 17. Anti-IDOR: Admin tidak dapat membuat alokasi dari program organisasi lain.
     */
    public function test_anti_idor_cannot_allocate_from_other_organization_program(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Lembaga A']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga B']);

        $adminA = $this->createOrganizationAdmin($orgA);

        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'collected_amount' => 50000000,
        ]);

        $response = $this->actingAs($adminA)->post(route('admin.finances.allocations.store'), [
            'donation_program_id' => $programB->id,
            'allocated_amount' => 5000000,
            'allocation_date' => now()->toDateString(),
            'purpose' => 'Ilegal allocation across tenant',
        ]);

        $response->assertStatus(404);
        $this->assertDatabaseMissing('fund_allocations', [
            'donation_program_id' => $programB->id,
            'purpose' => 'Ilegal allocation across tenant',
        ]);
    }
}
