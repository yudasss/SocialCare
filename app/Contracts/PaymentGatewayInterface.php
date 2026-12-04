<?php

namespace App\Contracts;

use App\Models\DonationPayment;

interface PaymentGatewayInterface
{
    /**
     * Memproses tagihan pembayaran donasi ke penyedia payment gateway.
     *
     * @param DonationPayment $payment
     * @param array<string, mixed> $options
     * @return array<string, mixed> Data respons gateway (reference, payment_url, qr_string, va_number, dll.)
     */
    public function charge(DonationPayment $payment, array $options = []): array;

    /**
     * Memeriksa status transaksi pembayaran secara realtime ke payment gateway.
     *
     * @param string $gatewayReference
     * @return array<string, mixed> ['status' => 'pending'|'paid'|'expired'|'failed', 'paid_at' => ..., 'payload' => ...]
     */
    public function checkStatus(string $gatewayReference): array;

    /**
     * Verifikasi keaslian signature webhook dari penyedia payment gateway.
     *
     * @param array<string, mixed> $payload
     * @param string $signature
     * @return bool
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool;

    /**
     * Menangani dan mengurai payload notifikasi webhook menjadi format standar SocialCare.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed> ['reference' => ..., 'status' => 'paid'|'expired'|'failed', 'paid_at' => ...]
     */
    public function handleWebhook(array $payload): array;
}

