<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test role Donatur hanya melihat menu publik/donatur dan tidak melihat menu staf/admin.
     */
    public function test_donatur_navigation_visibility(): void
    {
        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donor, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Layanan Donatur');
        $response->assertSeeText('Riwayat Donasi');
        $response->assertSeeText('Jelajahi Program');

        // Tidak boleh melihat menu staf internal / admin
        $response->assertDontSee('/admin/finances');
        $response->assertDontSee('/admin/audit-logs');
        $response->assertDontSee('/admin/beneficiaries');
        $response->assertDontSee('/admin/users');
        $response->assertDontSee('/admin/roles');
    }

    /**
     * Test role Penerima Bantuan hanya melihat menu pemohon bansos.
     */
    public function test_beneficiary_navigation_visibility(): void
    {
        $mustahik = User::factory()->create();
        $mustahik->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $response = $this->actingAs($mustahik, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Portal Penerima');
        $response->assertSeeText('Pengajuan & Pelacakan');
        $response->assertSeeText('Ajukan Bantuan');

        // Tidak boleh melihat menu staf internal / keuangan
        $response->assertDontSee('/admin/finances');
        $response->assertDontSee('/admin/audit-logs');
        $response->assertDontSee('/admin/users');
        $response->assertDontSeeText('Layanan Donatur');
    }

    /**
     * Test role Petugas Sosial melihat menu lapangan dan tidak melihat menu keuangan/audit.
     */
    public function test_field_worker_navigation_visibility(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Peduli Sosial',
            'slug' => 'yayasan-peduli-sosial',
            'email' => 'sosial@socialcare.org',
            'status' => 'verified',
        ]);

        $worker = User::factory()->create(['organization_id' => $org->id]);
        $worker->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $response = $this->actingAs($worker, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Penerima Bantuan');
        $response->assertSeeText('Pengajuan Bantuan');
        $response->assertSeeText('Penyaluran Bantuan');
        $response->assertSeeText('Program Donasi');

        // Pemisahan tugas (Separation of Duties): Petugas sosial dilarang akses keuangan & audit
        $response->assertDontSee('/admin/finances');
        $response->assertDontSee('/admin/audit-logs');
        $response->assertDontSee('/admin/users');
    }

    /**
     * Test role Finance / Bendahara melihat donasi dan keuangan namun dilarang audit log / penerima bantuan.
     */
    public function test_finance_navigation_visibility(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Berkah Kasih',
            'slug' => 'yayasan-berkah-kasih',
            'email' => 'berkah@socialcare.org',
            'status' => 'verified',
        ]);

        $finance = User::factory()->create(['organization_id' => $org->id]);
        $finance->assignRole(RoleEnum::FINANCE->value);

        $response = $this->actingAs($finance, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Donasi Uang');
        $response->assertSeeText('Keuangan & Kas');
        $response->assertSeeText('Laporan Akuntabilitas');

        // SoD: Finance tidak mengelola mustahik penerima atau audit trail
        $response->assertDontSee('/admin/beneficiaries');
        $response->assertDontSee('/admin/audit-logs');
        $response->assertDontSee('/admin/users');
    }

    /**
     * Test role Super Admin Platform melihat seluruh modul dan administrasi sistem.
     */
    public function test_super_admin_navigation_visibility(): void
    {
        $superAdmin = User::factory()->create(['organization_id' => null]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $response = $this->actingAs($superAdmin, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Administrasi');
        $response->assertSeeText('Organisasi');
        $response->assertSeeText('Pengguna & Staf');
        $response->assertSeeText('Role & Permissions');
        $response->assertSee('/admin/audit-logs');
        $response->assertSee('/admin/programs');
        $response->assertSee('/admin/finances');
        $response->assertSee('/admin/reports');
    }

    /**
     * Test badge tugas tertunda (pending count) muncul sesuai data riil MySQL dan terisolasi tenant.
     */
    public function test_navigation_pending_task_badges_with_tenant_isolation(): void
    {
        $orgA = Organization::create([
            'name' => 'Org Alpha',
            'slug' => 'org-alpha',
            'email' => 'alpha@socialcare.org',
            'status' => 'verified',
        ]);

        $orgB = Organization::create([
            'name' => 'Org Beta',
            'slug' => 'org-beta',
            'email' => 'beta@socialcare.org',
            'status' => 'verified',
        ]);

        $userAdminA = User::factory()->create(['organization_id' => $orgA->id]);
        $userAdminA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $categoryA = DonationCategory::create([
            'organization_id' => $orgA->id,
            'name' => 'Kategori Pangan A',
            'slug' => 'kategori-pangan-a',
        ]);

        $programA = DonationProgram::create([
            'organization_id' => $orgA->id,
            'donation_category_id' => $categoryA->id,
            'created_by' => $userAdminA->id,
            'title' => 'Program Alpha Peduli',
            'slug' => 'program-alpha-peduli',
            'target_amount' => 10000000,
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'description' => 'Program bantuan pangan',
        ]);

        // Buat 3 donasi pending di Org A
        for ($i = 1; $i <= 3; $i++) {
            Donation::create([
                'organization_id' => $orgA->id,
                'donation_program_id' => $programA->id,
                'donation_code' => "DON-A-$i",
                'type' => 'money',
                'status' => 'pending',
                'donor_name' => "Donatur Alpha $i",
                'donor_email' => "donorA$i@test.com",
            ]);
        }

        // Buat 5 donasi pending di Org B
        for ($j = 1; $j <= 5; $j++) {
            Donation::create([
                'organization_id' => $orgB->id,
                'donation_program_id' => $programA->id,
                'donation_code' => "DON-B-$j",
                'type' => 'money',
                'status' => 'pending',
                'donor_name' => "Donatur Beta $j",
                'donor_email' => "donorB$j@test.com",
            ]);
        }

        // Buat 2 pengajuan bantuan pending di Org A
        $beneficiaryA = Beneficiary::create([
            'organization_id' => $orgA->id,
            'nik' => '3201112233445501',
            'full_name' => 'Penerima A',
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'phone_number' => '081234567890',
            'address' => 'Jl. Mawar No. 1',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'status' => 'verified',
        ]);

        $asstTypeA = AssistanceType::create([
            'organization_id' => $orgA->id,
            'name' => 'Bantuan Sembako',
            'slug' => 'bantuan-sembako',
            'category' => 'goods',
        ]);

        for ($k = 1; $k <= 2; $k++) {
            AssistanceApplication::create([
                'organization_id' => $orgA->id,
                'beneficiary_id' => $beneficiaryA->id,
                'assistance_type_id' => $asstTypeA->id,
                'application_code' => "APP-A-$k",
                'submission_date' => now()->toDateString(),
                'status' => 'submitted',
                'reason_of_need' => 'Memerlukan sembako untuk kebutuhan keluarga',
            ]);
        }

        // Login sebagai Admin Org A
        $responseA = $this->actingAs($userAdminA, 'web')->get('/dashboard');
        $responseA->assertStatus(200);

        // Verifikasi View Composer mengoper badges terisolasi ke view:
        // pending_donations = 3 (bukan 3 + 5 = 8)
        // pending_applications = 2
        $responseA->assertViewHas('navBadges', function ($badges) {
            return $badges !== null && $badges['pending_donations'] === 3 && $badges['pending_applications'] === 2;
        });

        // Verifikasi badge angka 3 dan 2 dirender pada HTML sidebar
        $responseA->assertSeeText('3');
        $responseA->assertSeeText('2');
    }

    /**
     * Test active state highlighting pada rute saat ini.
     */
    public function test_navigation_active_route_highlight(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($user, 'web')->get('/dashboard');

        $response->assertStatus(200);
        // Menu dashboard aktif memiliki border aksen brand dan background warna brand
        $response->assertSee('border-brand-300');
        $response->assertSee('bg-brand-600');
    }
}
