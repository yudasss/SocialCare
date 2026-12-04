<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test tamu yang belum login dialihkan ke halaman login saat membuka /dashboard.
     */
    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Test pengguna terautentikasi dapat melihat layout dashboard lengkap.
     */
    public function test_authenticated_user_can_view_dashboard_layout(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Peduli Umat',
            'slug' => 'yayasan-peduli-umat',
            'email' => 'peduli@socialcare.org',
            'type' => 'foundation',
            'status' => 'verified',
        ]);

        $user = User::factory()->create([
            'name' => 'Ahmad Fulan',
            'email' => 'ahmad@socialcare.org',
            'organization_id' => $org->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($user, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Ringkasan Dashboard');
        $response->assertSeeText('Ahmad Fulan');
        $response->assertSeeText('Yayasan Peduli Umat');
        $response->assertSeeText(RoleEnum::ADMIN_ORGANISASI->value);

        // Komponen Navigasi & Kontrol Layout
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Ringkasan');
        $response->assertSee('sidebarOpen');
        $response->assertSee('mobileSidebarOpen');

        // Statistik Metric Cards
        $response->assertSeeText('Donasi Terverifikasi');
        $response->assertSeeText('Program Aktif');
        $response->assertSeeText('Verifikasi Donasi');
        $response->assertSeeText('Penyaluran Selesai');

        // Footer Akuntabilitas
        $response->assertSeeText('SocialCare Platform. Terhubung ke MySQL Database.');
    }

    /**
     * Test metrik dashboard menghormati isolasi tenant (multi-tenancy).
     */
    public function test_dashboard_metrics_respect_tenant_isolation(): void
    {
        $orgA = Organization::create([
            'name' => 'Organisasi Alfa',
            'slug' => 'organisasi-alfa',
            'email' => 'alfa@socialcare.org',
            'type' => 'foundation',
            'status' => 'verified',
        ]);

        $orgB = Organization::create([
            'name' => 'Organisasi Beta',
            'slug' => 'organisasi-beta',
            'email' => 'beta@socialcare.org',
            'type' => 'foundation',
            'status' => 'verified',
        ]);

        $userA = User::factory()->create([
            'organization_id' => $orgA->id,
        ]);
        $userA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $catA = DonationCategory::create([
            'organization_id' => $orgA->id,
            'name' => 'Kategori Alfa',
            'slug' => 'kategori-alfa',
        ]);

        $catB = DonationCategory::create([
            'organization_id' => $orgB->id,
            'name' => 'Kategori Beta',
            'slug' => 'kategori-beta',
        ]);

        // Program untuk Org A
        DonationProgram::create([
            'organization_id' => $orgA->id,
            'donation_category_id' => $catA->id,
            'created_by' => $userA->id,
            'title' => 'Program Bantuan Alfa 1',
            'slug' => 'program-bantuan-alfa-1',
            'target_amount' => 10000000,
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'description' => 'Bantuan pangan Alfa',
        ]);

        // 3 Program untuk Org B
        for ($i = 1; $i <= 3; $i++) {
            DonationProgram::create([
                'organization_id' => $orgB->id,
                'donation_category_id' => $catB->id,
                'created_by' => $userA->id,
                'title' => "Program Bantuan Beta $i",
                'slug' => "program-bantuan-beta-$i",
                'target_amount' => 5000000,
                'status' => 'active',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'description' => "Bantuan pangan Beta $i",
            ]);
        }

        // User Org A hanya melihat 1 program aktif miliknya
        $responseA = $this->actingAs($userA, 'web')->get('/dashboard');
        $responseA->assertStatus(200);
        $responseA->assertViewHas('metrics', function ($metrics) {
            return $metrics['active_programs'] === 1 && $metrics['total_programs'] === 1;
        });

        // Super Admin tanpa tenant melihat seluruh program (1 + 3 = 4)
        $superAdmin = User::factory()->create([
            'organization_id' => null,
        ]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $responseSuper = $this->actingAs($superAdmin, 'web')->get('/dashboard');
        $responseSuper->assertStatus(200);
        $responseSuper->assertViewHas('metrics', function ($metrics) {
            return $metrics['active_programs'] === 4 && $metrics['total_programs'] === 4;
        });
    }

    /**
     * Test pengguna dapat melakukan logout aman melalui formulir topbar.
     */
    public function test_user_can_logout_safely_from_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        $this->actingAs($user, 'web');
        $this->assertAuthenticated('web');

        $response = $this->post('/logout');

        $this->assertGuest('web');
        $response->assertRedirect('/login');
    }
}
