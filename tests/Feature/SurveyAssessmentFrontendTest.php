<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Assistance\SurveyAssessmentIndex;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\BeneficiaryAssessment;
use App\Models\BeneficiarySurvey;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SurveyAssessmentFrontendTest extends TestCase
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
     * 1. Pengguna tamu dialihkan ke halaman login saat mengakses modul survei.
     */
    public function test_guest_is_redirected_to_login_when_accessing_surveys_page(): void
    {
        $response = $this->get(route('admin.surveys.index'));
        $response->assertRedirect(route('login'));

        $responseShow = $this->get('/admin/surveys/1');
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin survei & asesmen ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_surveys_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.surveys.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses direktori survei & penilaian kelayakan.
     */
    public function test_super_admin_can_access_surveys_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.surveys.index'));
        $response->assertOk();
        $response->assertSeeText('Survei Lapangan & Penilaian Kelayakan');
        $response->assertSeeLivewire(SurveyAssessmentIndex::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses direktori survei & penilaian kelayakan.
     */
    public function test_admin_organisasi_can_access_surveys_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.surveys.index'));
        $response->assertOk();
        $response->assertSeeText('Survei Lapangan & Penilaian Kelayakan');
        $response->assertSeeLivewire(SurveyAssessmentIndex::class);
    }

    /**
     * 5. Petugas Sosial dapat mengakses direktori survei & penilaian kelayakan.
     */
    public function test_petugas_sosial_can_access_surveys_page(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $response = $this->actingAs($petugas)->get(route('admin.surveys.index'));
        $response->assertOk();
        $response->assertSeeLivewire(SurveyAssessmentIndex::class);
    }

    /**
     * 6. Auditor dapat mengakses direktori survei & penilaian kelayakan secara read-only.
     */
    public function test_auditor_can_access_surveys_page(): void
    {
        $org = Organization::factory()->create();
        $auditor = $this->createAuditor($org);

        $response = $this->actingAs($auditor)->get(route('admin.surveys.index'));
        $response->assertOk();
        $response->assertSeeLivewire(SurveyAssessmentIndex::class);
    }

    /**
     * 7. Isolasi multi-tenant: Admin Organisasi hanya melihat survei milik organisasinya.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_surveys(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $userA = $this->createPetugasSosial($orgA);
        $userB = $this->createPetugasSosial($orgB);

        $benA = Beneficiary::factory()->create(['organization_id' => $orgA->id]);
        $benB = Beneficiary::factory()->create(['organization_id' => $orgB->id]);

        $typeA = AssistanceType::factory()->create(['organization_id' => $orgA->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $orgB->id]);

        $appA = AssistanceApplication::factory()->create([
            'organization_id' => $orgA->id,
            'beneficiary_id' => $benA->id,
            'assistance_type_id' => $typeA->id,
            'application_code' => 'APP-SURVEY-AAA',
        ]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'beneficiary_id' => $benB->id,
            'assistance_type_id' => $typeB->id,
            'application_code' => 'APP-SURVEY-BBB',
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $appA->id,
            'surveyor_id' => $userA->id,
            'field_findings' => 'Temuan Organisasi A Faktual',
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $appB->id,
            'surveyor_id' => $userB->id,
            'field_findings' => 'Temuan Organisasi B Rahasia',
        ]);

        Livewire::actingAs($adminA)
            ->test(SurveyAssessmentIndex::class)
            ->assertSee('APP-SURVEY-AAA')
            ->assertDontSee('APP-SURVEY-BBB')
            ->assertSee('Temuan Organisasi A Faktual')
            ->assertDontSee('Temuan Organisasi B Rahasia');
    }

    /**
     * 8. Super Admin dapat memfilter survei berdasarkan organisasi.
     */
    public function test_super_admin_can_filter_surveys_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        $superAdmin = $this->createSuperAdmin();
        $userA = $this->createPetugasSosial($orgA);
        $userB = $this->createPetugasSosial($orgB);

        $appA = AssistanceApplication::factory()->create([
            'organization_id' => $orgA->id,
            'application_code' => 'APP-ORG-AAA',
        ]);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'application_code' => 'APP-ORG-BBB',
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $appA->id,
            'surveyor_id' => $userA->id,
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $appB->id,
            'surveyor_id' => $userB->id,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(SurveyAssessmentIndex::class)
            ->assertSee('APP-ORG-AAA')
            ->assertSee('APP-ORG-BBB')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('APP-ORG-AAA')
            ->assertDontSee('APP-ORG-BBB');
    }

    /**
     * 9. Pengguna dapat berganti tab antar Survei, Asesmen Formal, dan Antrean Menunggu Survei.
     */
    public function test_livewire_can_switch_tabs(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->assertSet('activeTab', 'surveys')
            ->call('setActiveTab', 'assessments')
            ->assertSet('activeTab', 'assessments')
            ->call('setActiveTab', 'pending_queue')
            ->assertSet('activeTab', 'pending_queue');
    }

    /**
     * 10. Livewire dapat mencari survei berdasarkan temuan, alamat, atau kode pengajuan.
     */
    public function test_livewire_can_search_surveys(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $ben1 = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Bambang Sudibyo']);
        $ben2 = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Kartini Kartono']);

        $app1 = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben1->id,
            'application_code' => 'APP-SURV-01',
        ]);

        $app2 = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben2->id,
            'application_code' => 'APP-SURV-02',
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $app1->id,
            'surveyor_id' => $petugas->id,
            'field_findings' => 'Kondisi atap rumah bocor parah',
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $app2->id,
            'surveyor_id' => $petugas->id,
            'field_findings' => 'Anak sulung putus sekolah SMA',
        ]);

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->set('search', 'bocor')
            ->assertSee('APP-SURV-01')
            ->assertDontSee('APP-SURV-02')
            ->set('search', 'Kartini')
            ->assertSee('APP-SURV-02')
            ->assertDontSee('APP-SURV-01');
    }

    /**
     * 11. Livewire dapat memfilter hasil survei berdasarkan rekomendasi.
     */
    public function test_livewire_can_filter_surveys_by_recommendation(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $app1 = AssistanceApplication::factory()->create(['organization_id' => $org->id, 'application_code' => 'APP-HIGH-REC']);
        $app2 = AssistanceApplication::factory()->create(['organization_id' => $org->id, 'application_code' => 'APP-NOT-REC']);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $app1->id,
            'surveyor_id' => $petugas->id,
            'recommendation' => 'highly_recommended',
        ]);

        BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $app2->id,
            'surveyor_id' => $petugas->id,
            'recommendation' => 'not_recommended',
        ]);

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->set('recommendationFilter', 'highly_recommended')
            ->assertSee('APP-HIGH-REC')
            ->assertDontSee('APP-NOT-REC');
    }

    /**
     * 12. Livewire dapat memfilter penilaian formal berdasarkan keputusan kelayakan (decision).
     */
    public function test_livewire_can_filter_assessments_by_decision(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $app1 = AssistanceApplication::factory()->create(['organization_id' => $org->id, 'application_code' => 'APP-ASSESS-ELIG']);
        $app2 = AssistanceApplication::factory()->create(['organization_id' => $org->id, 'application_code' => 'APP-ASSESS-INEL']);

        BeneficiaryAssessment::factory()->create([
            'assistance_application_id' => $app1->id,
            'assessor_id' => $admin->id,
            'eligibility_decision' => 'eligible',
        ]);

        BeneficiaryAssessment::factory()->create([
            'assistance_application_id' => $app2->id,
            'assessor_id' => $admin->id,
            'eligibility_decision' => 'ineligible',
        ]);

        Livewire::actingAs($admin)
            ->test(SurveyAssessmentIndex::class)
            ->call('setActiveTab', 'assessments')
            ->set('decisionFilter', 'eligible')
            ->assertSee('APP-ASSESS-ELIG')
            ->assertDontSee('APP-ASSESS-INEL');
    }

    /**
     * 13. Petugas Sosial dapat mencatat hasil survei lapangan faktual dan upload foto dokumentasi via Livewire.
     */
    public function test_petugas_sosial_can_record_survey_via_livewire_modal(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id, 'address' => 'Jl. Kenanga No. 12']);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'status' => 'submitted',
        ]);

        $fakePhoto = UploadedFile::fake()->image('survey_house.jpg');

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->call('openSurveyModal', $app->id)
            ->assertSet('showSurveyModal', true)
            ->set('surveyDate', now()->toDateString())
            ->set('locationAddress', 'Jl. Kenanga No. 12, RT 02/03')
            ->set('housingScore', 40.00)
            ->set('economicScore', 45.00)
            ->set('recommendation', 'highly_recommended')
            ->set('fieldFindings', 'Kondisi rumah dinding papan lapuk, sanitasi MCK rusak total.')
            ->set('photos', [$fakePhoto])
            ->call('submitSurvey')
            ->assertSet('showSurveyModal', false)
            ->assertSet('feedbackType', 'success');

        $this->assertDatabaseHas('beneficiary_surveys', [
            'assistance_application_id' => $app->id,
            'surveyor_id' => $petugas->id,
            'recommendation' => 'highly_recommended',
            'housing_score' => 40.00,
            'economic_score' => 45.00,
            'total_score' => 85.00,
        ]);

        // Verifikasi bahwa status pengajuan otomatis terupdate menjadi surveyed
        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'surveyed',
        ]);
    }

    /**
     * 14. Asesor / Admin dapat mencatat penilaian kelayakan formal dan menetapkan keputusan eligible (approved).
     */
    public function test_assessor_can_record_assessment_via_livewire_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id]);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'requested_amount' => 1500000.00,
            'status' => 'surveyed',
        ]);

        Livewire::actingAs($admin)
            ->test(SurveyAssessmentIndex::class)
            ->call('openAssessmentModal', $app->id)
            ->assertSet('showAssessmentModal', true)
            ->set('finalScore', 88.50)
            ->set('eligibilityDecision', 'eligible')
            ->set('approvedAmount', 1500000.00)
            ->set('assessmentSummary', 'Memenuhi kriteria desil 1 kemiskinan dan berkas dokumen terverifikasi valid.')
            ->call('submitAssessment')
            ->assertSet('showAssessmentModal', false)
            ->assertSet('feedbackType', 'success');

        $this->assertDatabaseHas('beneficiary_assessments', [
            'assistance_application_id' => $app->id,
            'assessor_id' => $admin->id,
            'final_score' => 88.50,
            'eligibility_decision' => 'eligible',
        ]);

        // Status pengajuan bantuan otomatis diperbarui menjadi approved
        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'approved',
            'approved_amount' => 1500000.00,
        ]);
    }

    /**
     * 15. Asesor dapat menolak pengajuan via asesmen kelayakan (ineligible -> status rejected).
     */
    public function test_assessor_can_reject_via_assessment(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'status' => 'surveyed',
        ]);

        Livewire::actingAs($admin)
            ->test(SurveyAssessmentIndex::class)
            ->call('openAssessmentModal', $app->id)
            ->set('finalScore', 30.00)
            ->set('eligibilityDecision', 'ineligible')
            ->set('assessmentSummary', 'Penghasilan pemohon di atas UMR regional.')
            ->call('submitAssessment');

        $this->assertDatabaseHas('beneficiary_assessments', [
            'assistance_application_id' => $app->id,
            'eligibility_decision' => 'ineligible',
        ]);

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'rejected',
            'rejection_reason' => 'Penghasilan pemohon di atas UMR regional.',
        ]);
    }

    /**
     * 16. Livewire dapat membuka dan menutup modal Quick View survei.
     */
    public function test_livewire_can_open_and_close_quick_survey_modal(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'application_code' => 'APP-QUICK-SURVEY',
        ]);

        $survey = BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $app->id,
            'surveyor_id' => $petugas->id,
            'total_score' => 90.00,
        ]);

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->assertSet('showQuickSurveyModal', false)
            ->call('openQuickSurvey', $survey->id)
            ->assertSet('showQuickSurveyModal', true)
            ->assertSet('quickAppCode', 'APP-QUICK-SURVEY')
            ->assertSet('quickTotalScore', 90.00)
            ->call('closeQuickSurvey')
            ->assertSet('showQuickSurveyModal', false);
    }

    /**
     * 17. Admin dapat melihat halaman detail laporan survei lapangan.
     */
    public function test_admin_can_view_survey_show_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $petugas = $this->createPetugasSosial($org);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'application_code' => 'APP-SHOW-SURVEY',
        ]);

        $survey = BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $app->id,
            'surveyor_id' => $petugas->id,
            'field_findings' => 'Catatan survei detail show page.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.surveys.show', $survey));
        $response->assertOk();
        $response->assertSeeText('APP-SHOW-SURVEY');
        $response->assertSeeText('Catatan survei detail show page.');
    }

    /**
     * 18. Anti-IDOR: Admin tidak dapat melihat survei organisasi lain.
     */
    public function test_anti_idor_admin_cannot_access_other_organization_survey_show(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $userB = $this->createPetugasSosial($orgB);

        $appB = AssistanceApplication::factory()->create(['organization_id' => $orgB->id]);
        $surveyB = BeneficiarySurvey::factory()->create([
            'assistance_application_id' => $appB->id,
            'surveyor_id' => $userB->id,
        ]);

        $response = $this->actingAs($adminA)->get(route('admin.surveys.show', $surveyB));
        $response->assertStatus(404);
    }

    /**
     * 19. Anti-IDOR pada Livewire: Admin tidak dapat mencatat survei untuk pengajuan organisasi lain.
     */
    public function test_anti_idor_in_livewire_survey_submission(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $appB = AssistanceApplication::factory()->create(['organization_id' => $orgB->id]);

        Livewire::actingAs($adminA)
            ->test(SurveyAssessmentIndex::class)
            ->call('openSurveyModal', $appB->id)
            ->assertStatus(404);
    }

    /**
     * 20. Validasi gagal saat mencatat survei tanpa temuan lapangan.
     */
    public function test_survey_submission_validation_fails_with_missing_fields(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);
        $app = AssistanceApplication::factory()->create(['organization_id' => $org->id]);

        Livewire::actingAs($petugas)
            ->test(SurveyAssessmentIndex::class)
            ->call('openSurveyModal', $app->id)
            ->set('fieldFindings', '')
            ->call('submitSurvey')
            ->assertHasErrors(['fieldFindings' => 'required']);
    }

    /**
     * 21. Web POST endpoint controller dapat mencatat survei lapangan.
     */
    public function test_web_controller_can_store_survey_via_post(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);
        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($petugas)->post(route('admin.applications.surveys.store', $app), [
            'survey_date' => now()->toDateString(),
            'location_address' => 'Alamat web controller test',
            'housing_score' => 45.00,
            'economic_score' => 50.00,
            'recommendation' => 'recommended',
            'field_findings' => 'Hasil survei via form web POST controller.',
        ]);

        $response->assertRedirect(route('admin.applications.show', $app));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('beneficiary_surveys', [
            'assistance_application_id' => $app->id,
            'field_findings' => 'Hasil survei via form web POST controller.',
        ]);
    }

    /**
     * 22. Web POST endpoint controller dapat mencatat penilaian formal (assessment).
     */
    public function test_web_controller_can_store_assessment_via_post(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'requested_amount' => 2000000.00,
            'status' => 'surveyed',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.applications.assessments.store', $app), [
            'final_score' => 90.00,
            'eligibility_decision' => 'eligible',
            'approved_amount' => 2000000.00,
            'assessment_summary' => 'Penilaian formal disetujui via form web POST controller.',
        ]);

        $response->assertRedirect(route('admin.applications.show', $app));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('beneficiary_assessments', [
            'assistance_application_id' => $app->id,
            'final_score' => 90.00,
            'eligibility_decision' => 'eligible',
        ]);

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'approved',
            'approved_amount' => 2000000.00,
        ]);
    }
}

