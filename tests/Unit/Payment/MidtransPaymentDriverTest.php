<?php

namespace Tests\Unit\Payment;

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\Payment\Drivers\MidtransPaymentDriver;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentDriverTest extends TestCase
{
    protected MidtransPaymentDriver $driver;
    protected string $serverKey = 'SB-Mid-server-test12345';

    protected function setUp(): void
    {
        parent::setUp();

        $this->driver = new MidtransPaymentDriver([
            'server_key' => $this->serverKey,
            'client_key' => 'Mid-client-test12345',
            'is_production' => false,
        ]);
    }

    public function test_verify_webhook_signature_validates_correctly(): void
    {
        $orderId = 'DON-20261117-ABC123';
        $statusCode = '200';
        $grossAmount = '50000.00';

        $expectedSignature = hash('sha512', "{$orderId}{$statusCode}{$grossAmount}{$this->serverKey}");

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
        ];

        $this->assertTrue($this->driver->verifyWebhookSignature($payload, $expectedSignature));
        $this->assertFalse($this->driver->verifyWebhookSignature($payload, 'invalid-signature'));
    }

    public function test_handle_webhook_translates_statuses_correctly(): void
    {
        // Settlement -> paid
        $settlement = $this->driver->handleWebhook([
            'order_id' => 'DON-123',
            'transaction_status' => 'settlement',
            'gross_amount' => '100000',
            'settlement_time' => '2026-11-17 10:00:00',
        ]);
        $this->assertEquals('paid', $settlement['status']);
        $this->assertEquals(100000.0, $settlement['amount']);

        // Expire -> expired
        $expired = $this->driver->handleWebhook([
            'order_id' => 'DON-123',
            'transaction_status' => 'expire',
            'gross_amount' => '100000',
        ]);
        $this->assertEquals('expired', $expired['status']);

        // Cancel -> failed
        $cancel = $this->driver->handleWebhook([
            'order_id' => 'DON-123',
            'transaction_status' => 'cancel',
            'gross_amount' => '100000',
        ]);
        $this->assertEquals('failed', $cancel['status']);
    }

    public function test_charge_generates_token_and_redirect_url(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-mock-token-xyz',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-mock-token-xyz',
            ], 201),
        ]);

        $payment = new DonationPayment([
            'id' => 1,
            'total_amount' => 50000,
            'payment_method' => 'qris',
        ]);

        // Mock donation relation
        $donation = new Donation([
            'id' => 1,
            'donation_code' => 'DON-20261117-TEST',
            'donor_name' => 'Donatur Test',
            'donor_email' => 'donatur@example.com',
            'donor_phone' => '08123456789',
        ]);
        $payment->setRelation('donation', $donation);

        // Bypass DB save
        $payment->exists = false;

        // Since charge calls $payment->update(), we can test without DB via in-memory or by mocking
        // But let's verify Http::fake receives the request with Basic Auth
        $result = $this->driver->charge($payment);

        $this->assertEquals('midtrans', $result['gateway']);
        $this->assertEquals('snap-mock-token-xyz', $result['token']);
        $this->assertEquals('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-mock-token-xyz', $result['payment_url']);
    }

    public function test_check_status_queries_midtrans_api(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/DON-20261117-TEST/status' => Http::response([
                'transaction_status' => 'settlement',
                'gross_amount' => '50000.00',
                'order_id' => 'DON-20261117-TEST',
            ], 200),
        ]);

        $status = $this->driver->checkStatus('DON-20261117-TEST');

        $this->assertEquals('paid', $status['status']);
        $this->assertNotNull($status['paid_at']);
        $this->assertEquals('DON-20261117-TEST', $status['reference']);
    }
}
