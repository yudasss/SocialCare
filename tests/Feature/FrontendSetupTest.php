<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FrontendSetupTest extends TestCase
{
    /**
     * Test Livewire package is installed and operational.
     */
    public function test_livewire_is_installed_and_configured(): void
    {
        $this->assertTrue(class_exists(\Livewire\Livewire::class));
        $this->assertFileExists(config_path('livewire.php'));
    }

    /**
     * Test Vite build manifest exists and contains compiled assets.
     */
    public function test_vite_build_manifest_exists_and_contains_assets(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(File::get($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);
    }

    /**
     * Test reusable Blade Icon component renders data-lucide attribute.
     */
    public function test_blade_icon_component_renders_correctly(): void
    {
        $rendered = Blade::render('<x-icon name="heart" class="text-rose-500" />');
        $this->assertStringContainsString('data-lucide="heart"', $rendered);
        $this->assertStringContainsString('text-rose-500', $rendered);
    }
}

