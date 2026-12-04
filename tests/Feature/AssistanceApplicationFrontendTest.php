<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Assistance\ApplicationTable;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssistanceApplicationFrontendTest extends TestCase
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

    protected function createPetugasSosial(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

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
     * 1. Pengguna tamu dialihkan ke halaman login saat mengakses pengajuan bantuan.
     */
    public function test_guest_is_redirected_to_login_when_accessing_applications_page(): void
    {
        $response = $this->get(route('admin.applications.index'));
        $response->assertRedirect(route('login'));

        $responseShow = $this->get('/admin/applications/1');
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin 'applications.view' ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_applications_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.applications.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses modul pengajuan bantuan sosial.
     */
    public function test_super_admin_can_access_applications_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.applications.index'));
        $response->assertOk();
        $response->assertSeeText('Daftar Pengajuan Bantuan Sosial');
        $response->assertSeeLivewire(ApplicationTable::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses modul pengajuan bantuan sosial.
     */
    public function test_admin_organisasi_can_access_applications_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.applications.index'));
        $response->assertOk();
        $response->assertSeeText('Daftar Pengajuan Bantuan Sosial');
        $response->assertSeeLivewire(ApplicationTable::class);
    }

    /**
     * 5. Petugas Sosial dapat mengakses modul pengajuan bantuan sosial.
     */
    public function test_petugas_sosial_can_access_applications_page(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $response = $this->actingAs($petugas)->get(route('admin.applications.index'));
        $response->assertOk();
        $response->assertSeeLivewire(ApplicationTable::class);
    }

    /**
     * 6. Auditor dapat mengakses modul pengajuan bantuan sosial secara read-only.
     */
    public function test_auditor_can_access_applications_page(): void
    {
        $org = Organization::factory()->create();
        $auditor = $this->createAuditor($org);

        $response = $this->actingAs($auditor)->get(route('admin.applications.index'));
        $response->assertOk();
        $response->assertSeeLivewire(ApplicationTable::class);
    }

    /**
     * 7. Isolasi multi-tenant: Admin Organisasi hanya melihat pengajuan milik organisasinya.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_applications(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $typeA = AssistanceType::factory()->create(['organization_id' => $orgA->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $orgB->id]);

        $beneficiaryA = Beneficiary::factory()->create(['organization_id' => $orgA->id]);
        $beneficiaryB = Beneficiary::factory()->create(['organization_id' => $orgB->id]);

        $appA = AssistanceApplication::factory()->create([
            'organization_id' => $orgA->id,
            'beneficiary_id' => $beneficiaryA->id,
            'assistance_type_id' => $typeA->id,
            'application_code' => 'APP-ORG-AAA-001',
        ]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'beneficiary_id' => $beneficiaryB->id,
            'assistance_type_id' => $typeB->id,
            'application_code' => 'APP-ORG-BBB-999',
        ]);

        Livewire::actingAs($adminA)
            ->test(ApplicationTable::class)
            ->assertSee('APP-ORG-AAA-001')
            ->assertDontSee('APP-ORG-BBB-999');
    }

    /**
     * 8. Super Admin dapat melihat semua pengajuan dan memfilter berdasarkan organisasi.
     */
    public function test_super_admin_can_view_all_applications_and_filter_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        $superAdmin = $this->createSuperAdmin();

        $typeA = AssistanceType::factory()->create(['organization_id' => $orgA->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $orgB->id]);

        $beneficiaryA = Beneficiary::factory()->create(['organization_id' => $orgA->id]);
        $beneficiaryB = Beneficiary::factory()->create(['organization_id' => $orgB->id]);

        $appA = AssistanceApplication::factory()->create([
            'organization_id' => $orgA->id,
            'beneficiary_id' => $beneficiaryA->id,
            'assistance_type_id' => $typeA->id,
            'application_code' => 'APP-GLOBAL-AAA',
        ]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'beneficiary_id' => $beneficiaryB->id,
            'assistance_type_id' => $typeB->id,
            'application_code' => 'APP-GLOBAL-BBB',
        ]);

        Livewire::actingAs($superAdmin)
            ->test(ApplicationTable::class)
            ->assertSee('APP-GLOBAL-AAA')
            ->assertSee('APP-GLOBAL-BBB')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('APP-GLOBAL-AAA')
            ->assertDontSee('APP-GLOBAL-BBB');
    }

    /**
     * 9. Livewire dapat mencari permohonan berdasarkan kode, nama mustahik, dan NIK.
     */
    public function test_livewire_can_search_by_code_beneficiary_name_and_nik(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $ben1 = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Rahmat Hidayatullah',
            'nik' => '3201123456780001',
        ]);

        $ben2 = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Nur Halimah',
            'nik' => '3201987654320002',
        ]);

        $app1 = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben1->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-SEARCH-01',
        ]);

        $app2 = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben2->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-SEARCH-02',
        ]);

        // Cari kode pengajuan
        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->set('search', 'SEARCH-01')
            ->assertSee('APP-SEARCH-01')
            ->assertDontSee('APP-SEARCH-02');

        // Cari nama mustahik
        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->set('search', 'Halimah')
            ->assertSee('APP-SEARCH-02')
            ->assertDontSee('APP-SEARCH-01');

        // Cari NIK
        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->set('search', '12345678')
            ->assertSee('APP-SEARCH-01')
            ->assertDontSee('APP-SEARCH-02');
    }

    /**
     * 10. Livewire dapat memfilter permohonan berdasarkan status alur.
     */
    public function test_livewire_can_filter_by_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);

        $submitted = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-SUBMITTED-1',
            'status' => 'submitted',
        ]);

        $approved = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-APPROVED-1',
            'status' => 'approved',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->set('statusFilter', 'submitted')
            ->assertSee('APP-SUBMITTED-1')
            ->assertDontSee('APP-APPROVED-1')
            ->set('statusFilter', 'approved')
            ->assertSee('APP-APPROVED-1')
            ->assertDontSee('APP-SUBMITTED-1');
    }

    /**
     * 11. Livewire dapat memfilter permohonan berdasarkan tingkat urgensi.
     */
    public function test_livewire_can_filter_by_urgency_level(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);

        AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-EMERGENCY',
            'urgency_level' => 'emergency',
        ]);

        AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-LOW-URGENCY',
            'urgency_level' => 'low',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->set('urgencyFilter', 'emergency')
            ->assertSee('APP-EMERGENCY')
            ->assertDontSee('APP-LOW-URGENCY');
    }

    /**
     * 12. Livewire dapat memfilter permohonan berdasarkan jenis bantuan sosial.
     */
    public function test_livewire_can_filter_by_assistance_type(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);

        $type1 = AssistanceType::factory()->create(['organization_id' => $org->id, 'name' => 'Bantuan Sembako']);
        $type2 = AssistanceType::factory()->create(['organization_id' => $org->id, 'name' => 'Biaya Pengobatan']);

        AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type1->id,
            'application_code' => 'APP-SEMBAKO',
        ]);

        AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type2->id,
            'application_code' => 'APP-MEDIS',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->set('assistanceTypeFilter', (string) $type1->id)
            ->assertSee('APP-SEMBAKO')
            ->assertDontSee('APP-MEDIS');
    }

    /**
     * 13. Livewire dapat membuka dan menutup modal Quick View.
     */
    public function test_livewire_can_open_and_close_quick_view_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Siti Nurhaliza']);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-QUICK-01',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->assertSet('showQuickViewModal', false)
            ->call('openQuickView', $app->id)
            ->assertSet('showQuickViewModal', true)
            ->assertSet('quickAppCode', 'APP-QUICK-01')
            ->assertSet('quickBeneficiaryName', 'Siti Nurhaliza')
            ->call('closeQuickView')
            ->assertSet('showQuickViewModal', false);
    }

    /**
     * 14. Pengguna berwenang dapat menelaah dan menyetujui (approve) permohonan dengan nominal kustom.
     */
    public function test_authorized_user_can_review_and_approve_application_with_custom_amount(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'requested_amount' => 1500000.00,
            'status' => 'submitted',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->call('openReviewModal', $app->id)
            ->assertSet('showReviewModal', true)
            ->set('reviewStatus', 'approved')
            ->set('approvedAmount', 2000000.00)
            ->set('officerNotes', 'Disetujui penambahan alokasi setelah survei kondisi darurat.')
            ->call('submitReview')
            ->assertSet('showReviewModal', false)
            ->assertSet('feedbackType', 'success');

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'approved',
            'approved_amount' => 2000000.00,
            'reviewed_by' => $admin->id,
            'officer_notes' => 'Disetujui penambahan alokasi setelah survei kondisi darurat.',
        ]);
    }

    /**
     * 15. Pengguna berwenang dapat menolak (reject) permohonan dengan alasan penolakan wajib.
     */
    public function test_authorized_user_can_reject_application_with_reason(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->call('openReviewModal', $app->id)
            ->set('reviewStatus', 'rejected')
            ->set('rejectionReason', 'Penghasilan pemohon melebihi ambang batas desil kemiskinan.')
            ->call('submitReview')
            ->assertSet('showReviewModal', false);

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'rejected',
            'rejection_reason' => 'Penghasilan pemohon melebihi ambang batas desil kemiskinan.',
            'reviewed_by' => $admin->id,
        ]);
    }

    /**
     * 16. Penolakan tanpa alasan memicu error validasi form.
     */
    public function test_rejection_requires_rejection_reason(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        Livewire::actingAs($admin)
            ->test(ApplicationTable::class)
            ->call('openReviewModal', $app->id)
            ->set('reviewStatus', 'rejected')
            ->set('rejectionReason', '')
            ->call('submitReview')
            ->assertHasErrors(['rejectionReason' => 'required']);
    }

    /**
     * 17. Admin dapat melihat halaman detail berkas pengajuan bantuan.
     */
    public function test_admin_can_view_application_show_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Budi Santoso']);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id, 'name' => 'Bantuan Pendidikan']);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-DETAIL-TEST',
            'reason_of_need' => 'Membutuhkan bantuan SPP sekolah anak yatim.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.applications.show', $app));
        $response->assertOk();
        $response->assertSeeText('APP-DETAIL-TEST');
        $response->assertSeeText('Budi Santoso');
        $response->assertSeeText('Bantuan Pendidikan');
        $response->assertSeeText('Membutuhkan bantuan SPP sekolah anak yatim.');
    }

    /**
     * 18. Anti-IDOR: Admin tidak dapat mengakses halaman detail pengajuan organisasi lain.
     */
    public function test_anti_idor_admin_cannot_access_other_organization_application_show(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $benB = Beneficiary::factory()->create(['organization_id' => $orgB->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $orgB->id]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'beneficiary_id' => $benB->id,
            'assistance_type_id' => $typeB->id,
        ]);

        $response = $this->actingAs($adminA)->get(route('admin.applications.show', $appB));
        $response->assertStatus(404);
    }

    /**
     * 19. Anti-IDOR pada Livewire: Admin tidak dapat membuka modal pengajuan organisasi lain.
     */
    public function test_anti_idor_in_livewire_review_modal(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $benB = Beneficiary::factory()->create(['organization_id' => $orgB->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $orgB->id]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'beneficiary_id' => $benB->id,
            'assistance_type_id' => $typeB->id,
        ]);

        Livewire::actingAs($adminA)
            ->test(ApplicationTable::class)
            ->call('openReviewModal', $appB->id)
            ->assertStatus(404);
    }

    /**
     * 20. Admin dapat memproses review pengajuan via Web POST endpoint controller.
     */
    public function test_admin_can_review_via_web_post_controller(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'requested_amount' => 1000000.00,
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.applications.review', $app), [
            'status' => 'approved',
            'approved_amount' => 1000000.00,
            'officer_notes' => 'Disetujui dari form detail pengajuan.',
        ]);

        $response->assertRedirect(route('admin.applications.show', $app));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'approved',
            'approved_amount' => 1000000.00,
            'reviewed_by' => $admin->id,
        ]);
    }
}

