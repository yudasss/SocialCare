<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityFrameHeadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_public_showcase_pages_allow_https_frame_ancestors_without_x_frame_options(): void
    {
        foreach (['/', '/programs'] as $uri) {
            $response = $this->get($uri);

            $response->assertStatus(200);
            $this->assertNull($response->headers->get('X-Frame-Options'));
            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString('frame-ancestors', $csp);
            $this->assertStringContainsString('https:', $csp);
        }
    }

    public function test_sensitive_routes_keep_strict_sameorigin_frame_protection(): void
    {
        foreach (['/login', '/register', '/complaints', '/api/v1/health'] as $uri) {
            $response = $this->get($uri);

            $this->assertEquals('SAMEORIGIN', $response->headers->get('X-Frame-Options'), "Missing SAMEORIGIN on {$uri}");
            $this->assertEquals("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        }
    }

    public function test_authenticated_sessions_keep_strict_sameorigin_even_on_public_pages(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        foreach (['/', '/programs', '/dashboard'] as $uri) {
            $response = $this->actingAs($user, 'web')->get($uri);

            $this->assertEquals('SAMEORIGIN', $response->headers->get('X-Frame-Options'), "Expected SAMEORIGIN for auth user on {$uri}");
            $this->assertEquals("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        }
    }
}
