<?php

namespace App\Services\Payment\Drivers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\DonationPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SimulatorPaymentDriver implements PaymentGatewayInterface
{
    /**
     * @var array<string, mixed>
     */
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config ?: config('payment.simulator', []);
    }

    /**
     * Memproses tagihan pembayaran donasi realtime (Mode Simulator).
     */
    public function charge(DonationPayment $payment, array $options = []): array
    {
        $donation = $payment->donation;
        $method = $payment->payment_method;
        $amount = (float) $payment->total_amount;

        $reference = 'SIM-'.date('YmdHis').'-'.strtoupper(Str::random(6));
        $now = now();

        $channels = config('payment.channels', []);
        $channelConfig = $channels[$method] ?? [];
        $category = $channelConfig['category'] ?? 'qris';
        $expiryMinutes = $channelConfig['expiry_minutes'] ?? 15;
        $expiredAt = $now->copy()->addMinutes($expiryMinutes);

        $payload = [
            'gateway' => 'simulator',
            'reference' => $reference,
            'donation_code' => $donation?->donation_code,
            'amount' => $amount,
            'payment_method' => $method,
            'category' => $category,
            'created_at' => $now->toIso8601String(),
            'expired_at' => $expiredAt->toIso8601String(),
        ];

        // Format data respons spesifik berdasarkan kanal pembayaran
        switch ($category) {
            case 'qris':
                // Format EMVCo QRIS payload simulasi
                $qrString = "00020101021226670016ID.CO.SOCIALCARE.WWW011893600999".date('YmdHis')."520458125303360540".number_format($amount, 2, '', '')."5802ID5910SOCIALCARE6007JAKARTA62070703A016304".strtoupper(substr(md5($reference), 0, 4));
                $payload['qr_string'] = $qrString;
                $payload['qr_url'] = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=".urlencode($qrString);
                $payload['instructions'] = [
                    'Buka aplikasi m-Banking atau E-Wallet pilihan Anda (BCA Mobile, Livin Mandiri, BRImo, GoPay, OVO, ShopeePay, DANA).',
                    'Pilih menu Scan / Bayar QRIS pada aplikasi.',
                    'Arahkan kamera ke kode QR di layar atau unggah tangkapan layar kode QR.',
                    'Periksa nama penerima SocialCare dan nominal donasi Rp '.number_format($amount, 0, ',', '.'),
                    'Masukkan PIN Anda untuk menyelesaikan pembayaran donasi.',
                ];
                break;

            case 'virtual_account':
                $prefix = $channelConfig['va_prefix'] ?? '8808';
                $bankCode = strtoupper($channelConfig['bank_code'] ?? 'BANK');
                // Nomor VA 16 digit: prefix (4-5 digit) + 11-12 digit unik
                $uniqueNumber = str_pad((string) ($donation?->id ?? random_int(1000, 9999)), 6, '0', STR_PAD_LEFT);
                $phoneSuffix = substr(preg_replace('/\D/', '', $donation?->donor_phone ?? '081234567890'), -5);
                $vaNumber = $prefix.$uniqueNumber.$phoneSuffix;

                $payload['bank_code'] = $bankCode;
                $payload['va_number'] = $vaNumber;
                $payload['instructions'] = [
                    "Masuk ke m-Banking atau ATM {$bankCode}.",
                    "Pilih menu Transfer / Pembayaran > Virtual Account.",
                    "Masukkan nomor Virtual Account: {$vaNumber}.",
                    "Periksa rincian: SocialCare - {$donation?->donor_name} dengan total Rp ".number_format($amount, 0, ',', '.'),
                    "Konfirmasi dan masukkan PIN transaksi Anda.",
                ];
                break;

            case 'ewallet':
                $payload['ewallet_provider'] = strtoupper($method);
                $payload['deep_link'] = "{$method}://pay?ref={$reference}&amount={$amount}";
                $payload['checkout_url'] = url("/donations/simulate-checkout/{$reference}");
                $payload['instructions'] = [
                    "Buka aplikasi ".strtoupper($method)." pada ponsel Anda.",
                    "Tekan tombol 'Bayar via ".strtoupper($method)."' di bawah atau pindai kode QR yang tersedia.",
                    "Periksa kembali nominal donasi Anda sebesar Rp ".number_format($amount, 0, ',', '.'),
                    "Selesaikan pembayaran menggunakan saldo atau metode pembayaran terkait.",
                ];
                break;

            case 'manual_transfer':
            default:
                $payload['bank_accounts'] = [
                    ['bank' => 'Bank Central Asia (BCA)', 'account_number' => '8420-192-881', 'account_name' => 'Yayasan SocialCare Indonesia'],
                    ['bank' => 'Bank Mandiri', 'account_number' => '137-00-1928374-1', 'account_name' => 'Yayasan SocialCare Indonesia'],
                    ['bank' => 'Bank Syariah Indonesia (BSI)', 'account_number' => '718-293-8471', 'account_name' => 'Yayasan SocialCare Peduli'],
                ];
                $payload['unique_code'] = $payment->unique_code;
                $payload['instructions'] = [
                    "Transfer tepat hingga 3 digit terakhir: Rp ".number_format($amount, 0, ',', '.'),
                    "Gunakan salah satu rekening resmi yayasan di atas.",
                    "Sistem akan memverifikasi secara otomatis atau Anda dapat mengunggah bukti transfer pada form yang disediakan.",
                ];
                break;
        }

        // Simpan state awal transaksi di cache untuk simulator
        Cache::put("payment:simulator:{$reference}", [
            'status' => 'pending',
            'amount' => $amount,
            'payment_id' => $payment->id,
            'payload' => $payload,
        ], $expiredAt);

        // Update model pembayaran
        $payment->update([
            'payment_gateway' => 'simulator',
            'gateway_reference' => $reference,
            'gateway_payload' => $payload,
            'expired_at' => $expiredAt,
        ]);

        return $payload;
    }

    /**
     * Memeriksa status transaksi pembayaran simulator.
     */
    public function checkStatus(string $gatewayReference): array
    {
        $cached = Cache::get("payment:simulator:{$gatewayReference}");
        $payment = DonationPayment::where('gateway_reference', $gatewayReference)->first();

        if ($payment && $payment->payment_status === 'paid') {
            return [
                'status' => 'paid',
                'paid_at' => $payment->paid_at?->toIso8601String() ?? now()->toIso8601String(),
                'reference' => $gatewayReference,
                'amount' => (float) $payment->total_amount,
                'payload' => $payment->gateway_payload,
            ];
        }

        if ($payment && $payment->expired_at && now()->greaterThan($payment->expired_at)) {
            return [
                'status' => 'expired',
                'paid_at' => null,
                'reference' => $gatewayReference,
                'amount' => (float) $payment->total_amount,
                'payload' => $payment->gateway_payload,
            ];
        }

        $status = $cached['status'] ?? ($payment ? $payment->payment_status : 'pending');

        return [
            'status' => $status,
            'paid_at' => ($status === 'paid') ? ($cached['paid_at'] ?? now()->toIso8601String()) : null,
            'reference' => $gatewayReference,
            'amount' => (float) ($cached['amount'] ?? ($payment ? $payment->total_amount : 0)),
            'payload' => $cached['payload'] ?? ($payment ? $payment->gateway_payload : []),
        ];
    }

    /**
     * Verifikasi signature webhook (HMAC SHA256).
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        $secret = $this->config['secret_key'] ?? 'sc_sim_secret_key_2026';
        $reference = $payload['reference'] ?? '';
        $status = $payload['status'] ?? '';
        $amount = (string) ($payload['amount'] ?? '0');

        $expected = hash_hmac('sha256', "{$reference}|{$status}|{$amount}", $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Menghasilkan signature valid untuk pengetesan webhook simulator.
     */
    public function generateSignature(string $reference, string $status, float|int|string $amount): string
    {
        $secret = $this->config['secret_key'] ?? 'sc_sim_secret_key_2026';
        return hash_hmac('sha256', "{$reference}|{$status}|{$amount}", $secret);
    }

    /**
     * Mengurai payload webhook menjadi format terstandar.
     */
    public function handleWebhook(array $payload): array
    {
        return [
            'reference' => $payload['reference'] ?? null,
            'status' => $payload['status'] ?? 'pending',
            'amount' => (float) ($payload['amount'] ?? 0),
            'paid_at' => ! empty($payload['paid_at']) ? Carbon::parse($payload['paid_at']) : now(),
            'raw_payload' => $payload,
        ];
    }
}

