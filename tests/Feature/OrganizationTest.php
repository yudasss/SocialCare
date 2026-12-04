<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk membuat Super Admin dengan token.
     */
    protected function createSuperAdmin(): array
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $user->createToken('superadmin_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper untuk membuat Admin Organisasi pada yayasan tertentu.
     */
    protected function createOrganizationAdmin(Organization $organization): array
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Memverifikasi Super Admin dapat mendaftarkan organisasi baru.
     */
    public function test_super_admin_can_create_organization(): void
    {
        [, $token] = $this->createSuperAdmin();

        $payload = [
            'name' => 'Yayasan Peduli Sesama',
            'email' => 'kontak@pedulisesama.org',
            'phone' => '081234567890',
            'address' => 'Jl. Kemanusiaan No. 10',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'postal_code' => '12340',
            'legal_number' => 'AHU-0012345.AH.01.04.2024',
            'status' => 'active',
            'settings' => [
                'receipt_prefix' => 'YPS',
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/organizations', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'slug',
                    'email',
                    'legal_number',
                    'status',
                    'settings',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Yayasan Peduli Sesama',
                    'slug' => 'yayasan-peduli-sesama',
                    'email' => 'kontak@pedulisesama.org',
                ],
            ]);

        $this->assertDatabaseHas('organizations', [
            'email' => 'kontak@pedulisesama.org',
            'name' => 'Yayasan Peduli Sesama',
        ]);
    }

    /**
     * Memverifikasi Admin Organisasi dilarang membuat organisasi baru (Hak khusus Super Admin).
     */
    public function test_admin_organisasi_cannot_create_organization(): void
    {
        $org = Organization::factory()->create();
        [, $token] = $this->createOrganizationAdmin($org);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/organizations', [
                'name' => 'Yayasan Ilegal',
                'email' => 'ilegal@example.com',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Memverifikasi Super Admin dapat melihat seluruh daftar organisasi.
     */
    public function test_super_admin_can_list_all_organizations(): void
    {
        [, $token] = $this->createSuperAdmin();
        Organization::factory()->count(3)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/organizations');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $data = $response->json('data.items');
        $this->assertCount(3, $data);
    }

    /**
     * Memverifikasi Admin Organisasi hanya melihat organisasinya sendiri dalam daftar.
     */
    public function test_admin_organisasi_can_only_see_their_own_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        Organization::factory()->create(['name' => 'Yayasan B']);

        [, $token] = $this->createOrganizationAdmin($orgA);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/organizations');

        $response->assertStatus(200);
        $data = $response->json('data.items');

        $this->assertCount(1, $data);
        $this->assertEquals($orgA->id, $data[0]['id']);
        $this->assertEquals('Yayasan A', $data[0]['name']);
    }

    /**
     * Memverifikasi Tenant Isolation: Admin Org A DITOLAK saat mencoba mengakses Org B (Proteksi IDOR).
     */
    public function test_admin_organisasi_cannot_access_other_organization_detail(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        [, $tokenOrgA] = $this->createOrganizationAdmin($orgA);

        $response = $this->withHeader('Authorization', 'Bearer '.$tokenOrgA)
            ->getJson("/api/v1/organizations/{$orgB->id}");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('Tenant Isolation Violation', $response->json('message'));
    }

    /**
     * Memverifikasi Tenant Isolation: Admin Org A DITOLAK saat mencoba mengedit Org B.
     */
    public function test_admin_organisasi_cannot_update_other_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        [, $tokenOrgA] = $this->createOrganizationAdmin($orgA);

        $response = $this->withHeader('Authorization', 'Bearer '.$tokenOrgA)
            ->putJson("/api/v1/organizations/{$orgB->id}", [
                'name' => 'Hacked Name',
            ]);

        $response->assertStatus(403);
        $this->assertEquals('Yayasan B', $orgB->fresh()->name);
    }

    /**
     * Memverifikasi Admin Organisasi dapat memperbarui profil organisasinya sendiri.
     */
    public function test_admin_organisasi_can_update_their_own_organization(): void
    {
        $org = Organization::factory()->create([
            'name' => 'Nama Yayasan Lama',
            'phone' => '0811111111',
        ]);

        [, $token] = $this->createOrganizationAdmin($org);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/organizations/{$org->id}", [
                'name' => 'Nama Yayasan Baru',
                'phone' => '0822222222',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Nama Yayasan Baru',
                    'phone' => '0822222222',
                ],
            ]);

        $this->assertDatabaseHas('organizations', [
            'id' => $org->id,
            'name' => 'Nama Yayasan Baru',
            'phone' => '0822222222',
        ]);
    }

    /**
     * Memverifikasi Admin Organisasi dapat memperbarui konfigurasi settings yayasan.
     */
    public function test_admin_organisasi_can_update_settings(): void
    {
        $org = Organization::factory()->create();
        [, $token] = $this->createOrganizationAdmin($org);

        $newSettings = [
            'receipt_header' => 'Resmi Terdaftar',
            'notify_email' => true,
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/organizations/{$org->id}/settings", [
                'settings' => $newSettings,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals('Resmi Terdaftar', $org->fresh()->getSetting('receipt_header'));
    }

    /**
     * Memverifikasi upload logo organisasi.
     */
    public function test_admin_organisasi_can_upload_logo(): void
    {
        Storage::fake('public');

        $org = Organization::factory()->create();
        [, $token] = $this->createOrganizationAdmin($org);

        $file = UploadedFile::fake()->image('logo_yayasan.png', 200, 200);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/organizations/{$org->id}/logo", [
                'logo' => $file,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertNotNull($org->fresh()->logo_path);
        Storage::disk('public')->assertExists($org->fresh()->logo_path);
    }

    /**
     * Memverifikasi Super Admin dapat menghapus organisasi (soft delete).
     */
    public function test_super_admin_can_soft_delete_organization(): void
    {
        [, $token] = $this->createSuperAdmin();
        $org = Organization::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/organizations/{$org->id}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('organizations', [
            'id' => $org->id,
        ]);
    }
}

