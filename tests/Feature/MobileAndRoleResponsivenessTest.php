<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileAndRoleResponsivenessTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->org = Organization::factory()->create(['status' => 'active']);
    }

    /**
     * Test all public pages render without error (HTTP 200).
     */
    public function test_public_pages_render_successfully(): void
    {
        $publicRoutes = [
            '/',
            '/programs',
            '/login',
            '/register',
            '/forgot-password',
            '/complaints',
            '/complaints/track',
            '/offline',
            '/docs/api',
            '/api/v1/openapi.json',
        ];

        foreach ($publicRoutes as $route) {
            $response = $this->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; SM-S928B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
            ])->get($route);

            $this->assertEquals(200, $response->status(), "Route {$route} failed with status {$response->status()}");
        }
    }

    /**
     * Test all 10 roles can access their dashboard and respective operational pages.
     */
    public function test_all_10_roles_can_access_dashboard_and_modules(): void
    {
        $roleTests = [
            RoleEnum::SUPER_ADMIN_PLATFORM->value => [
                'organization_id' => null,
                'routes' => ['/dashboard', '/admin/users', '/admin/roles', '/admin/programs', '/admin/audit-logs'],
            ],
            RoleEnum::ADMIN_ORGANISASI->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/programs', '/admin/donations', '/admin/donors', '/admin/expenses'],
            ],
            RoleEnum::FINANCE->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/finance', '/admin/expenses'],
            ],
            RoleEnum::VERIFIKATOR_DONASI->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/donations'],
            ],
            RoleEnum::MANAJER_PROGRAM->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/programs'],
            ],
            RoleEnum::PETUGAS_SOSIAL->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/applications', '/admin/distributions'],
            ],
            RoleEnum::AUDITOR->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/audit-logs'],
            ],
            RoleEnum::RELAWAN->value => [
                'organization_id' => $this->org->id,
                'routes' => ['/dashboard', '/admin/distributions'],
            ],
            RoleEnum::DONATUR->value => [
                'organization_id' => null,
                'routes' => ['/dashboard', '/donor/donations'],
            ],
            RoleEnum::PENERIMA_BANTUAN->value => [
                'organization_id' => null,
                'routes' => ['/dashboard', '/beneficiary/applications', '/beneficiary/apply'],
            ],
        ];

        foreach ($roleTests as $roleName => $config) {
            $user = User::factory()->create([
                'organization_id' => $config['organization_id'],
                'email' => strtolower(str_replace([' ', '/', '-'], '.', $roleName)) . '@test.org',
            ]);
            $user->assignRole($roleName);

            foreach ($config['routes'] as $route) {
                // Test with Android Mobile User-Agent
                $response = $this->actingAs($user, 'web')
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Mobile Safari/537.36',
                    ])
                    ->get($route);

                $this->assertEquals(
                    200,
                    $response->status(),
                    "Role [{$roleName}] accessing [{$route}] on Mobile failed with status [{$response->status()}]"
                );

                // Pastikan tidak ada raw JSON model string (seperti {"id":...) yang bocor ke tampilan HTML
                $response->assertDontSee('{"id":', false);
            }
        }
    }
}
