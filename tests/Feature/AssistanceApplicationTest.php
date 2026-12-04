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
use Tests\TestCase;

class AssistanceApplicationTest extends TestCase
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
     * Helper membuat akun Penerima Bantuan terdaftar dengan token.
     */
    protected function createBeneficiaryUser(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PENERIMA_BANTUAN->value);
        $token = $user->createToken('beneficiary_token')->plainTextToken;

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'status' => 'verified',
        ]);

        return [$user, $token, $beneficiary];
    }

    /**
     * Admin Organisasi dapat melakukan CRUD Jenis Bantuan Sosial.
     */
    public function test_admin_organisasi_can_crud_assistance_types(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // 1. Create
        $responseCreate = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/assistance-types', [
                'name' => 'Bantuan Biaya Pengobatan Kanker',
                'category' => 'cash',
                'standard_amount' => 5000000,
                'description' => 'Bantuan santunan pengobatan medis rumah sakit bagi keluarga prasejahtera.',
                'required_documents' => ['ktp', 'kk', 'sktm', 'medical_letter'],
            ]);

        $responseCreate->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Bantuan Biaya Pengobatan Kanker',
                    'slug' => 'bantuan-biaya-pengobatan-kanker',
                    'standard_amount' => 5000000.00,
                ],
            ]);

        $typeId = $responseCreate->json('data.id');

        // 2. Index
        $responseIndex = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/assistance-types');

        $responseIndex->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // 3. Update
        $responseUpdate = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/admin/assistance-types/{$typeId}", [
                'name' => 'Bantuan Biaya Medis & Pengobatan',
                'standard_amount' => 6000000,
            ]);

        $responseUpdate->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Bantuan Biaya Medis & Pengobatan',
                    'standard_amount' => 6000000.00,
                ],
            ]);

        // 4. Delete
        $responseDelete = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/assistance-types/{$typeId}");

        $responseDelete->assertStatus(200);
        $this->assertSoftDeleted('assistance_types', ['id' => $typeId]);
    }

    /**
     * Admin Organisasi atau Petugas Sosial dapat mendaftarkan permohonan bantuan sosial.
     */
    public function test_admin_or_petugas_can_submit_assistance_application(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id, 'standard_amount' => 2000000]);

        $payload = [
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'requested_amount' => 2500000,
            'urgency_level' => 'high',
            'reason_of_need' => 'Kepala keluarga sakit menahun dan membutuhkan biaya terapi rutin.',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/assistance-applications', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'submitted',
                    'urgency_level' => 'high',
                    'requested_amount' => 2500000.00,
                ],
            ]);

        $code = $response->json('data.application_code');
        $this->assertStringStartsWith('APP-', $code);

        $this->assertDatabaseHas('assistance_applications', [
            'application_code' => $code,
            'beneficiary_id' => $beneficiary->id,
            'status' => 'submitted',
        ]);
    }

    /**
     * Sistem menolak pengajuan bantuan jika penerima bantuan berstatus blacklisted (422).
     */
    public function test_cannot_submit_application_for_blacklisted_beneficiary(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'status' => 'blacklisted',
        ]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $payload = [
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'reason_of_need' => 'Pengajuan bantuan sosial darurat.',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/assistance-applications', $payload);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Penerima bantuan dapat mengajukan permohonan bansos secara mandiri lewat portal.
     */
    public function test_beneficiary_can_submit_application_via_portal(): void
    {
        $org = Organization::factory()->create();
        [$user, $token, $beneficiary] = $this->createBeneficiaryUser($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $payload = [
            'organization_id' => $org->id,
            'assistance_type_id' => $type->id,
            'requested_amount' => 1500000,
            'urgency_level' => 'medium',
            'reason_of_need' => 'Anak sulung membutuhkan pelunasan SPP sekolah untuk ujian.',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/beneficiary-portal/applications', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'submitted',
                    'requested_amount' => 1500000.00,
                ],
            ]);

        $this->assertDatabaseHas('assistance_applications', [
            'beneficiary_id' => $beneficiary->id,
            'organization_id' => $org->id,
        ]);
    }

    /**
     * Penerima bantuan dapat melihat riwayat pengajuan bantuan miliknya.
     */
    public function test_beneficiary_can_view_own_applications_history(): void
    {
        $org = Organization::factory()->create();
        [$user, $token, $beneficiary] = $this->createBeneficiaryUser($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        AssistanceApplication::factory()->count(2)->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/beneficiary-portal/applications');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Admin Organisasi dapat meninjau dan menyetujui pengajuan bantuan sosial (approved).
     */
    public function test_admin_organisasi_can_review_and_approve_application(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'requested_amount' => 2000000,
            'status' => 'submitted',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/review", [
                'status' => 'approved',
                'approved_amount' => 1800000,
                'officer_notes' => 'Disetujui berdasarkan hasil analisis kelayakan ekonomi.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'approved',
                    'approved_amount' => 1800000.00,
                    'officer_notes' => 'Disetujui berdasarkan hasil analisis kelayakan ekonomi.',
                ],
            ]);

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $application->id,
            'status' => 'approved',
            'approved_amount' => 1800000.00,
            'reviewed_by' => $admin->id,
        ]);
    }

    /**
     * Admin Organisasi dapat menolak pengajuan bantuan sosial dengan alasan penolakan.
     */
    public function test_admin_organisasi_can_reject_application_with_reason(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/review", [
                'status' => 'rejected',
                'rejection_reason' => 'Pemohon memiliki penghasilan di atas batas upah minimum provinsi.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'rejected',
                    'rejection_reason' => 'Pemohon memiliki penghasilan di atas batas upah minimum provinsi.',
                ],
            ]);

        $this->assertDatabaseHas('assistance_applications', [
            'id' => $application->id,
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
        ]);
    }

    /**
     * Menolak pengajuan tanpa alasan penolakan akan gagal validasi (422).
     */
    public function test_cannot_reject_without_rejection_reason(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/review", [
                'status' => 'rejected',
                'rejection_reason' => null,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Admin Organisasi dilarang mengakses pengajuan bansos milik yayasan lain (404 anti-IDOR).
     */
    public function test_admin_organisasi_cannot_access_other_organization_application(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenA] = $this->createAdminOrg($orgA);

        $appB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/admin/assistance-applications/{$appB->id}");

        $response->assertStatus(404);
    }

    /**
     * Jenis bantuan tidak dapat dihapus jika masih digunakan pada pengajuan bansos (422).
     */
    public function test_cannot_delete_assistance_type_with_existing_applications(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'assistance_type_id' => $type->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/assistance-types/{$type->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }
}

