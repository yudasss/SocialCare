<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LayoutConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test PWA manifest.json is present, valid JSON, and contains required PWA fields.
     */
    public function test_pwa_manifest_exists_and_is_valid(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(File::get($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertEquals('SocialCare — Donation & Social Assistance Management', $manifest['name']);
        $this->assertEquals('SocialCare', $manifest['short_name']);
        $this->assertEquals('#059669', $manifest['theme_color']);
        $this->assertEquals('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['icons']);
    }

    /**
     * Test base layout renders HTML5 doctype, CSRF token, and PWA tags.
     */
    public function test_base_layout_renders_essential_head_tags(): void
    {
        $html = Blade::render("@extends('layouts.base') @section('content') <div class=\"test-content\">Base Content</div> @endsection");
        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('name="csrf-token"', $html);
        $this->assertStringContainsString('name="theme-color" content="#059669"', $html);
        $this->assertStringContainsString('rel="manifest"', $html);
        $this->assertStringContainsString('class="test-content"', $html);
    }

    /**
     * Test public layout renders navbar, navigation links, and footer.
     */
    public function test_public_layout_renders_header_navigation_and_footer(): void
    {
        $html = Blade::render("@extends('layouts.public') @section('public-content') <div class=\"portal-content\">Portal Public</div> @endsection");
        $this->assertStringContainsString('SocialCare', $html);
        $this->assertStringContainsString('Program Donasi', $html);
        $this->assertStringContainsString('Laporan Transparansi', $html);
        $this->assertStringContainsString('Tentang Kami', $html);
        $this->assertStringContainsString('class="portal-content"', $html);
        $this->assertStringContainsString('Hak cipta dilindungi undang-undang', $html);
    }

    /**
     * Test auth layout renders authentication container and card wrapper.
     */
    public function test_auth_layout_renders_form_card_and_back_link(): void
    {
        $html = Blade::render("@extends('layouts.auth') @section('auth-content') <form class=\"login-form-content\"></form> @endsection");
        $this->assertStringContainsString('Kembali ke Halaman Beranda', $html);
        $this->assertStringContainsString('SocialCare', $html);
        $this->assertStringContainsString('class="login-form-content"', $html);
    }

    /**
     * Test dashboard layout renders authenticated context and sidebar links.
     */
    public function test_dashboard_layout_renders_for_authenticated_user(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Uji Layout',
            'slug' => 'yayasan-uji-layout',
            'email' => 'test-org-layout@socialcare.org',
            'type' => 'foundation',
            'phone' => '08123456789',
            'address' => 'Jl. Uji Layout',
            'status' => 'verified',
        ]);

        $user = User::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Budi Pengelola',
        ]);
        $user->assignRole('Admin Organisasi');

        $this->actingAs($user);

        $html = Blade::render("@extends('layouts.app') @section('dashboard-content') <div class=\"dashboard-content-box\">Konten Dashboard</div> @endsection");
        $this->assertStringContainsString('Budi Pengelola', $html);
        $this->assertStringContainsString('Admin Organisasi', $html);
        $this->assertStringContainsString('Yayasan Uji Layout', $html);
        $this->assertStringContainsString('class="dashboard-content-box"', $html);
        $this->assertStringContainsString('Dashboard', $html);
        $this->assertStringContainsString('Keluar (Logout)', $html);
    }
}
