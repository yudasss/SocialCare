<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use App\Services\Payment\Drivers\SimulatorPaymentDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;
    protected DonationProgram $program;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->organization = Organization::factory()->create([
            'status' => 'active',
        ]);

        $this->adminUser = User::factory()->create([
            'organization_id' => $this->organization->id,
        ]);
        $this->adminUser->assignRole('Admin Organisasi');

        $this->program = DonationProgram::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'active',
            'is_published' => true,
            'target_amount' => 10000000,
            'collected_amount' => 0,
        ]);
    }

    public function test_guest_can_checkout_donation_via_qris(): void
    {
        $response = $this->postJson('/api/v1/donations/checkout', [
            'organization_id' => $this->organization->id,
            'donation_program_id' => $this->program->id,
            'nominal_amount' => 150000,
            'payment_method' => 'qris',
            'donor_name' => 'Budi Pratama',
            'donor_email' => 'budi@example.com',
            'donor_phone' => '081234567890',
            'is_anonymous' => false,
            'donor_notes' => 'Bismillah sedekah subuh',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment.payment_method', 'qris')
            ->assertJsonPath('data.payment.nominal_amount', 150000)
            ->assertJsonPath('data.payment.payment_status', 'pending');

        $data = $response->json('data');
        $this->assertNotEmpty($data['payment']['gateway_reference']);
        $this->assertNotEmpty($data['payment']['qr_string']);
        $this->assertStringContainsString('ID.CO.SOCIALCARE', $data['payment']['qr_string']);
        $this->assertNotEmpty($data['payment']['instructions']);

        $this->assertDatabaseHas('donations', [
            'donation_code' => $data['donation_code'],
            'donor_name' => 'Budi Pratama',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('donation_payments', [
            'payment_method' => 'qris',
            'total_amount' => 150000,
            'payment_status' => 'pending',
        ]);
    }

    public function test_guest_can_checkout_donation_via_virtual_accounts(): void
    {
        $vaMethods = [
            'bca_va' => '12345',
            'bni_va' => '8808',
            'bri_va' => '0123',
            'mandiri_va' => '7001',
        ];

        foreach ($vaMethods as $method => $expectedPrefix) {
            $response = $this->postJson('/api/v1/donations/checkout', [
                'organization_id' => $this->organization->id,
                'donation_program_id' => $this->program->id,
                'nominal_amount' => 200000,
                'payment_method' => $method,
                'donor_name' => 'Donatur ' . strtoupper($method),
            ]);

            $response->assertStatus(201);
            $paymentData = $response->json('data.payment');

            $this->assertEquals($method, $paymentData['payment_method']);
            $this->assertNotEmpty($paymentData['va_number']);
            $this->assertStringStartsWith($expectedPrefix, $paymentData['va_number']);
        }
    }

    public function test_guest_can_checkout_donation_via_ewallets(): void
    {
        $ewalletMethods = ['gopay', 'shopeepay'];

        foreach ($ewalletMethods as $method) {
            $response = $this->postJson('/api/v1/donations/checkout', [
                'organization_id' => $this->organization->id,
                'donation_program_id' => $this->program->id,
                'nominal_amount' => 50000,
                'payment_method' => $method,
            ]);

            $response->assertStatus(201);
            $paymentData = $response->json('data.payment');

            $this->assertEquals($method, $paymentData['payment_method']);
            $this->assertNotEmpty($paymentData['deep_link']);
            $this->assertStringStartsWith("{$method}://pay", $paymentData['deep_link']);
        }
    }

    public function test_webhook_with_valid_signature_settles_payment_and_credits_ledger(): void
    {
        // 1. Buat transaksi checkout
        $checkout = $this->postJson('/api/v1/donations/checkout', [
            'organization_id' => $this->organization->id,
            'donation_program_id' => $this->program->id,
            'nominal_amount' => 500000,
            'payment_method' => 'qris',
            'donor_name' => 'Siti Aminah',
        ])->json('data');

        $reference = $checkout['payment']['gateway_reference'];
        $donationCode = $checkout['donation_code'];

        // 2. Generate valid signature
        $driver = new SimulatorPaymentDriver();
        $signature = $driver->generateSignature($reference, 'paid', '500000');

        // 3. Kirim Webhook
        $response = $this->withHeaders([
            'X-Signature' => $signature,
        ])->postJson('/api/v1/payments/webhook', [
            'reference' => $reference,
            'status' => 'paid',
            'amount' => 500000,
            'paid_at' => now()->toIso8601String(),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'paid');

        // 4. Verifikasi status pembayaran dan donasi
        $this->assertDatabaseHas('donation_payments', [
            'gateway_reference' => $reference,
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('donations', [
            'donation_code' => $donationCode,
            'status' => 'verified',
        ]);

        // 5. Verifikasi saldo program bertambah
        $this->program->refresh();
        $this->assertEquals(500000, (float) $this->program->collected_amount);

        // 6. Verifikasi mutasi kas otomatis tercatat
        $this->assertDatabaseHas('fund_transactions', [
            'organization_id' => $this->organization->id,
            'type' => 'credit_donation',
            'amount' => 500000,
        ]);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $response = $this->withHeaders([
            'X-Signature' => 'invalid_signature_string',
        ])->postJson('/api/v1/payments/webhook', [
            'reference' => 'SIM-12345',
            'status' => 'paid',
            'amount' => 100000,
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_webhook_idempotency_does_not_duplicate_fund_transactions(): void
    {
        $checkout = $this->postJson('/api/v1/donations/checkout', [
            'organization_id' => $this->organization->id,
            'donation_program_id' => $this->program->id,
            'nominal_amount' => 250000,
            'payment_method' => 'bca_va',
        ])->json('data');

        $reference = $checkout['payment']['gateway_reference'];
        $driver = new SimulatorPaymentDriver();
        $signature = $driver->generateSignature($reference, 'paid', '250000');

        $payload = [
            'reference' => $reference,
            'status' => 'paid',
            'amount' => 250000,
            'paid_at' => now()->toIso8601String(),
        ];

        // Panggilan webhook pertama
        $this->withHeaders(['X-Signature' => $signature])->postJson('/api/v1/payments/webhook', $payload)->assertStatus(200);

        // Panggilan webhook kedua (duplikat notifikasi dari gateway)
        $this->withHeaders(['X-Signature' => $signature])->postJson('/api/v1/payments/webhook', $payload)->assertStatus(200);

        // Program hanya bertambah 250.000, bukan 500.000
        $this->program->refresh();
        $this->assertEquals(250000, (float) $this->program->collected_amount);

        // Transaksi kas hanya ada 1
        $count = FundTransaction::where('organization_id', $this->organization->id)
            ->where('type', 'credit_donation')
            ->count();
        $this->assertEquals(1, $count);
    }

    public function test_realtime_status_polling_endpoint(): void
    {
        $checkout = $this->postJson('/api/v1/donations/checkout', [
            'organization_id' => $this->organization->id,
            'nominal_amount' => 100000,
            'payment_method' => 'qris',
        ])->json('data');

        $reference = $checkout['payment']['gateway_reference'];

        $response = $this->getJson("/api/v1/payments/{$reference}/status");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.is_settled', false);
    }

    public function test_sandbox_simulate_pay_endpoint(): void
    {
        $checkout = $this->postJson('/api/v1/donations/checkout', [
            'organization_id' => $this->organization->id,
            'nominal_amount' => 75000,
            'payment_method' => 'qris',
        ])->json('data');

        $reference = $checkout['payment']['gateway_reference'];

        $response = $this->postJson("/api/v1/payments/{$reference}/simulate");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment_status', 'paid');

        // Polling status setelah simulasi harus is_settled = true
        $this->getJson("/api/v1/payments/{$reference}/status")
            ->assertJsonPath('data.is_settled', true);
    }

    public function test_check_expired_command_marks_old_pending_payments(): void
    {
        $payment = DonationPayment::create([
            'donation_id' => Donation::create([
                'organization_id' => $this->organization->id,
                'donation_code' => 'DON-EXP-001',
                'type' => 'money',
                'donor_name' => 'Expired User',
                'status' => 'pending',
            ])->id,
            'payment_method' => 'qris',
            'gateway_reference' => 'SIM-EXP-001',
            'nominal_amount' => 50000,
            'total_amount' => 50000,
            'payment_status' => 'pending',
            'expired_at' => now()->subHour(), // Sudah lewat 1 jam lalu
        ]);

        $this->artisan('payments:check-expired')
            ->assertSuccessful();

        $payment->refresh();
        $this->assertEquals('expired', $payment->payment_status);
        $this->assertEquals('cancelled', $payment->donation->status);
    }
}

