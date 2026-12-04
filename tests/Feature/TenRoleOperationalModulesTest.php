<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Assistance\ApplicationTable;
use App\Livewire\Admin\Assistance\DistributionTable;
use App\Livewire\Admin\Assistance\SurveyAssessmentIndex;
use App\Livewire\Admin\Donation\MoneyDonationTable;
use App\Livewire\Admin\Finance\ExpenseTable;
use App\Livewire\Admin\Organization\OrganizationTable;
use App\Livewire\Admin\Program\ProgramTable;
use App\Livewire\Beneficiary\MyApplications;
use App\Livewire\Donor\DonationHistory;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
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

class TenRoleOperationalModulesTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $orgA;
    protected Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->orgA = Organization::factory()->create([
            'name' => 'Yayasan Peduli Sahabat',
            'slug' => 'yayasan-peduli-sahabat',
            'status' => 'verified',
        ]);

        $this->orgB = Organization::factory()->create([
            'name' => 'Yayasan Berkah Bersama',
            'slug' => 'yayasan-berkah-bersama',
            'status' => 'verified',
        ]);
    }

    /**
     * 1. SUPER ADMIN PLATFORM: Verifikasi Organisasi / Yayasan Baru.
     */
    public function test_super_admin_can_verify_pending_organization_via_livewire(): void
    {
        $superAdmin = User::factory()->create([
            'email' => 'superadmin@socialcare.org',
            'organization_id' => null,
        ]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $pendingOrg = Organization::factory()->create([
            'name' => 'Yayasan Insan Mandiri',
            'status' => 'pending',
        ]);

        Livewire::actingAs($superAdmin)
            ->test(OrganizationTable::class)
            ->assertSee('Yayasan Insan Mandiri')
            ->call('updateOrganizationStatus', $pendingOrg->id, 'verified')
            ->assertHasNoErrors();

        $this->assertEquals('verified', $pendingOrg->fresh()->status);
    }

    /**
     * 2. ADMIN ORGANISASI: Manajemen Permohonan Bantuan dan Isolasi Antar-Lembaga.
     */
    public function test_admin_organisasi_can_manage_applications_with_tenant_isolation(): void
    {
        $adminA = User::factory()->create([
            'email' => 'admin.peduli@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $adminA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $typeA = AssistanceType::factory()->create(['organization_id' => $this->orgA->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $this->orgB->id]);

        $benA = Beneficiary::factory()->create(['organization_id' => $this->orgA->id, 'full_name' => 'Mustahik Org A']);
        $benB = Beneficiary::factory()->create(['organization_id' => $this->orgB->id, 'full_name' => 'Mustahik Org B']);

        $appA = AssistanceApplication::factory()->create([
            'organization_id' => $this->orgA->id,
            'beneficiary_id' => $benA->id,
            'assistance_type_id' => $typeA->id,
            'application_code' => 'APP-ORG-A-101',
        ]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $this->orgB->id,
            'beneficiary_id' => $benB->id,
            'assistance_type_id' => $typeB->id,
            'application_code' => 'APP-ORG-B-202',
        ]);

        Livewire::actingAs($adminA)
            ->test(ApplicationTable::class)
            ->assertSee('APP-ORG-A-101')
            ->assertDontSee('APP-ORG-B-202');
    }

    /**
     * 3. FINANCE / BENDAHARA: Penegakan Prinsip Maker-Checker pada Pengeluaran Kas.
     */
    public function test_finance_maker_checker_strictly_prevents_maker_from_approving_own_expense(): void
    {
        $maker = User::factory()->create([
            'name' => 'Staf Finance Pembuat',
            'email' => 'finance.maker@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $maker->assignRole(RoleEnum::FINANCE->value);

        $checker = User::factory()->create([
            'name' => 'Bendahara Pemeriksa',
            'email' => 'finance.checker@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $checker->assignRole(RoleEnum::FINANCE->value);

        $category = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);

        // Simulasikan saldo kas awal
        FundTransaction::factory()->create([
            'organization_id' => $this->orgA->id,
            'type' => 'credit_donation',
            'amount' => 50000000,
            'balance_after' => 50000000,
        ]);

        $expense = Expense::factory()->create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $category->id,
            'created_by' => $maker->id,
            'amount' => 2500000,
            'status' => 'pending',
        ]);

        // 1. Pembuat (Maker) mencoba menyetujui sendiri -> DIBLOKIR
        Livewire::actingAs($maker)
            ->test(ExpenseTable::class)
            ->call('approveExpense', $expense->id);

        $this->assertEquals('pending', $expense->fresh()->status);

        // 2. Pejabat lain (Checker) menyetujui -> BERHASIL
        Livewire::actingAs($checker)
            ->test(ExpenseTable::class)
            ->call('approveExpense', $expense->id);

        $this->assertEquals('approved', $expense->fresh()->status);
    }

    /**
     * 4. VERIFIKATOR DONASI: Verifikasi Bukti Transfer Manual Masuk.
     */
    public function test_verifikator_donasi_can_verify_manual_bank_transfer(): void
    {
        $verifikator = User::factory()->create([
            'email' => 'verifikator.eko@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $verifikator->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);

        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
            'status' => 'pending',
            'donation_code' => 'DON-MANUAL-001',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_method' => 'manual_bank_transfer',
            'nominal_amount' => 500000,
            'unique_code' => 123,
            'total_amount' => 500123,
            'payment_status' => 'pending',
            'payment_proof_path' => 'proofs/transfer_sample.jpg',
        ]);

        Livewire::actingAs($verifikator)
            ->test(MoneyDonationTable::class)
            ->assertSee('DON-MANUAL-001')
            ->call('confirmVerify', $donation->id);

        $this->assertEquals('verified', $donation->fresh()->status);
    }

    /**
     * 5. VERIFIKATOR DONASI: Penolakan Donasi dengan Alasan yang Jelas.
     */
    public function test_verifikator_donasi_can_reject_donation_with_reason(): void
    {
        $verifikator = User::factory()->create([
            'email' => 'verifikator.eko@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $verifikator->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);

        $donation = Donation::factory()->create([
            'organization_id' => $this->orgA->id,
            'type' => 'money',
            'status' => 'pending',
            'donation_code' => 'DON-REJECT-001',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_method' => 'manual_bank_transfer',
            'payment_status' => 'pending',
        ]);

        Livewire::actingAs($verifikator)
            ->test(MoneyDonationTable::class)
            ->call('openRejectModal', $donation->id)
            ->set('rejectionReason', 'Bukti mutasi rekening tidak ditemukan atau struk buram.')
            ->call('confirmReject');

        $this->assertEquals('rejected', $donation->fresh()->status);
    }

    /**
     * 6. MANAJER PROGRAM: Akses Manajemen Kampanye dan Proteksi dari Modul Pengeluaran Kas.
     */
    public function test_manajer_program_can_view_campaigns_and_is_forbidden_from_expenses(): void
    {
        $manajer = User::factory()->create([
            'email' => 'manajer.hendro@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $manajer->assignRole(RoleEnum::MANAJER_PROGRAM->value);

        DonationProgram::factory()->create([
            'organization_id' => $this->orgA->id,
            'title' => 'Program Beasiswa Anak Bangsa',
        ]);

        // Dapat mengakses tabel program donasi
        Livewire::actingAs($manajer)
            ->test(ProgramTable::class)
            ->assertSee('Program Beasiswa Anak Bangsa');

        // Dilarang mengakses modul pencatatan dan persetujuan pengeluaran kas
        $response = $this->actingAs($manajer)->get('/admin/expenses');
        $response->assertStatus(403);
    }

    /**
     * 7. PETUGAS SOSIAL: Melakukan Asesmen Lapangan dan Memberikan Rekomendasi.
     */
    public function test_petugas_sosial_can_submit_field_survey_assessment(): void
    {
        $petugas = User::factory()->create([
            'email' => 'petugas.budi@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $petugas->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $ben = Beneficiary::factory()->create([
            'organization_id' => $this->orgA->id,
            'full_name' => 'Keluarga Bpk. Sastro',
        ]);

        $type = AssistanceType::factory()->create(['organization_id' => $this->orgA->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $this->orgA->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->set('activeTab', 'pending_queue')
            ->assertSee('Keluarga Bpk. Sastro')
            ->call('openSurveyModal', $app->id)
            ->set('surveyDate', now()->toDateString())
            ->set('locationAddress', 'Jl. Kenari No. 12, RT 03/05')
            ->set('housingScore', 35.00)
            ->set('economicScore', 45.00)
            ->set('recommendation', 'recommended')
            ->set('fieldFindings', 'Kondisi rumah semi permanen, penghasilan tidak tetap, sangat membutuhkan bantuan.')
            ->call('submitSurvey');

        $this->assertDatabaseHas('beneficiary_surveys', [
            'assistance_application_id' => $app->id,
            'surveyor_id' => $petugas->id,
            'recommendation' => 'recommended',
        ]);
    }

    /**
     * 8. AUDITOR INDEPENDEN: STRICTLY READ-ONLY, Tidak Memiliki Hak Mutasi Keuangan.
     */
    public function test_auditor_independen_is_strictly_read_only_and_cannot_create_expenses(): void
    {
        $auditor = User::factory()->create([
            'email' => 'auditor.syam@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);

        // Dapat melihat tabel audit log dan ringkasan donasi (Read-Only)
        $response = $this->actingAs($auditor)->get('/admin/audit-logs');
        $response->assertStatus(200);

        // Dilarang melakukan mutasi pengeluaran kas (Create/Store)
        $category = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);

        $mutationResponse = $this->actingAs($auditor)->post('/admin/expenses', [
            'expense_category_id' => $category->id,
            'amount' => 500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Alat Tulis',
            'description' => 'Pembelian ATK Audit',
            'status' => 'pending',
        ]);

        $mutationResponse->assertStatus(403);
    }

    /**
     * 9. RELAWAN LAPANGAN: Terisolasi Hanya pada Penyaluran yang Ditugaskan Kepadanya.
     */
    public function test_relawan_lapangan_is_strictly_scoped_to_assigned_distributions(): void
    {
        $relawanA = User::factory()->create([
            'name' => 'Relawan Fajar A',
            'email' => 'relawan.fajar@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $relawanA->assignRole(RoleEnum::RELAWAN->value);

        $relawanB = User::factory()->create([
            'name' => 'Relawan Doni B',
            'email' => 'relawan.doni@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $relawanB->assignRole(RoleEnum::RELAWAN->value);

        $appA = AssistanceApplication::factory()->create(['organization_id' => $this->orgA->id]);
        $appB = AssistanceApplication::factory()->create(['organization_id' => $this->orgA->id]);

        $distA = AssistanceDistribution::factory()->create([
            'organization_id' => $this->orgA->id,
            'assistance_application_id' => $appA->id,
            'officer_id' => $relawanA->id,
            'distribution_code' => 'DIST-TUGAS-FAJAR',
            'status' => 'planned',
        ]);

        $distB = AssistanceDistribution::factory()->create([
            'organization_id' => $this->orgA->id,
            'assistance_application_id' => $appB->id,
            'officer_id' => $relawanB->id,
            'distribution_code' => 'DIST-TUGAS-DONI',
            'status' => 'planned',
        ]);

        // 1. Relawan A hanya melihat tugas dirinya, tidak melihat tugas Relawan B
        Livewire::actingAs($relawanA)
            ->test(DistributionTable::class)
            ->assertSee('DIST-TUGAS-FAJAR')
            ->assertDontSee('DIST-TUGAS-DONI');

        // 2. Relawan A tidak boleh memperbarui tugas milik Relawan B (403 Forbidden)
        Livewire::actingAs($relawanA)
            ->test(DistributionTable::class)
            ->call('openUpdateStatusModal', $distB->id)
            ->assertForbidden();
    }

    /**
     * 10. DONATUR PUBLIK: Riwayat Donasi Terverifikasi Pribadi.
     */
    public function test_donatur_publik_can_view_personal_donation_history(): void
    {
        $donatur = User::factory()->create([
            'name' => 'Ahmad Donatur',
            'email' => 'donatur.ahmad@gmail.com',
            'organization_id' => null,
        ]);
        $donatur->assignRole(RoleEnum::DONATUR->value);

        $donation = Donation::factory()->create([
            'organization_id' => $this->orgA->id,
            'user_id' => $donatur->id,
            'type' => 'money',
            'status' => 'verified',
            'donation_code' => 'DON-MY-HISTORY-777',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'total_amount' => 1000000,
            'payment_status' => 'paid',
        ]);

        Livewire::actingAs($donatur)
            ->test(DonationHistory::class)
            ->assertSee('DON-MY-HISTORY-777');
    }

    /**
     * 11. MUSTAHIK: Pengajuan Permohonan Bantuan dan Pelacakan Status di Portal.
     */
    public function test_mustahik_can_apply_for_assistance_and_track_in_portal(): void
    {
        $mustahik = User::factory()->create([
            'name' => 'Joko Mustahik',
            'email' => 'mustahik.joko@gmail.com',
            'organization_id' => null,
        ]);
        $mustahik->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $type = AssistanceType::factory()->create(['organization_id' => $this->orgA->id]);

        $response = $this->actingAs($mustahik)->post('/beneficiary/apply', [
            'organization_id' => $this->orgA->id,
            'assistance_type_id' => $type->id,
            'urgency_level' => 'high',
            'reason_of_need' => 'Membutuhkan bantuan sembako dan modal usaha mikro untuk bertahan hidup.',
            'nik' => '3201123456780001',
            'phone_number' => '081234567890',
            'address' => 'Kampung Cibinong RT 02/03',
            'city' => 'Bogor',
            'province' => 'Jawa Barat',
            'gender' => 'male',
        ]);

        $response->assertRedirect(route('beneficiary.applications.index'));

        $this->assertDatabaseHas('assistance_applications', [
            'organization_id' => $this->orgA->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        Livewire::actingAs($mustahik)
            ->test(MyApplications::class)
            ->assertSee('Menunggu Review')
            ->assertSee('Mendesak / Tinggi');
    }
}
