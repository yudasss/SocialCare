<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    /**
     * Memverifikasi format respons sukses standar.
     */
    public function test_health_check_returns_standard_success_json(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'app_name',
                    'environment',
                    'status',
                    'api_version',
                    'timestamp',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'healthy',
                    'api_version' => 'v1',
                ],
            ]);
    }

    /**
     * Memverifikasi format respons error standar.
     */
    public function test_error_simulation_returns_standard_error_json(): void
    {
        $response = $this->getJson('/api/v1/health/error-simulation');

        $response->assertStatus(400)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => [
                    'sample_field',
                ],
            ])
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Memverifikasi BusinessException mengembalikan format JSON standar 422.
     */
    public function test_business_exception_returns_standard_json(): void
    {
        $response = $this->getJson('/api/v1/health/business-exception');

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => [
                    'balance',
                ],
            ])
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Memverifikasi route API yang tidak ditemukan mengembalikan format 404 JSON konsisten.
     */
    public function test_not_found_endpoint_returns_standard_404_json(): void
    {
        $response = $this->getJson('/api/v1/non-existent-endpoint');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Endpoint atau sumber daya yang diminta tidak ditemukan.',
                'errors' => null,
            ]);
    }
}

