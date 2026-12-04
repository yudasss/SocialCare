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

class ProgramFormFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk membuat Super Admin Platform.
     */
    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        return $user;
    }

    /**
     * Helper untuk membuat Admin Organisasi pada yayasan tertentu.
     */
    protected function createOrganizationAdmin(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        return $user;
    }

    /**
     * Memverifikasi tamu (guest) dialihkan ke login saat mengakses formulir pembuatan program.
     */
    public function test_guest_cannot_access_create_program_screen(): void
    {
        $response = $this->get(route('admin.programs.create'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Memverifikasi pengguna tanpa izin programs.create ditolak (403).
     */
    public function test_user_without_permission_cannot_access_create_program_screen(): void
    {
        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donor)->get(route('admin.programs.create'));

        $response->assertStatus(403);
    }

    /**
     * Memverifikasi Admin Organisasi dapat membuka layar formulir pendaftaran program.
     */
    public function test_admin_organisasi_can_view_create_program_screen(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $category = DonationCategory::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Kemanusiaan Darurat',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.programs.create'));

        $response->assertStatus(200);
        $response->assertSeeText('Buat Program Donasi Baru');
        $response->assertSeeText('Kemanusiaan Darurat');
        $response->assertSeeText('Simpan & Terbitkan Program');
    }

    /**
     * Memverifikasi Admin Organisasi dapat membuat program donasi baru dengan data valid.
     */
    public function test_admin_organisasi_can_create_program_with_valid_data(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Insan Mulia']);
        $admin = $this->createOrganizationAdmin($org);

        $category = DonationCategory::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Kesehatan',
        ]);

        $payload = [
            'donation_category_id' => $category->id,
            'title' => 'Bantuan Operasi Bibir Sumbing 2026',
            'summary' => 'Operasi gratis untuk 50 balita prasejahtera.',
            'description' => 'Deskripsi lengkap kampanye medis dan penanganan pasca operasi.',
            'target_amount' => 75000000,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'active',
            'is_published' => '1',
            'is_urgent' => '1',
        ];

        $response = $this->actingAs($admin)->post(route('admin.programs.store'), $payload);

        $program = DonationProgram::where('title', 'Bantuan Operasi Bibir Sumbing 2026')->first();

        $this->assertNotNull($program);
        $response->assertRedirect(route('admin.programs.show', $program));
        $response->assertSessionHas('success');

        $this->assertEquals($org->id, $program->organization_id);
        $this->assertEquals('Kesehatan', $program->category->name);
        $this->assertEquals(75000000, $program->target_amount);
        $this->assertTrue($program->is_published);
        $this->assertTrue($program->is_urgent);

        // Verifikasi audit log terekam
        $this->assertDatabaseHas('activity_logs', [
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'program_created',
        ]);
    }

    /**
     * Memverifikasi pembuatan program donasi dengan upload berkas gambar unggulan.
     */
    public function test_admin_organisasi_can_create_program_with_image_upload(): void
    {
        Storage::fake('public');

        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        $poster = UploadedFile::fake()->image('poster-kampanye.jpg', 600, 400);

        $payload = [
            'donation_category_id' => $category->id,
            'title' => 'Program Bantuan Air Bersih Desa',
            'description' => 'Pembangunan sumur bor dan pipanisasi air minum.',
            'target_amount' => 25000000,
            'start_date' => date('Y-m-d'),
            'featured_image' => $poster,
        ];

        $response = $this->actingAs($admin)->post(route('admin.programs.store'), $payload);

        $program = DonationProgram::where('title', 'Program Bantuan Air Bersih Desa')->first();
        $this->assertNotNull($program);
        $this->assertNotNull($program->featured_image);

        Storage::disk('public')->assertExists($program->featured_image);
    }

    /**
     * Memverifikasi validasi formulir menolak bila isian wajib tidak diisi.
     */
    public function test_form_validation_rejects_missing_required_fields(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->post(route('admin.programs.store'), []);

        $response->assertSessionHasErrors([
            'title',
            'donation_category_id',
            'description',
            'target_amount',
            'start_date',
        ]);
    }

    /**
     * Memverifikasi Anti-IDOR: Admin Org A ditolak (403/404) saat mengakses form edit program Org B.
     */
    public function test_anti_idor_admin_organisasi_cannot_edit_other_organization_program(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'title' => 'Program Milik Org B',
        ]);

        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)->get(route('admin.programs.edit', $programB));

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    /**
     * Memverifikasi Admin Organisasi dapat membuka layar edit dan memperbarui data programnya.
     */
    public function test_admin_organisasi_can_view_edit_screen_and_update_program(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Judul Program Lama',
            'target_amount' => 10000000,
            'status' => 'active',
        ]);

        // 1. Buka layar edit
        $editScreenResponse = $this->actingAs($admin)->get(route('admin.programs.edit', $program));
        $editScreenResponse->assertStatus(200);
        $editScreenResponse->assertSee('Judul Program Lama');

        // 2. Kirim pembaruan (PUT)
        $updatePayload = [
            'donation_category_id' => $category->id,
            'title' => 'Judul Program Telah Diperbarui',
            'description' => 'Deskripsi kampanye telah disempurnakan lebih mendalam.',
            'target_amount' => 20000000,
            'start_date' => $program->start_date->format('Y-m-d'),
            'status' => 'completed',
            'is_published' => '1',
            'is_urgent' => '0',
        ];

        $updateResponse = $this->actingAs($admin)
            ->put(route('admin.programs.update', $program), $updatePayload);

        $updateResponse->assertRedirect(route('admin.programs.show', $program));
        $updateResponse->assertSessionHas('success');

        $program->refresh();

        $this->assertEquals('Judul Program Telah Diperbarui', $program->title);
        $this->assertEquals(20000000, $program->target_amount);
        $this->assertEquals('completed', $program->status);

        $this->assertDatabaseHas('activity_logs', [
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'program_updated',
        ]);
    }

    /**
     * Memverifikasi Super Admin Platform dapat mendaftarkan program untuk organisasi manapun.
     */
    public function test_super_admin_can_create_program_for_any_organization(): void
    {
        $targetOrg = Organization::factory()->create(['name' => 'Yayasan Mitra Kebaikan']);
        $category = DonationCategory::factory()->create(['organization_id' => $targetOrg->id]);

        $superAdmin = $this->createSuperAdmin();

        $payload = [
            'organization_id' => $targetOrg->id,
            'donation_category_id' => $category->id,
            'title' => 'Program Dibuat Oleh Super Admin',
            'description' => 'Program nasional binaan platform.',
            'target_amount' => 100000000,
            'start_date' => date('Y-m-d'),
        ];

        $response = $this->actingAs($superAdmin)->post(route('admin.programs.store'), $payload);

        $program = DonationProgram::where('title', 'Program Dibuat Oleh Super Admin')->first();
        $this->assertNotNull($program);
        $this->assertEquals($targetOrg->id, $program->organization_id);
    }
}

