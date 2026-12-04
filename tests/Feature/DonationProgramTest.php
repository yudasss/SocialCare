<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonationProgramTest extends TestCase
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
     * Memverifikasi publik dapat melihat daftar program donasi aktif & terpublikasi.
     */
    public function test_public_user_can_view_published_donation_programs(): void
    {
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        // 1 Program aktif & terpublikasi
        DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Program Bantuan Sembako Ramadhan',
            'is_published' => true,
            'status' => 'active',
        ]);

        // 1 Program draft (tidak boleh muncul di publik)
        DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Program Draft Rahasia',
            'is_published' => false,
            'status' => 'draft',
        ]);

        $response = $this->getJson('/api/v1/programs');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $items = $response->json('data.items');
        $this->assertCount(1, $items);
        $this->assertEquals('Program Bantuan Sembako Ramadhan', $items[0]['title']);
    }

    /**
     * Memverifikasi publik dapat melihat detail program berdasarkan slug.
     */
    public function test_public_user_can_view_program_detail_by_slug(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Nurul Falah']);
        $category = DonationCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Pendidikan']);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Beasiswa Yatim Piatu',
            'slug' => 'beasiswa-yatim-piatu',
            'target_amount' => 50000000.00,
            'collected_amount' => 12500000.00,
            'is_published' => true,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/programs/beasiswa-yatim-piatu');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => 'beasiswa-yatim-piatu',
                    'title' => 'Beasiswa Yatim Piatu',
                    'target_amount' => 50000000.00,
                    'collected_amount' => 12500000.00,
                    'progress_percentage' => 25.0,
                ],
            ]);
    }

    /**
     * Memverifikasi Admin Organisasi dapat membuat program donasi baru beserta gambar unggulan.
     */
    public function test_admin_organisasi_can_create_donation_program_with_image(): void
    {
        Storage::fake('public');
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        [, $token] = $this->createAdminOrg($org);

        $image = UploadedFile::fake()->image('hero_banner.jpg', 800, 600);

        $payload = [
            'donation_category_id' => $category->id,
            'title' => 'Renovasi Panti Asuhan Berkah',
            'summary' => 'Bantuan perbaikan asrama anak panti.',
            'description' => 'Asrama panti membutuhkan renovasi atap dan lantai yang rusak.',
            'target_amount' => 75000000,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(60)->format('Y-m-d'),
            'status' => 'active',
            'is_published' => true,
            'is_urgent' => true,
            'featured_image' => $image,
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/programs', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Renovasi Panti Asuhan Berkah',
                    'slug' => 'renovasi-panti-asuhan-berkah',
                    'target_amount' => 75000000.00,
                    'collected_amount' => 0.00,
                    'progress_percentage' => 0.0,
                    'is_urgent' => true,
                ],
            ]);

        $this->assertDatabaseHas('donation_programs', [
            'organization_id' => $org->id,
            'title' => 'Renovasi Panti Asuhan Berkah',
        ]);
    }

    /**
     * Memverifikasi Admin Organisasi dapat memperbarui program donasi.
     */
    public function test_admin_organisasi_can_update_donation_program(): void
    {
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        [, $token] = $this->createAdminOrg($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Judul Lama',
            'target_amount' => 10000000,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/admin/programs/{$program->id}", [
                'title' => 'Judul Baru Diperbarui',
                'target_amount' => 20000000,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Judul Baru Diperbarui',
                    'target_amount' => 20000000.00,
                ],
            ]);

        $this->assertDatabaseHas('donation_programs', [
            'id' => $program->id,
            'title' => 'Judul Baru Diperbarui',
        ]);
    }

    /**
     * Memverifikasi Admin Organisasi dapat toggle status publikasi program.
     */
    public function test_admin_organisasi_can_toggle_publish_status(): void
    {
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        [, $token] = $this->createAdminOrg($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'is_published' => true,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson("/api/v1/admin/programs/{$program->id}/publish");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_published' => false,
                ],
            ]);

        $this->assertFalse($program->fresh()->is_published);
    }

    /**
     * Memverifikasi Admin Organisasi dapat mengubah status operasional program (misal: completed).
     */
    public function test_admin_organisasi_can_update_program_status(): void
    {
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        [, $token] = $this->createAdminOrg($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'status' => 'active',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson("/api/v1/admin/programs/{$program->id}/status", [
                'status' => 'completed',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'completed',
                ],
            ]);

        $this->assertEquals('completed', $program->fresh()->status);
    }

    /**
     * Memverifikasi akurasi perhitungan progress persentase dan sisa hari.
     */
    public function test_program_progress_percentage_and_days_remaining_calculations(): void
    {
        $program = new DonationProgram([
            'target_amount' => 10000000.00,
            'collected_amount' => 7500000.00,
            'end_date' => now()->addDays(15)->format('Y-m-d'),
        ]);

        $this->assertEquals(75.0, $program->progress_percentage);
        $this->assertEquals(15, $program->days_remaining);
        $this->assertFalse($program->is_expired);
    }

    /**
     * Memverifikasi Tenant Isolation: Admin Org A tidak dapat mengakses program Org B.
     */
    public function test_admin_organisasi_cannot_access_other_organization_program(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $categoryB = DonationCategory::factory()->create(['organization_id' => $orgB->id]);
        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'donation_category_id' => $categoryB->id,
            'title' => 'Program Milik Org B',
        ]);

        [, $tokenOrgA] = $this->createAdminOrg($orgA);

        $response = $this->withHeader('Authorization', 'Bearer '.$tokenOrgA)
            ->getJson("/api/v1/admin/programs/{$programB->id}");

        // Global scope menyembunyikan program Org B dari user Org A -> 404
        $response->assertStatus(404);
    }

    /**
     * Memverifikasi CRUD Kategori Donasi oleh Admin Organisasi.
     */
    public function test_admin_organisasi_can_crud_donation_categories(): void
    {
        $org = Organization::factory()->create();
        [, $token] = $this->createAdminOrg($org);

        // 1. Create Category
        $createResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/donation-categories', [
                'name' => 'Bencana Alam',
                'description' => 'Donasi untuk korban bencana alam di seluruh Indonesia',
                'icon' => 'alert-circle',
            ]);

        $createResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Bencana Alam',
                    'slug' => 'bencana-alam',
                ],
            ]);

        $categoryId = $createResponse->json('data.id');

        // 2. Update Category
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/admin/donation-categories/{$categoryId}", [
                'name' => 'Bencana Alam & Tanggap Darurat',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Bencana Alam & Tanggap Darurat',
                ],
            ]);

        // 3. Delete Category
        $deleteResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/admin/donation-categories/{$categoryId}");

        $deleteResponse->assertStatus(200);
        $this->assertSoftDeleted('donation_categories', ['id' => $categoryId]);
    }
}

