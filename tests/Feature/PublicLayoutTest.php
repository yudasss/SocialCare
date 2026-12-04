<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test public home page renders header, nav links, announcement, and footer.
     */
    public function test_public_homepage_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SocialCare');
        $response->assertSeeText('Donation & Social Assistance');
        $response->assertSeeText('Program Donasi');
        $response->assertSeeText('Laporan Transparansi');
        $response->assertSeeText('Tentang Kami');
        $response->assertSeeText('Kontak');
        $response->assertSeeText('Audit Keuangan & Penyaluran Terbuka');
        $response->assertSeeText('Hak cipta dilindungi undang-undang');
    }

    /**
     * Test all public navigation routes return status 200.
     */
    public function test_all_public_navigation_routes_are_accessible(): void
    {
        $routes = ['/programs', '/transparency', '/about', '/contact'];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
            $response->assertSee('SocialCare');
        }
    }

    /**
     * Test guest visitor sees login and donate action buttons.
     */
    public function test_guest_user_sees_login_and_donate_buttons(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSeeText('Masuk');
        $response->assertSeeText('Donasi Sekarang');
        $response->assertDontSee('Ke Dashboard');
    }

    /**
     * Test authenticated user sees dashboard action link with their role.
     */
    public function test_authenticated_user_sees_dashboard_link(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Peduli Insan',
            'slug' => 'yayasan-peduli-insan',
            'email' => 'info@peduliinsan.org',
            'type' => 'foundation',
            'phone' => '081234567890',
            'address' => 'Jakarta',
            'status' => 'verified',
        ]);

        $user = User::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Donatur Dermawan',
        ]);
        $user->assignRole('Donatur');

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertSeeText('Dashboard (Donatur)');
    }

    /**
     * Test PWA install banner is included in public layout.
     */
    public function test_pwa_install_banner_is_present(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSeeText('Pasang Aplikasi SocialCare di HP');
        $response->assertSeeText('Pasang Sekarang');
    }
}
