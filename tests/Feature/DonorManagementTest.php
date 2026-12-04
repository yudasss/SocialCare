<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper membuat donatur dengan Sanctum token.
     */
    protected function createDonor(): array
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);
        $token = $user->createToken('donor_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat admin organisasi dengan Sanctum token.
     */
    protected function createAdminOrg(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat super admin dengan Sanctum token.
     */
    protected function createSuperAdmin(): array
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $user->createToken('super_admin_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Donatur terautentikasi dapat melihat profil dan statistik awal donasinya.
     */
    public function test_authenticated_donor_can_view_own_profile_and_stats(): void
    {
        [$user, $token] = $this->createDonor();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/donor/profile');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => 'Budi Santoso',
                    'email' => 'budi.santoso@example.com',
                    'statistics' => [
                        'total_donations_count' => 0,
                        'total_donated_amount' => 0.00,
                        'pending_donations_count' => 0,
                        'campaigns_supported_count' => 0,
                    ],
                ],
            ]);
    }

    /**
     * Donatur dapat memperbarui profil dan preferensi donasi anonim.
     */
    public function test_donor_can_update_profile_and_anonymous_preference(): void
    {
        [$user, $token] = $this->createDonor();

        $payload = [
            'name' => 'Budi Santoso Updated',
            'phone_number' => '081234567890',
            'gender' => 'male',
            'birth_date' => '1992-08-17',
            'address' => 'Jl. Merdeka No. 10',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'postal_code' => '10110',
            'bio' => 'Senang berdonasi untuk kemanusiaan.',
            'is_anonymous_default' => true,
            'preferences' => [
                'email_notification' => true,
                'monthly_digest' => true,
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/v1/donor/profile', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Budi Santoso Updated',
                    'profile' => [
                        'phone_number' => '081234567890',
                        'gender' => 'male',
                        'city' => 'Jakarta Pusat',
                        'is_anonymous_default' => true,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'phone_number' => '081234567890',
            'city' => 'Jakarta Pusat',
            'is_anonymous_default' => 1,
        ]);
    }

    /**
     * Donatur dapat mengunggah berkas foto avatar profil.
     */
    public function test_donor_can_upload_avatar(): void
    {
        Storage::fake('public');
        [$user, $token] = $this->createDonor();

        $file = UploadedFile::fake()->image('my_avatar.jpg', 300, 300);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/donor/profile/avatar', [
                'avatar' => $file,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => ['avatar_url'],
            ]);

        $profile = $user->fresh()->profile;
        $this->assertNotNull($profile->avatar_path);
        Storage::disk('public')->assertExists($profile->avatar_path);
    }

    /**
     * Profil donatur menampilkan agregasi total statistik donasi yang akurat.
     */
    public function test_donor_profile_displays_aggregated_donation_statistics(): void
    {
        [$user, $token] = $this->createDonor();
        $org = Organization::factory()->create();
        $program1 = DonationProgram::factory()->create(['organization_id' => $org->id]);
        $program2 = DonationProgram::factory()->create(['organization_id' => $org->id]);

        // Donasi 1 terverifikasi (100.000)
        $donation1 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program1->id,
            'user_id' => $user->id,
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation1->id,
            'nominal_amount' => 100000,
            'unique_code' => 150,
            'total_amount' => 100150,
            'payment_status' => 'paid',
        ]);

        // Donasi 2 terverifikasi (250.000)
        $donation2 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program2->id,
            'user_id' => $user->id,
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation2->id,
            'nominal_amount' => 250000,
            'unique_code' => 200,
            'total_amount' => 250200,
            'payment_status' => 'paid',
        ]);

        // Donasi 3 pending (50.000) - belum diverifikasi
        $donation3 = Donation::factory()->pending()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program1->id,
            'user_id' => $user->id,
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation3->id,
            'nominal_amount' => 50000,
            'total_amount' => 50000,
            'payment_status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/donor/profile');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'statistics' => [
                        'total_donations_count' => 2,
                        'total_donated_amount' => 350350.00,
                        'pending_donations_count' => 1,
                        'campaigns_supported_count' => 2,
                    ],
                ],
            ]);
    }

    /**
     * Donatur dapat melihat daftar riwayat donasinya secara terpaginasi.
     */
    public function test_donor_can_view_paginated_donation_history(): void
    {
        [$user, $token] = $this->createDonor();
        $org = Organization::factory()->create();

        Donation::factory()->count(3)->create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'status' => 'verified',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/donor/history?per_page=2');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'meta' => [
                    'current_page' => 1,
                    'per_page' => 2,
                    'total' => 3,
                ],
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Donatur dapat melihat rincian transaksi donasi miliknya via kode donasi.
     */
    public function test_donor_can_view_own_donation_detail_by_code(): void
    {
        [$user, $token] = $this->createDonor();
        $org = Organization::factory()->create();
        $program = DonationProgram::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'user_id' => $user->id,
            'donation_code' => 'DON-TEST12345',
            'is_anonymous' => true,
            'donor_notes' => 'Catatan pribadi donatur',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/donor/history/DON-TEST12345');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'donation_code' => 'DON-TEST12345',
                    'is_anonymous' => true,
                    'donor_name' => 'Hamba Allah (Anonim)',
                    'donor_notes' => 'Catatan pribadi donatur',
                    'program' => [
                        'id' => $program->id,
                    ],
                    'organization' => [
                        'id' => $org->id,
                    ],
                ],
            ]);
    }

    /**
     * Donatur tidak dapat melihat rincian transaksi donasi milik orang lain (404).
     */
    public function test_donor_cannot_view_another_donor_donation_detail(): void
    {
        [$user1, $token1] = $this->createDonor();
        $user2 = User::factory()->create();
        $org = Organization::factory()->create();

        $donationOther = Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $user2->id,
            'donation_code' => 'DON-OTHER9999',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson('/api/v1/donor/history/DON-OTHER9999');

        $response->assertStatus(404);
    }

    /**
     * Admin Organisasi dapat mencari dan melihat daftar donatur yang berdonasi ke organisasinya.
     */
    public function test_admin_organisasi_can_search_and_list_donors_of_their_organization(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenAdminA] = $this->createAdminOrg($orgA);

        // Donatur 1 mendonasi ke Org A
        $donor1 = User::factory()->create(['name' => 'Ahmad Fauzi']);
        $donor1->assignRole(RoleEnum::DONATUR->value);
        Donation::factory()->create([
            'organization_id' => $orgA->id,
            'user_id' => $donor1->id,
            'status' => 'verified',
        ]);

        // Donatur 2 mendonasi ke Org B (tidak boleh terlihat oleh Admin Org A)
        $donor2 = User::factory()->create(['name' => 'Siti Nurhaliza']);
        $donor2->assignRole(RoleEnum::DONATUR->value);
        Donation::factory()->create([
            'organization_id' => $orgB->id,
            'user_id' => $donor2->id,
            'status' => 'verified',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdminA}")
            ->getJson('/api/v1/admin/donors');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains('Ahmad Fauzi', $names);
        $this->assertNotContains('Siti Nurhaliza', $names);
    }

    /**
     * Admin Organisasi dapat melihat detail donatur dan riwayat donasinya pada organisasi tersebut.
     */
    public function test_admin_organisasi_can_view_donor_detail(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $donor = User::factory()->create(['name' => 'Dewi Lestari']);
        $donor->profile()->create([
            'phone_number' => '087812345678',
            'city' => 'Bandung',
        ]);

        Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donor->id,
            'status' => 'verified',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->getJson("/api/v1/admin/donors/{$donor->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $donor->id,
                    'name' => 'Dewi Lestari',
                    'phone_number' => '087812345678',
                    'city' => 'Bandung',
                ],
            ]);
    }

    /**
     * Super Admin dapat melihat donatur lintas seluruh organisasi.
     */
    public function test_super_admin_can_view_all_donors_across_organizations(): void
    {
        [$superAdmin, $tokenSuperAdmin] = $this->createSuperAdmin();
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $donorA = User::factory()->create(['name' => 'Donatur Jakarta']);
        $donorA->assignRole(RoleEnum::DONATUR->value);
        Donation::factory()->create([
            'organization_id' => $orgA->id,
            'user_id' => $donorA->id,
            'status' => 'verified',
        ]);

        $donorB = User::factory()->create(['name' => 'Donatur Surabaya']);
        $donorB->assignRole(RoleEnum::DONATUR->value);
        Donation::factory()->create([
            'organization_id' => $orgB->id,
            'user_id' => $donorB->id,
            'status' => 'verified',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenSuperAdmin}")
            ->getJson('/api/v1/admin/donors');

        $response->assertStatus(200);

        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains('Donatur Jakarta', $names);
        $this->assertContains('Donatur Surabaya', $names);
    }

    /**
     * Pengguna tanpa autentikasi tidak dapat mengakses endpoint profil donatur (401).
     */
    public function test_unauthenticated_user_cannot_access_donor_endpoints(): void
    {
        $response = $this->getJson('/api/v1/donor/profile');

        $response->assertStatus(401);
    }
}

