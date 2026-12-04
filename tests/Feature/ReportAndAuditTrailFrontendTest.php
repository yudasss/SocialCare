<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Reports\AuditLogTable;
use App\Livewire\Admin\Reports\ReportDashboard;
use App\Models\ActivityLog;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DistributionFund;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportAndAuditTrailFrontendTest extends TestCase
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
     * 1. Pengguna tamu dialihkan ke halaman login saat mengakses halaman laporan akuntabilitas.
     */
    public function test_guest_is_redirected_to_login_when_accessing_reports_page(): void
    {
        $response = $this->get(route('admin.reports.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tamu dialihkan ke halaman login saat mengakses halaman audit log.
     */
    public function test_guest_is_redirected_to_login_when_accessing_audit_logs_page(): void
    {
        $response = $this->get(route('admin.audit-logs.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 3. Pengguna tanpa izin reports.view ditolak dengan 403 Forbidden.
     */
    public function test_user_without_reports_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.reports.index'));
        $response->assertStatus(403);
    }

    /**
     * 4. Pengguna tanpa izin audit.view ditolak dengan 403 Forbidden.
     */
    public function test_user_without_audit_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.audit-logs.index'));
        $response->assertStatus(403);
    }

    /**
     * 5. Super Admin dapat mengakses halaman laporan dan melihat komponen Livewire.
     */
    public function test_super_admin_can_access_reports_and_see_livewire_component(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.reports.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(ReportDashboard::class);
        $response->assertSee('Laporan Akuntabilitas &amp; Transparansi Publik', false);
    }

    /**
     * 6. Admin Organisasi dapat mengakses halaman laporan akuntabilitas.
     */
    public function test_organization_admin_can_access_reports_page(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Insan Mulia']);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.reports.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(ReportDashboard::class);
    }

    /**
     * 7. Staf Keuangan (Finance) dapat mengakses halaman laporan akuntabilitas.
     */
    public function test_finance_staff_can_access_reports_page(): void
    {
        $org = Organization::factory()->create();
        $finance = $this->createFinanceStaff($org);

        $response = $this->actingAs($finance)->get(route('admin.reports.index'));
        $response->assertStatus(200);
    }

    /**
     * 8. Auditor dapat mengakses laporan akuntabilitas dan jejak audit trail.
     */
    public function test_auditor_can_access_reports_and_audit_logs_pages(): void
    {
        $org = Organization::factory()->create();
        $auditor = $this->createAuditor($org);

        $responseReport = $this->actingAs($auditor)->get(route('admin.reports.index'));
        $responseReport->assertStatus(200);

        $responseAudit = $this->actingAs($auditor)->get(route('admin.audit-logs.index'));
        $responseAudit->assertStatus(200);
        $responseAudit->assertSeeLivewire(AuditLogTable::class);
    }

    /**
     * 9. Komponen Livewire ReportDashboard dapat berganti tab secara reaktif.
     */
    public function test_report_dashboard_switches_tabs_reactively(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        Livewire::actingAs($admin)
            ->test(ReportDashboard::class)
            ->assertSet('activeTab', 'donations')
            ->assertSee('Laporan Donasi Masuk')
            ->call('setTab', 'distributions')
            ->assertSet('activeTab', 'distributions')
            ->assertSee('Penyaluran Bantuan')
            ->call('setTab', 'expenses')
            ->assertSet('activeTab', 'expenses')
            ->assertSee('Pengeluaran Kas')
            ->call('setTab', 'transparency')
            ->assertSet('activeTab', 'transparency')
            ->assertSee('Transparansi Publik');
    }

    /**
     * 10. Komponen Livewire ReportDashboard menampilkan ringkasan metrik donasi dengan akurat.
     */
    public function test_report_dashboard_displays_donation_metrics_correctly(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $program = DonationProgram::factory()->create(['organization_id' => $org->id, 'title' => 'Program Donasi Peduli']);

        // 1 Donasi uang terverifikasi Rp 2.500.000
        $donMoney = Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-MONEY-001',
            'type' => 'money',
            'status' => 'verified',
            'donor_name' => 'Ahmad Fauzi',
            'donor_email' => 'ahmad@example.com',
        ]);

        DonationPayment::create([
            'donation_id' => $donMoney->id,
            'payment_method' => 'bank_transfer',
            'nominal_amount' => 2500000,
            'total_amount' => 2500000,
            'payment_status' => 'verified',
            'paid_at' => now(),
        ]);

        // 1 Donasi barang
        Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-GOODS-002',
            'type' => 'goods',
            'status' => 'verified',
            'donor_name' => 'Siti Rahma',
            'donor_email' => 'siti@example.com',
        ]);

        Livewire::actingAs($admin)
            ->test(ReportDashboard::class)
            ->set('activeTab', 'donations')
            ->assertSee('Rp 2.500.000')
            ->assertSee('DON-MONEY-001')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('DON-GOODS-002');
    }

    /**
     * 11. Pengguna berwenang dapat mengunduh berkas ekspor CSV transaksi donasi.
     */
    public function test_authorized_user_can_export_donations_csv(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.reports.export.donations'));
        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type') ?? '', 'text/csv'));
    }

    /**
     * 12. Pengguna berwenang dapat mengunduh berkas ekspor CSV penyaluran bantuan sosial.
     */
    public function test_authorized_user_can_export_distributions_csv(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.reports.export.distributions'));
        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type') ?? '', 'text/csv'));
    }

    /**
     * 13. Pengguna berwenang dapat mengunduh berkas ekspor CSV pengeluaran kas.
     */
    public function test_authorized_user_can_export_expenses_csv(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.reports.export.expenses'));
        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type') ?? '', 'text/csv'));
    }

    /**
     * 14. Pengguna berwenang dapat mengunduh berkas ekspor CSV arus kas.
     */
    public function test_authorized_user_can_export_cash_flow_csv(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.reports.export.cashflow'));
        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type') ?? '', 'text/csv'));
    }

    /**
     * 15. Halaman cetak laporan akuntabilitas resmi menampilkan kop surat dan tabel akuntabilitas lengkap.
     */
    public function test_authorized_user_can_view_print_friendly_accountability_sheet(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Rumah Asih']);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.reports.print'));
        $response->assertStatus(200);
        $response->assertSee('Yayasan Rumah Asih');
        $response->assertSee('LAPORAN AKUNTABILITAS &amp; TRANSPARANSI KEUANGAN PUBLIK', false);
        $response->assertSee('Ringkasan Penghimpunan Donasi');
        $response->assertSee('Ringkasan Penyaluran Bantuan Sosial');
        $response->assertSee('Ringkasan Pengeluaran Operasional');
        $response->assertSee('Ketua / Pimpinan Yayasan');
    }

    /**
     * 16. Komponen Livewire AuditLogTable dapat menampilkan log dan menyaring berdasarkan jenis aksi.
     */
    public function test_audit_log_table_displays_logs_and_filters_by_action(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'login',
            'description' => 'Admin berhasil login ke sistem',
            'ip_address' => '192.168.1.10',
            'created_at' => now(),
        ]);

        ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'approve',
            'description' => 'Persetujuan pengeluaran kas EXP-001',
            'ip_address' => '192.168.1.10',
            'created_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->assertSee('Admin berhasil login ke sistem')
            ->assertSee('Persetujuan pengeluaran kas EXP-001')
            ->set('actionFilter', 'approve')
            ->assertSee('Persetujuan pengeluaran kas EXP-001')
            ->assertDontSee('Admin berhasil login ke sistem');
    }

    /**
     * 17. Pencarian audit log dapat mencocokkan kata kunci uraian dan alamat IP.
     */
    public function test_audit_log_table_searches_by_description_and_ip(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'create',
            'description' => 'Pencatatan program donasi Tanggap Bencana',
            'ip_address' => '10.20.30.40',
            'created_at' => now(),
        ]);

        ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'delete',
            'description' => 'Penghapusan berkas lampiran kedaluwarsa',
            'ip_address' => '172.16.0.5',
            'created_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->set('search', 'Tanggap Bencana')
            ->assertSee('Pencatatan program donasi Tanggap Bencana')
            ->assertDontSee('Penghapusan berkas lampiran kedaluwarsa')
            ->set('search', '172.16.0.5')
            ->assertSee('Penghapusan berkas lampiran kedaluwarsa')
            ->assertDontSee('Tanggap Bencana');
    }

    /**
     * 18. Modal inspeksi audit log menampilkan data properties JSON secara lengkap.
     */
    public function test_audit_log_inspect_modal_displays_properties_json(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $log = ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'approve',
            'description' => 'Persetujuan permohonan bantuan',
            'properties' => [
                'approved_amount' => 5000000,
                'beneficiary_id' => 42,
            ],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->call('openInspectModal', $log->id)
            ->assertSet('showInspectModal', true)
            ->assertSee('5000000')
            ->assertSee('beneficiary_id')
            ->call('closeInspectModal')
            ->assertSet('showInspectModal', false);
    }

    /**
     * 19. Halaman detail audit log menampilkan rincian informasi dan status immutable.
     */
    public function test_authorized_user_can_view_audit_log_show_page(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Mitra Kemanusiaan']);
        $admin = $this->createOrganizationAdmin($org);

        $log = ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'update',
            'description' => 'Pembaruan profil lembaga sosial',
            'ip_address' => '192.168.10.55',
            'user_agent' => 'Mozilla/5.0 Chrome Test Agent',
            'properties' => ['field' => 'address', 'new_val' => 'Jl. Sudirman No. 10'],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.audit-logs.show', $log));
        $response->assertStatus(200);
        $response->assertSee('Aktivitas UPDATE');
        $response->assertSee('Pembaruan profil lembaga sosial');
        $response->assertSee('192.168.10.55');
        $response->assertSee('Mozilla/5.0 Chrome Test Agent');
        $response->assertSee('Immutable Record');
    }

    /**
     * 20. Anti-IDOR: Pengguna dari organisasi lain ditolak (404) saat mengakses detail audit log lembaga lain.
     */
    public function test_tenant_isolation_prevents_viewing_audit_log_of_another_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Organisasi A']);
        $orgB = Organization::factory()->create(['name' => 'Organisasi B']);

        $adminA = $this->createOrganizationAdmin($orgA);
        $adminB = $this->createOrganizationAdmin($orgB);

        $logB = ActivityLog::create([
            'organization_id' => $orgB->id,
            'user_id' => $adminB->id,
            'action' => 'delete',
            'description' => 'Aktivitas internal rahasia Org B',
            'ip_address' => '10.0.0.99',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($adminA)->get(route('admin.audit-logs.show', $logB));
        $response->assertStatus(404);
    }
}

