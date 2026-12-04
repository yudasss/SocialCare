<?php

namespace Tests\Feature;

use Tests\TestCase;

class PostmanCollectionTest extends TestCase
{
    public function test_postman_collection_file_exists_and_is_valid_json(): void
    {
        $filePath = base_path('docs/postman/SocialCare_API_Collection.postman_collection.json');
        $this->assertFileExists($filePath);

        $content = file_get_contents($filePath);
        $this->assertNotEmpty($content);

        $json = json_decode($content, true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'Postman collection JSON must be valid syntax.');

        $this->assertArrayHasKey('info', $json);
        $this->assertArrayHasKey('item', $json);
        $this->assertSame('https://schema.getpostman.com/json/collection/v2.1.0/collection.json', $json['info']['schema']);
        $this->assertStringContainsString('SocialCare', $json['info']['name']);

        // Assert at least 15 folders exist
        $this->assertGreaterThanOrEqual(15, count($json['item']));

        $folderNames = array_column($json['item'], 'name');
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Health')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Auth')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Organization')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Donation')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Beneficiary')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Assistance')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Financial')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Report')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Transparency')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Notification')));
        $this->assertTrue(collect($folderNames)->contains(fn ($n) => str_contains($n, 'Audit')));

        // Check each folder has valid requests
        foreach ($json['item'] as $folder) {
            $this->assertArrayHasKey('name', $folder);
            $this->assertArrayHasKey('item', $folder);
            $this->assertNotEmpty($folder['item'], "Folder {$folder['name']} must not be empty.");
            foreach ($folder['item'] as $reqItem) {
                $this->assertArrayHasKey('name', $reqItem);
                $this->assertArrayHasKey('request', $reqItem);
                $this->assertArrayHasKey('method', $reqItem['request']);
                $this->assertArrayHasKey('url', $reqItem['request']);
            }
        }
    }

    public function test_postman_environment_file_exists_and_has_required_variables(): void
    {
        $filePath = base_path('docs/postman/SocialCare_Local_Environment.postman_environment.json');
        $this->assertFileExists($filePath);

        $content = file_get_contents($filePath);
        $json = json_decode($content, true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'Postman environment JSON must be valid syntax.');

        $this->assertArrayHasKey('name', $json);
        $this->assertArrayHasKey('values', $json);

        $keys = array_column($json['values'], 'key');
        $this->assertContains('base_url', $keys);
        $this->assertContains('token', $keys);
        $this->assertContains('superadmin_token', $keys);
        $this->assertContains('admin_token', $keys);
        $this->assertContains('petugas_token', $keys);
        $this->assertContains('donor_token', $keys);
        $this->assertContains('beneficiary_token', $keys);
        $this->assertContains('org_id', $keys);
    }

    public function test_openapi_spec_file_exists_and_is_valid_json(): void
    {
        $filePath = base_path('docs/api/openapi.json');
        $this->assertFileExists($filePath);

        $content = file_get_contents($filePath);
        $json = json_decode($content, true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'OpenAPI specification JSON must be valid syntax.');

        $this->assertArrayHasKey('openapi', $json);
        $this->assertSame('3.0.3', $json['openapi']);
        $this->assertArrayHasKey('info', $json);
        $this->assertSame('SocialCare REST API', $json['info']['title']);
        $this->assertArrayHasKey('paths', $json);
        $this->assertArrayHasKey('components', $json);
    }

    public function test_api_reference_markdown_exists_and_has_documentation(): void
    {
        $filePath = base_path('docs/api/API_REFERENCE.md');
        $this->assertFileExists($filePath);

        $content = file_get_contents($filePath);
        $this->assertNotEmpty($content);
        $this->assertStringContainsString('SocialCare REST API Reference', $content);
        $this->assertStringContainsString('http://127.0.0.1:8000/api/v1', $content);
        $this->assertStringContainsString('Laravel Sanctum', $content);
        $this->assertStringContainsString('Super Admin Platform', $content);
        $this->assertStringContainsString('Admin Organisasi', $content);
        $this->assertStringContainsString('Petugas Sosial', $content);
        $this->assertStringContainsString('Donatur', $content);
        $this->assertStringContainsString('Penerima Bantuan', $content);
    }
}
