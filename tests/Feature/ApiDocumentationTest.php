<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    /**
     * Endpoint /api/v1/openapi.json menyajikan spesifikasi OpenAPI 3.0.3 yang valid.
     */
    public function test_openapi_specification_endpoint_is_accessible_and_valid(): void
    {
        $response = $this->getJson('/api/v1/openapi.json');

        $response->assertStatus(200)
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('info.title', 'SocialCare Enterprise Multi-Tenant API')
            ->assertJsonStructure([
                'openapi',
                'info' => ['title', 'description', 'version'],
                'servers',
                'components' => ['securitySchemes'],
                'paths',
            ]);

        $paths = $response->json('paths');
        $this->assertArrayHasKey('/auth/login', $paths);
    }

    /**
     * Endpoint /docs/api menyajikan halaman dokumentasi interaktif Swagger/Scalar UI.
     */
    public function test_api_documentation_web_view_is_accessible(): void
    {
        $response = $this->get('/docs/api');

        $response->assertStatus(200);
        $response->assertSee('SocialCare', false);
    }
}
