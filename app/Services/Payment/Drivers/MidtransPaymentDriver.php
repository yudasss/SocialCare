<?php

namespace App\Services\Payment\Drivers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\DonationPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransPaymentDriver implements PaymentGatewayInterface
{
    protected array $config;
    protected string $serverKey;
    protected string $signatureKey;
    protected bool $isProduction;
    protected string $baseUrl;

    public function __construct(array $config = [])
    {
        $this->config = $config ?: config('payment.midtrans', []);
        $this->serverKey = (string) ($this->config['server_key'] ?? '');
        $this->signatureKey = (string) ($this->config['signature_key'] ?? '');
        $this->isProduction = (bool) ($this->config['is_production'] ?? false);
        $this->baseUrl = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';
    }

    public function charge(DonationPayment $payment, array $options = []): array
    {
        $donation = $payment->donation;
        $orderId = $donation ? $donation->donation_code : ('DON-'.strtoupper(Str::random(10)));
        $amount = (int) round((float) $payment->total_amount);

        // Midtrans Snap mewajibkan panjang item_details.name maksimal 50 karakter
        $programTitle = $donation?->program?->title ?? 'Program Sosial SocialCare';
        $itemName = Str::limit('Donasi: '.$programTitle, 47, '...');

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => Str::limit($donation?->donor_name ?? 'Donatur Peduli', 45, ''),
                'email' => $donation?->donor_email ?: 'donatur@socialcare.org',
                'phone' => $donation?->donor_phone ?: '081234567890',
            ],
            'item_details' => [
                [
                    'id' => 'DONATION-'.($donation?->id ?? '0'),
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => 60,
            ],
        ];

        $enabledPayments = $this->mapEnabledPayments((string) $payment->payment_method);
        if (! empty($enabledPayments)) {
            $params['enabled_payments'] = $enabledPayments;
        }

        // Jika server_key belum diatur (misal di lokal), fallback ke mock response
        if (empty($this->serverKey)) {
            $mockToken = 'midtrans_snap_token_'.Str::random(16);
            $mockUrl = "https://app.sandbox.midtrans.com/snap/v2/vtweb/{$mockToken}";

            $payment->update([
                'payment_gateway' => 'midtrans',
                'gateway_reference' => $orderId,
                'gateway_payload' => [
                    'token' => $mockToken,
                    'redirect_url' => $mockUrl,
                    'order_id' => $orderId,
                ],
            ]);

            return [
                'gateway' => 'midtrans',
                'reference' => $orderId,
                'token' => $mockToken,
                'payment_url' => $mockUrl,
            ];
        }

        $client = Http::withBasicAuth($this->serverKey, '')->acceptJson();
        if (! $this->isProduction) {
            $client = $client->withoutVerifying();
        }

        $response = $client->post("{$this->baseUrl}/transactions", $params);

        // Jika channel spesifik belum aktif di dashboard Midtrans merchant, fallback ke semua channel Snap yang aktif
        if ($response->status() === 400 && isset($params['enabled_payments'])) {
            unset($params['enabled_payments']);
            $response = $client->post("{$this->baseUrl}/transactions", $params);
        }

        $data = $response->json() ?? [];

        if ($response->failed() || empty($data['token'])) {
            Log::warning("Midtrans Snap API gagal membuat transaksi [{$orderId}]: HTTP {$response->status()}", [
                'order_id' => $orderId,
                'response' => $data,
            ]);
        }

        $payment->update([
            'payment_gateway' => 'midtrans',
            'gateway_reference' => $orderId,
            'gateway_payload' => $data,
        ]);

        return [
            'gateway' => 'midtrans',
            'reference' => $orderId,
            'token' => $data['token'] ?? null,
            'payment_url' => $data['redirect_url'] ?? null,
            'raw' => $data,
        ];
    }

    public function checkStatus(string $gatewayReference): array
    {
        if (empty($this->serverKey)) {
            $payment = DonationPayment::where('gateway_reference', $gatewayReference)->first();
            return [
                'status' => $payment?->payment_status ?? 'pending',
                'paid_at' => $payment?->paid_at?->toIso8601String(),
                'reference' => $gatewayReference,
            ];
        }

        $apiUrl = $this->isProduction
            ? "https://api.midtrans.com/v2/{$gatewayReference}/status"
            : "https://api.sandbox.midtrans.com/v2/{$gatewayReference}/status";

        $client = Http::withBasicAuth($this->serverKey, '')->acceptJson();
        if (! $this->isProduction) {
            $client = $client->withoutVerifying();
        }

        $response = $client->get($apiUrl);
        $data = $response->json() ?? [];
        $transactionStatus = (string) ($data['transaction_status'] ?? 'pending');
        $fraudStatus = (string) ($data['fraud_status'] ?? 'accept');

        $status = $this->normalizeTransactionStatus($transactionStatus, $fraudStatus);

        return [
            'status' => $status,
            'paid_at' => ($status === 'paid') ? now()->toIso8601String() : null,
            'reference' => $gatewayReference,
            'raw' => $data,
        ];
    }

    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');

        // Portal Midtrans baru memakai Signature Secret Key (prioritas utama),
        // sekaligus mendukung fallback Server Key untuk kompatibilitas mundur.
        $candidateSecrets = array_values(array_unique(array_filter([
            $this->signatureKey,
            $this->serverKey,
        ])));

        if (empty($candidateSecrets)) {
            $candidateSecrets = ['midtrans_secret'];
        }

        foreach ($candidateSecrets as $secret) {
            $calculated = hash('sha512', "{$orderId}{$statusCode}{$grossAmount}{$secret}");
            if (hash_equals($calculated, $signature)) {
                return true;
            }
        }

        return false;
    }

    public function handleWebhook(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        $transactionStatus = (string) ($payload['transaction_status'] ?? 'pending');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

        $status = $this->normalizeTransactionStatus($transactionStatus, $fraudStatus);

        return [
            'reference' => $orderId,
            'status' => $status,
            'amount' => (float) ($payload['gross_amount'] ?? 0),
            'paid_at' => ! empty($payload['settlement_time']) ? Carbon::parse($payload['settlement_time']) : now(),
            'raw_payload' => $payload,
        ];
    }

    /**
     * Memetakan metode pembayaran SocialCare ke array enabled_payments resmi Midtrans Snap.
     *
     * @return list<string>
     */
    protected function mapEnabledPayments(string $paymentMethod): array
    {
        return match ($paymentMethod) {
            'qris' => ['other_qris', 'qris', 'gopay', 'shopeepay'],
            'bca_va' => ['bca_va'],
            'bni_va' => ['bni_va'],
            'bri_va' => ['bri_va'],
            'mandiri_va' => ['echannel'],
            'gopay' => ['gopay'],
            'shopeepay' => ['shopeepay'],
            default => [],
        };
    }

    /**
     * Menormalkan status transaksi Midtrans (termasuk status capture + fraud_status kartu kredit).
     */
    protected function normalizeTransactionStatus(string $transactionStatus, string $fraudStatus = 'accept'): string
    {
        if ($transactionStatus === 'capture') {
            return match ($fraudStatus) {
                'challenge' => 'pending',
                'accept', '' => 'paid',
                default => 'failed',
            };
        }

        if ($transactionStatus === 'settlement') {
            return 'paid';
        }

        if ($transactionStatus === 'expire') {
            return 'expired';
        }

        if (in_array($transactionStatus, ['deny', 'cancel'], true)) {
            return 'failed';
        }

        return 'pending';
    }
}
