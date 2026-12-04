<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\FundAllocation;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramDetailFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk membuat Super Admin Platform terautentikasi session web.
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
     * Memverifikasi tamu (guest) dialihkan ke login saat mengakses rute detail program.
     */
    public function test_guest_is_redirected_to_login_when_viewing_program_detail(): void
    {
        $program = DonationProgram::factory()->create();

        $response = $this->get(route('admin.programs.show', $program));

        $response->assertRedirect(route('login'));
    }

    /**
     * Memverifikasi pengguna tanpa izin programs.view ditolak dengan 403 Forbidden.
     */
    public function test_user_without_programs_view_permission_is_forbidden(): void
    {
        $program = DonationProgram::factory()->create();
        $user = User::factory()->create(); // Belum memiliki izin

        $response = $this->actingAs($user)->get(route('admin.programs.show', $program));

        $response->assertStatus(403);
    }

    /**
     * Memverifikasi Anti-IDOR: Admin Org A DITOLAK (403) saat mencoba melihat detail program Org B.
     */
    public function test_anti_idor_admin_organisasi_cannot_view_other_organization_program_detail(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Kasih A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan Kasih B']);

        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'title' => 'Program Rahasia Yayasan B',
        ]);

        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)->get(route('admin.programs.show', $programB));

        // Global scope OrganizationScope menyembunyikan data program Org B dari user Org A (404 / 403)
        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    /**
     * Memverifikasi Admin Organisasi dapat melihat detail program organisasinya sendiri.
     */
    public function test_admin_organisasi_can_view_own_organization_program_detail(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Peduli Generasi']);
        $admin = $this->createOrganizationAdmin($org);

        $category = DonationCategory::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Pendidikan Anak',
        ]);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'created_by' => $admin->id,
            'title' => 'Program Beasiswa Yatim Dhuafa',
            'summary' => 'Bantuan pendidikan untuk 500 anak yatim berprestasi.',
            'description' => 'Deskripsi lengkap kampanye penggalangan dana pendidikan.',
            'target_amount' => 100000000,
            'collected_amount' => 45000000,
            'status' => 'active',
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.programs.show', $program));

        $response->assertStatus(200);
        $response->assertSeeText('Program Beasiswa Yatim Dhuafa');
        $response->assertSeeText('Pendidikan Anak');
        $response->assertSeeText('Yayasan Peduli Generasi');
        $response->assertSeeText('Rp 100.000.000');
        $response->assertSeeText('Rp 45.000.000');
        $response->assertSeeText('Bantuan pendidikan untuk 500 anak yatim berprestasi.');
        $response->assertSeeText('Ringkasan & Cerita');
        $response->assertSeeText('Riwayat Donasi');
        $response->assertSeeText('Alokasi & Keuangan');
    }

    /**
     * Memverifikasi Super Admin Platform dapat melihat detail program milik yayasan manapun.
     */
    public function test_super_admin_can_view_any_organization_program_detail(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Daerah Terpencil']);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Program Air Bersih Pelosok',
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.programs.show', $program));

        $response->assertStatus(200);
        $response->assertSeeText('Program Air Bersih Pelosok');
        $response->assertSeeText('Yayasan Daerah Terpencil');
    }

    /**
     * Memverifikasi rendering riwayat donasi dan alokasi dana pada halaman detail program.
     */
    public function test_program_detail_renders_donations_history_and_allocations(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Bantuan Pangan Korban Banjir',
            'target_amount' => 50000000,
        ]);

        // Donasi masuk
        $donor = User::factory()->create(['name' => 'Budi Pratama']);
        $donation = Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'user_id' => $donor->id,
            'donation_code' => 'DON-BANJIR-001',
            'type' => 'money',
            'donor_name' => 'Budi Pratama',
            'donor_email' => 'budi@example.com',
            'is_anonymous' => false,
            'status' => 'verified',
        ]);

        DonationPayment::create([
            'donation_id' => $donation->id,
            'payment_method' => 'bank_transfer',
            'nominal_amount' => 2500000,
            'unique_code' => 123,
            'total_amount' => 2500123,
            'payment_status' => 'verified',
            'paid_at' => now(),
        ]);

        // Alokasi dana
        FundAllocation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'allocation_code' => 'ALC-BANJIR-01',
            'allocated_amount' => 1500000,
            'allocation_date' => now()->toDateString(),
            'purpose' => 'Pembelian sembako dan logistik darurat banjir',
            'approved_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.programs.show', $program));

        $response->assertStatus(200);
        $response->assertSeeText('DON-BANJIR-001');
        $response->assertSeeText('Budi Pratama');
        $response->assertSeeText('Rp 2.500.123');
        $response->assertSeeText('ALC-BANJIR-01');
        $response->assertSeeText('Rp 1.500.000');
        $response->assertSeeText('Pembelian sembako dan logistik darurat banjir');
    }

    /**
     * Memverifikasi donatur anonim (is_anonymous) disamarkan sebagai 'Hamba Allah (Anonim)'.
     */
    public function test_program_detail_renders_anonymous_donor_safely(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Renovasi Panti Asuhan',
        ]);

        $donation = Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-ANON-777',
            'type' => 'money',
            'donor_name' => 'Nama Asli Sang Donatur Rahasia',
            'donor_email' => 'rahasia@example.com',
            'is_anonymous' => true,
            'status' => 'verified',
        ]);

        DonationPayment::create([
            'donation_id' => $donation->id,
            'payment_method' => 'qris',
            'nominal_amount' => 500000,
            'unique_code' => 0,
            'total_amount' => 500000,
            'payment_status' => 'verified',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.programs.show', $program));

        $response->assertStatus(200);
        $response->assertSeeText('DON-ANON-777');
        $response->assertSeeText('Hamba Allah (Anonim)');
        $response->assertDontSeeText('Nama Asli Sang Donatur Rahasia');
        $response->assertDontSeeText('rahasia@example.com');
    }
}
