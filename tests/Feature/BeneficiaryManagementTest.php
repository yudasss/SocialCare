<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Beneficiary;
use App\Models\BeneficiaryDocument;
use App\Models\BeneficiaryFamily;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeneficiaryManagementTest extends TestCase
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
     * Helper membuat Super Admin dengan token.
     */
    protected function createSuperAdmin(): array
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $user->createToken('super_admin_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Admin Organisasi dapat mendaftarkan penerima bantuan baru beserta anggota keluarga.
     */
    public function test_admin_organisasi_can_create_beneficiary_with_families(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $payload = [
            'nik' => '3276011234560001',
            'family_card_number' => '3276019876540001',
            'full_name' => 'Slamet Riyadi',
            'gender' => 'male',
            'birth_date' => '1980-05-12',
            'phone_number' => '081234567890',
            'address' => 'Jl. Mawar No. 12 RT 02/04',
            'rt_rw' => '002/004',
            'village' => 'Sukamaju',
            'district' => 'Cilodong',
            'city' => 'Depok',
            'province' => 'Jawa Barat',
            'postal_code' => '16415',
            'occupation' => 'Buruh Cuci Motor',
            'monthly_income' => 1100000,
            'dependents_count' => 3,
            'housing_status' => 'rented',
            'families' => [
                [
                    'nik' => '3276011234560002',
                    'full_name' => 'Siti Aminah',
                    'relationship' => 'Istri',
                    'gender' => 'female',
                    'birth_date' => '1985-08-20',
                    'occupation' => 'Ibu Rumah Tangga',
                    'is_dependent' => true,
                ],
                [
                    'nik' => '3276011234560003',
                    'full_name' => 'Bambang Riyadi',
                    'relationship' => 'Anak',
                    'gender' => 'male',
                    'birth_date' => '2012-03-10',
                    'occupation' => 'Pelajar SD',
                    'is_dependent' => true,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/beneficiaries', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'nik' => '3276011234560001',
                    'full_name' => 'Slamet Riyadi',
                    'status' => 'pending',
                ],
            ]);

        $this->assertDatabaseHas('beneficiaries', [
            'organization_id' => $org->id,
            'nik' => '3276011234560001',
            'full_name' => 'Slamet Riyadi',
        ]);

        $this->assertDatabaseHas('beneficiary_families', [
            'full_name' => 'Siti Aminah',
            'relationship' => 'Istri',
        ]);

        $this->assertDatabaseHas('beneficiary_families', [
            'full_name' => 'Bambang Riyadi',
            'relationship' => 'Anak',
        ]);
    }

    /**
     * Sistem mencegah duplikasi NIK penerima bansos dalam organisasi yang sama (422).
     */
    public function test_cannot_register_duplicate_nik_in_same_organization(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'nik' => '3276019999990001',
        ]);

        $payload = [
            'nik' => '3276019999990001',
            'full_name' => 'Nama Duplikat',
            'gender' => 'male',
            'birth_date' => '1985-01-01',
            'address' => 'Alamat Uji',
            'city' => 'Depok',
            'province' => 'Jawa Barat',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/beneficiaries', $payload);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Admin Organisasi hanya melihat daftar penerima bantuan organisasinya.
     */
    public function test_admin_organisasi_can_list_beneficiaries_scoped_to_organization(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenAdminA] = $this->createAdminOrg($orgA);

        $b1 = Beneficiary::factory()->create([
            'organization_id' => $orgA->id,
            'full_name' => 'Penerima Yayasan A',
        ]);

        $b2 = Beneficiary::factory()->create([
            'organization_id' => $orgB->id,
            'full_name' => 'Penerima Yayasan B',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdminA}")
            ->getJson('/api/v1/admin/beneficiaries');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $names = collect($response->json('data'))->pluck('full_name')->all();
        $this->assertContains('Penerima Yayasan A', $names);
        $this->assertNotContains('Penerima Yayasan B', $names);
    }

    /**
     * Admin Organisasi dapat melihat detail lengkap penerima bantuan.
     */
    public function test_admin_organisasi_can_view_beneficiary_detail(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Kakek Sukirman',
        ]);

        BeneficiaryFamily::factory()->create([
            'beneficiary_id' => $beneficiary->id,
            'full_name' => 'Nenek Warsih',
            'relationship' => 'Istri',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/admin/beneficiaries/{$beneficiary->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $beneficiary->id,
                    'full_name' => 'Kakek Sukirman',
                    'families' => [
                        [
                            'full_name' => 'Nenek Warsih',
                            'relationship' => 'Istri',
                        ],
                    ],
                ],
            ]);
    }

    /**
     * Admin Organisasi dapat memperbarui data penerima bantuan.
     */
    public function test_admin_organisasi_can_update_beneficiary_data(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Ahmad Subari',
            'monthly_income' => 1000000,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/admin/beneficiaries/{$beneficiary->id}", [
                'full_name' => 'Ahmad Subari Updated',
                'monthly_income' => 1500000,
                'dependents_count' => 4,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'full_name' => 'Ahmad Subari Updated',
                    'monthly_income' => 1500000.00,
                    'dependents_count' => 4,
                ],
            ]);

        $this->assertDatabaseHas('beneficiaries', [
            'id' => $beneficiary->id,
            'full_name' => 'Ahmad Subari Updated',
        ]);
    }

    /**
     * Admin Organisasi dapat menugaskan Petugas Sosial lapangan untuk penerima bantuan.
     */
    public function test_admin_organisasi_can_assign_field_worker(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);
        [$petugas, $tokenPetugas] = $this->createPetugasSosial($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'assigned_to' => null,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/beneficiaries/{$beneficiary->id}/assign", [
                'worker_id' => $petugas->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'assigned_worker' => [
                        'id' => $petugas->id,
                        'name' => $petugas->name,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('beneficiaries', [
            'id' => $beneficiary->id,
            'assigned_to' => $petugas->id,
        ]);
    }

    /**
     * Dilarang menugaskan Petugas Sosial yang berasal dari yayasan lain (422).
     */
    public function test_cannot_assign_worker_from_different_organization(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenA] = $this->createAdminOrg($orgA);
        [$petugasB, $tokenPetugasB] = $this->createPetugasSosial($orgB);

        $beneficiaryA = Beneficiary::factory()->create([
            'organization_id' => $orgA->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson("/api/v1/admin/beneficiaries/{$beneficiaryA->id}/assign", [
                'worker_id' => $petugasB->id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Admin Organisasi atau Petugas Sosial dapat mengunggah berkas dokumen pendukung.
     */
    public function test_admin_or_petugas_can_upload_beneficiary_document(): void
    {
        Storage::fake('public');
        $org = Organization::factory()->create();
        [$petugas, $token] = $this->createPetugasSosial($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
        ]);

        $file = UploadedFile::fake()->image('ktp_asli.jpg', 600, 400);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/beneficiaries/{$beneficiary->id}/documents", [
                'document_type' => 'ktp',
                'document_number' => '3276011234560001',
                'file' => $file,
                'notes' => 'Foto e-KTP jelas dan terbaca.',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'document_type' => 'ktp',
                    'document_number' => '3276011234560001',
                    'verification_status' => 'pending',
                ],
            ]);

        $doc = BeneficiaryDocument::where('beneficiary_id', $beneficiary->id)->first();
        $this->assertNotNull($doc);
        Storage::disk('public')->assertExists($doc->file_path);
    }

    /**
     * Petugas Sosial atau Admin dapat memverifikasi dokumen pendukung.
     */
    public function test_admin_or_petugas_can_verify_beneficiary_document(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
        ]);

        $doc = BeneficiaryDocument::factory()->create([
            'beneficiary_id' => $beneficiary->id,
            'verification_status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/beneficiaries/documents/{$doc->id}/verify", [
                'status' => 'verified',
                'notes' => 'Dokumen asli terverifikasi cocok dengan data Disdukcapil.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'verification_status' => 'verified',
                    'notes' => 'Dokumen asli terverifikasi cocok dengan data Disdukcapil.',
                ],
            ]);

        $this->assertDatabaseHas('beneficiary_documents', [
            'id' => $doc->id,
            'verification_status' => 'verified',
            'verified_by' => $admin->id,
        ]);
    }

    /**
     * Admin Organisasi dapat memperbarui status verifikasi penerima bantuan.
     */
    public function test_admin_organisasi_can_update_beneficiary_status(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/admin/beneficiaries/{$beneficiary->id}/status", [
                'status' => 'verified',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'verified',
                ],
            ]);

        $this->assertDatabaseHas('beneficiaries', [
            'id' => $beneficiary->id,
            'status' => 'verified',
        ]);
    }

    /**
     * Admin Organisasi ditolak (404 anti-IDOR) saat mencoba mengakses penerima bantuan yayasan lain.
     */
    public function test_admin_organisasi_cannot_access_other_organization_beneficiary(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenA] = $this->createAdminOrg($orgA);

        $beneficiaryB = Beneficiary::factory()->create([
            'organization_id' => $orgB->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/admin/beneficiaries/{$beneficiaryB->id}");

        $response->assertStatus(404);
    }

    /**
     * Admin Organisasi dapat melakukan soft delete data penerima bantuan.
     */
    public function test_admin_organisasi_can_soft_delete_beneficiary(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/beneficiaries/{$beneficiary->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('beneficiaries', ['id' => $beneficiary->id]);
    }
}

