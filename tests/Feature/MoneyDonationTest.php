<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MoneyDonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper membuat donatur terdaftar dengan token.
     */
    protected function createDonor(): array
    {
        $user = User::factory()->create([
            'name' => 'Donatur Dermawan',
            'email' => 'dermawan@example.com',
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);
        $token = $user->createToken('donor_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat admin organisasi dengan token.
     */
    protected function createAdminOrg(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat petugas sosial dengan token.
     */
    protected function createPetugasSosial(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $user->createToken('petugas_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Donatur tamu (guest) dapat menginisiasi donasi uang dengan kode unik transfer bank.
     */
    public function test_guest_can_initiate_money_donation_with_unique_code(): void
    {
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'status' => 'active',
            'is_published' => true,
        ]);

        $payload = [
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donor_name' => 'Tamu Kebaikan',
            'donor_email' => 'tamu@example.com',
            'donor_phone' => '081298765432',
            'is_anonymous' => false,
            'nominal_amount' => 150000,
            'payment_method' => 'manual_bank_transfer',
            'donor_notes' => 'Semoga lekas tersalurkan.',
        ];

        $response = $this->postJson('/api/v1/donations/money', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'type' => 'money',
                    'status' => 'pending',
                    'donor_name' => 'Tamu Kebaikan',
                    'payment' => [
                        'payment_method' => 'manual_bank_transfer',
                        'nominal_amount' => 150000.00,
                        'payment_status' => 'pending',
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['donation_code']);
        $this->assertStringStartsWith('DON-', $data['donation_code']);
        $this->assertGreaterThan(0, $data['payment']['unique_code']);
        $this->assertEquals(
            150000 + $data['payment']['unique_code'],
            $data['payment']['total_amount']
        );

        $this->assertDatabaseHas('donations', [
            'donation_code' => $data['donation_code'],
            'user_id' => null,
            'status' => 'pending',
        ]);
    }

    /**
     * Donatur terdaftar dapat menginisiasi donasi dan data otomatis terikat ke user akun.
     */
    public function test_authenticated_donor_can_initiate_money_donation(): void
    {
        [$donor, $token] = $this->createDonor();
        $org = Organization::factory()->create();

        $payload = [
            'organization_id' => $org->id,
            'nominal_amount' => 200000,
            'payment_method' => 'qris',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/donations/money', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'donor_name' => 'Donatur Dermawan',
                    'donor_email' => 'dermawan@example.com',
                    'payment' => [
                        'payment_method' => 'qris',
                        'nominal_amount' => 200000.00,
                        'unique_code' => 0,
                        'total_amount' => 200000.00,
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertDatabaseHas('donations', [
            'donation_code' => $data['donation_code'],
            'user_id' => $donor->id,
        ]);
    }

    /**
     * Donasi bertanda anonim menyamarkan identitas saat diakses oleh publik.
     */
    public function test_anonymous_donation_masks_identity_on_public_access(): void
    {
        $org = Organization::factory()->create();

        $payload = [
            'organization_id' => $org->id,
            'donor_name' => 'Fulan bin Fulan',
            'donor_email' => 'fulan@example.com',
            'is_anonymous' => true,
            'nominal_amount' => 100000,
            'payment_method' => 'manual_bank_transfer',
        ];

        $createResponse = $this->postJson('/api/v1/donations/money', $payload);
        $createResponse->assertStatus(201);
        $code = $createResponse->json('data.donation_code');

        // Publik mengakses status donasi via kode
        $publicResponse = $this->getJson("/api/v1/donations/{$code}");

        $publicResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'donation_code' => $code,
                    'is_anonymous' => true,
                    'donor_name' => 'Hamba Allah (Anonim)',
                    'donor_email' => null,
                ],
            ]);
    }

    /**
     * Donatur dapat mengunggah berkas bukti transfer pembayaran.
     */
    public function test_donor_can_upload_payment_proof(): void
    {
        Storage::fake('public');
        $org = Organization::factory()->create();

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'status' => 'pending',
            'donation_code' => 'DON-PROOF12345',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_status' => 'pending',
        ]);

        $file = UploadedFile::fake()->image('transfer_receipt.jpg', 600, 800);

        $response = $this->postJson("/api/v1/donations/{$donation->donation_code}/payment-proof", [
            'proof' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $payment = $donation->fresh()->payment;
        $this->assertNotNull($payment->payment_proof_path);
        Storage::disk('public')->assertExists($payment->payment_proof_path);
    }

    /**
     * Bukti transfer tidak dapat diunggah jika transaksi sudah diverifikasi.
     */
    public function test_cannot_upload_payment_proof_for_already_verified_donation(): void
    {
        Storage::fake('public');
        $org = Organization::factory()->create();

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'status' => 'verified',
            'donation_code' => 'DON-VERIFIED999',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_status' => 'paid',
        ]);

        $file = UploadedFile::fake()->image('proof.jpg');

        $response = $this->postJson("/api/v1/donations/{$donation->donation_code}/payment-proof", [
            'proof' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Admin Organisasi dapat memverifikasi donasi uang dan dana terkumpul pada program terupdate otomatis.
     */
    public function test_admin_organisasi_can_verify_money_donation_and_update_program(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'target_amount' => 10000000,
            'collected_amount' => 0,
        ]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'status' => 'pending',
            'verified_at' => null,
            'verified_by' => null,
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 500000,
            'total_amount' => 500250,
            'payment_status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'verified',
                    'payment' => [
                        'payment_status' => 'paid',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('donations', [
            'id' => $donation->id,
            'status' => 'verified',
            'verified_by' => $admin->id,
        ]);

        // Memastikan dana terkumpul pada program bertambah tepat Rp 500.000
        $this->assertEquals(500000.00, (float) $program->fresh()->collected_amount);
    }

    /**
     * Verifikator Donasi dapat memverifikasi transaksi donasi uang masuk.
     */
    public function test_verifikator_donasi_can_verify_money_donation(): void
    {
        $org = Organization::factory()->create();
        $verifikator = User::factory()->create(['organization_id' => $org->id]);
        $verifikator->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);
        $token = $verifikator->createToken('verifikator_token')->plainTextToken;

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'status' => 'pending',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'verified',
                ],
            ]);
    }

    /**
     * Admin Organisasi tidak dapat memverifikasi donasi milik organisasi lain (anti-IDOR 404).
     */
    public function test_admin_organisasi_cannot_verify_other_organization_donation(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenAdminA] = $this->createAdminOrg($orgA);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'status' => 'pending',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationB->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdminA}")
            ->postJson("/api/v1/admin/donations/money/{$donationB->id}/verify");

        $response->assertStatus(404);
    }

    /**
     * Admin Organisasi dapat menolak transaksi donasi uang dengan menyertakan alasan penolakan.
     */
    public function test_admin_can_reject_money_donation_with_reason(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'status' => 'pending',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/money/{$donation->id}/reject", [
                'reason' => 'Bukti transfer tidak terbaca dan mutasi rekening tidak cocok.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'rejected',
                    'payment' => [
                        'payment_status' => 'failed',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('donations', [
            'id' => $donation->id,
            'status' => 'rejected',
            'verified_by' => $admin->id,
        ]);
    }

    /**
     * Memverifikasi ulang donasi yang sudah berstatus verified akan ditolak dengan error 422.
     */
    public function test_cannot_verify_already_verified_donation(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_status' => 'paid',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }
}

