<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationDetailFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test tamu yang belum login dialihkan ke halaman login.
     */
    public function test_guest_is_redirected_to_login_when_viewing_detail(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Umat Bersatu',
            'slug' => 'yayasan-umat-bersatu',
            'email' => 'bersatu@socialcare.org',
            'status' => 'active',
        ]);

        $response = $this->get("/admin/organizations/{$org->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Test pengguna tanpa izin organizations.view dilarang mengakses profil organisasi (403 Forbidden).
     */
    public function test_user_without_permission_cannot_view_organization_detail(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Umat Mandiri',
            'slug' => 'yayasan-umat-mandiri',
            'email' => 'mandiri@socialcare.org',
            'status' => 'active',
        ]);

        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donor, 'web')->get("/admin/organizations/{$org->id}");

        $response->assertStatus(403);
    }

    /**
     * Test isolasi tenant (Anti-IDOR): Admin Org A tidak dapat melihat detail profil Org B.
     */
    public function test_tenant_isolation_prevents_admin_from_viewing_other_organization_detail(): void
    {
        $orgA = Organization::create([
            'name' => 'Yayasan Alpha Bersama',
            'slug' => 'yayasan-alpha-bersama',
            'email' => 'alpha@socialcare.org',
            'status' => 'active',
        ]);

        $orgB = Organization::create([
            'name' => 'Yayasan Beta Peduli',
            'slug' => 'yayasan-beta-peduli',
            'email' => 'beta@socialcare.org',
            'status' => 'active',
        ]);

        $adminA = User::factory()->create(['organization_id' => $orgA->id]);
        $adminA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        // 1. Admin Org A dapat melihat profil organisasinya sendiri
        $responseOwn = $this->actingAs($adminA, 'web')->get("/admin/organizations/{$orgA->id}");
        $responseOwn->assertStatus(200);
        $responseOwn->assertSeeText('Yayasan Alpha Bersama');

        // 2. Anti-IDOR: Admin Org A dilarang mengakses profil Org B (403 Forbidden)
        $responseOther = $this->actingAs($adminA, 'web')->get("/admin/organizations/{$orgB->id}");
        $responseOther->assertStatus(403);
    }

    /**
     * Test Super Admin Platform dapat melihat detail organisasi manapun.
     */
    public function test_super_admin_can_view_any_organization_detail(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Nusantara Berkah',
            'slug' => 'yayasan-nusantara-berkah',
            'email' => 'nusantara@socialcare.org',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'legal_number' => 'AHU-00123.AH.01.04.TAHUN.2024',
            'status' => 'verified',
        ]);

        $superAdmin = User::factory()->create(['organization_id' => null]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $response = $this->actingAs($superAdmin, 'web')->get("/admin/organizations/{$org->id}");

        $response->assertStatus(200);
        $response->assertSeeText('Yayasan Nusantara Berkah');
        $response->assertSeeText('AHU-00123.AH.01.04.TAHUN.2024');
        $response->assertSeeText('Bandung');
        $response->assertSeeText('Jawa Barat');
    }

    /**
     * Test data relasi operasional (program donasi, staf, aktivitas audit trail) tampil akurat dari database.
     */
    public function test_organization_detail_renders_programs_staff_and_audit_history(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Cahaya Insani',
            'slug' => 'yayasan-cahaya-insani',
            'email' => 'insani@socialcare.org',
            'status' => 'verified',
        ]);

        $admin = User::factory()->create([
            'name' => 'H. Muhammad Ridwan',
            'email' => 'ridwan@socialcare.org',
            'organization_id' => $org->id,
        ]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $staffSocial = User::factory()->create([
            'name' => 'Fulanah Sosial',
            'email' => 'fulanah@socialcare.org',
            'organization_id' => $org->id,
        ]);
        $staffSocial->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $category = DonationCategory::create([
            'organization_id' => $org->id,
            'name' => 'Kemanusiaan',
            'slug' => 'kemanusiaan',
        ]);

        $program = DonationProgram::create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'created_by' => $admin->id,
            'title' => 'Bantuan Korban Bencana Insani',
            'slug' => 'bantuan-korban-bencana-insani',
            'target_amount' => 75000000,
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'description' => 'Program bantuan logistik kemanusiaan',
        ]);

        $donation = Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-INSANI-01',
            'type' => 'money',
            'status' => 'verified',
            'donor_name' => 'Donatur Sahabat Insan',
        ]);

        DonationPayment::create([
            'donation_id' => $donation->id,
            'payment_method' => 'manual_bank_transfer',
            'nominal_amount' => 12500000,
            'total_amount' => 12500000,
            'payment_status' => 'paid',
        ]);

        ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'verified_donation',
            'description' => 'Verifikasi bukti pembayaran DON-INSANI-01 sebesar Rp 12.500.000',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'web')->get("/admin/organizations/{$org->id}");

        $response->assertStatus(200);

        // Verifikasi Program Donasi Muncul
        $response->assertSeeText('Bantuan Korban Bencana Insani');
        $response->assertSeeText('Kemanusiaan');
        $response->assertSeeText('Rp 75.000.000');

        // Verifikasi Staf Muncul
        $response->assertSeeText('H. Muhammad Ridwan');
        $response->assertSeeText('Fulanah Sosial');
        $response->assertSeeText(RoleEnum::PETUGAS_SOSIAL->value);

        // Verifikasi Riwayat Aktivitas Audit Trail Muncul
        $response->assertSeeText('Verifikasi bukti pembayaran DON-INSANI-01 sebesar Rp 12.500.000');

        // Verifikasi Navigasi Tab Alpine.js Ada
        $response->assertSee('activeTab', false);
        $response->assertSeeText('Ringkasan & Legalitas');
        $response->assertSeeText('Program Donasi');
        $response->assertSeeText('Staf & Pengelola');
        $response->assertSeeText('Riwayat Audit Trail');
    }
}
