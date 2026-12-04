<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FieldSurveyAssessmentTest extends TestCase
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
     * Petugas Sosial dapat mencatat hasil survei lapangan beserta bukti dokumentasi foto.
     */
    public function test_petugas_sosial_can_record_field_survey_with_photos(): void
    {
        Storage::fake('public');
        $org = Organization::factory()->create();
        [$petugas, $token] = $this->createPetugasSosial($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        $photo1 = UploadedFile::fake()->image('kondisi_rumah.jpg', 800, 600);
        $photo2 = UploadedFile::fake()->image('dapur_rusak.jpg', 800, 600);

        $payload = [
            'survey_date' => now()->toDateString(),
            'location_address' => 'Jl. Kebon Sirih Barat Dalam No. 14 RT 03/02',
            'housing_score' => 40.00,
            'economic_score' => 45.00,
            'total_score' => 85.00,
            'recommendation' => 'highly_recommended',
            'field_findings' => 'Rumah berlantai tanah, atap bocor parah, penghasilan tidak tetap, dan terdapat lansia sakit.',
            'photos' => [$photo1, $photo2],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/surveys", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'housing_score' => 40.00,
                    'economic_score' => 45.00,
                    'total_score' => 85.00,
                    'recommendation' => 'highly_recommended',
                ],
            ]);

        $this->assertDatabaseHas('beneficiary_surveys', [
            'assistance_application_id' => $application->id,
            'surveyor_id' => $petugas->id,
            'recommendation' => 'highly_recommended',
        ]);

        // Memastikan status pengajuan bantuan sosial otomatis diperbarui menjadi surveyed
        $this->assertEquals('surveyed', $application->fresh()->status);
    }

    /**
     * Admin Organisasi atau Petugas Sosial dapat melihat riwayat survei lapangan pada pengajuan bantuan.
     */
    public function test_admin_or_petugas_can_list_surveys_for_application(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/admin/assistance-applications/{$application->id}/surveys");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Dilarang mencatat survei untuk pengajuan yang sudah ditolak atau selesai (422).
     */
    public function test_cannot_record_survey_for_rejected_or_completed_application(): void
    {
        $org = Organization::factory()->create();
        [$petugas, $token] = $this->createPetugasSosial($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'rejected',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/surveys", [
                'housing_score' => 30,
                'economic_score' => 30,
                'recommendation' => 'recommended',
                'field_findings' => 'Catatan survei.',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Tim Penilai (Assessor) dapat mencatat penilaian kelayakan formal dengan keputusan Eligible (Approved).
     */
    public function test_assessor_can_record_assessment_with_eligible_decision(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'requested_amount' => 2000000,
            'status' => 'surveyed',
        ]);

        $payload = [
            'final_score' => 88.50,
            'eligibility_decision' => 'eligible',
            'assessment_summary' => 'Pemohon memenuhi seluruh kriteria penerima bantuan sosial dan lolos uji kelayakan.',
            'approved_amount' => 1750000,
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/assessments", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'final_score' => 88.50,
                    'eligibility_decision' => 'eligible',
                ],
            ]);

        $this->assertDatabaseHas('beneficiary_assessments', [
            'assistance_application_id' => $application->id,
            'assessor_id' => $admin->id,
            'eligibility_decision' => 'eligible',
        ]);

        // Status pengajuan bantuan otomatis menjadi approved dan approved_amount terisi
        $refreshedApp = $application->fresh();
        $this->assertEquals('approved', $refreshedApp->status);
        $this->assertEquals(1750000.00, (float) $refreshedApp->approved_amount);
    }

    /**
     * Tim Penilai dapat mencatat keputusan Ineligible (Rejected).
     */
    public function test_assessor_can_record_assessment_with_ineligible_decision(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'surveyed',
        ]);

        $payload = [
            'final_score' => 45.00,
            'eligibility_decision' => 'ineligible',
            'assessment_summary' => 'Kondisi ekonomi keluarga tergolong mampu, memiliki kendaraan bermotor dan rumah permanen mewah.',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/assessments", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'eligibility_decision' => 'ineligible',
                ],
            ]);

        // Status pengajuan otomatis berubah menjadi rejected
        $refreshedApp = $application->fresh();
        $this->assertEquals('rejected', $refreshedApp->status);
        $this->assertNotNull($refreshedApp->rejection_reason);
    }

    /**
     * Tim Penilai dapat menetapkan keputusan Pending Data (In Review).
     */
    public function test_assessor_can_record_assessment_with_pending_data(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'surveyed',
        ]);

        $payload = [
            'final_score' => 60.00,
            'eligibility_decision' => 'pending_data',
            'assessment_summary' => 'Membutuhkan berkas tagihan listrik 3 bulan terakhir dan surat rujukan rumah sakit tambahan.',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/assessments", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'eligibility_decision' => 'pending_data',
                ],
            ]);

        $this->assertEquals('in_review', $application->fresh()->status);
    }

    /**
     * Admin dapat melihat riwayat penilaian kelayakan formal pada pengajuan bantuan.
     */
    public function test_admin_can_view_assessments_history(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/admin/assistance-applications/{$application->id}/assessments");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Admin Organisasi dilarang mencatat survei atau penilaian pada pengajuan bantuan yayasan lain (404 anti-IDOR).
     */
    public function test_cannot_record_survey_or_assessment_for_other_organization_application(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenA] = $this->createAdminOrg($orgA);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson("/api/v1/admin/assistance-applications/{$appB->id}/surveys", [
                'housing_score' => 50,
                'economic_score' => 50,
                'recommendation' => 'recommended',
                'field_findings' => 'Catatan.',
            ]);

        $response->assertStatus(404);
    }
}

