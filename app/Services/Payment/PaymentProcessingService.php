<?php

namespace App\Services\Payment;

use App\Exceptions\BusinessException;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\FinancialService;
use App\Services\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentProcessingService
{
    public function __construct(
        protected FinancialService $financialService,
        protected NotificationService $notificationService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Memproses pembayaran sukses secara realtime (Idempotent).
     */
    public function processSuccess(string $gatewayReference, ?Carbon $paidAt = null, ?array $rawPayload = null): DonationPayment
    {
        $payment = DonationPayment::with(['donation.program', 'donation.organization', 'donation.user'])
            ->where('gateway_reference', $gatewayReference)
            ->first();

        if (! $payment) {
            // Coba cari melalui donation_code jika referensi berbentuk kode donasi
            $payment = DonationPayment::whereHas('donation', function ($q) use ($gatewayReference) {
                $q->where('donation_code', $gatewayReference);
            })->first();
        }

        if (! $payment) {
            throw new BusinessException("Transaksi pembayaran dengan referensi [{$gatewayReference}] tidak ditemukan.");
        }

        // Idempotency: Jika pembayaran sudah berstatus paid, kembalikan tanpa menduplikasi pembukuan
        if ($payment->payment_status === 'paid' && $payment->donation?->status === 'verified') {
            Log::info("Payment [{$gatewayReference}] sudah pernah diproses sebelumnya (Idempotent).");
            return $payment;
        }

        $paidTimestamp = $paidAt ?: now();

        return DB::transaction(function () use ($payment, $paidTimestamp, $rawPayload) {
            $donation = $payment->donation;
            $organizationId = $donation->organization_id;
            $nominal = (float) $payment->nominal_amount;

            // 1. Update status pembayaran
            $currentPayload = $payment->gateway_payload ?: [];
            if ($rawPayload) {
                $currentPayload['webhook_received_at'] = now()->toIso8601String();
                $currentPayload['webhook_data'] = $rawPayload;
            }

            $payment->update([
                'payment_status' => 'paid',
                'paid_at' => $paidTimestamp,
                'gateway_payload' => $currentPayload,
            ]);

            // 2. Update status donasi menjadi verified (sah)
            $systemUser = User::where('organization_id', $organizationId)->first()
                ?? User::where('email', 'superadmin@socialcare.org')->first()
                ?? $donation->user;

            $donation->update([
                'status' => 'verified',
                'verified_at' => $paidTimestamp,
                'verified_by' => $systemUser?->id,
            ]);

            // 3. Tambah dana terkumpul pada program jika terikat
            if ($donation->donation_program_id) {
                DonationProgram::withoutGlobalScopes()
                    ->where('id', $donation->donation_program_id)
                    ->increment('collected_amount', $nominal);
            }

            // 4. Catat mutasi kas masuk ke Buku Besar Keuangan (FundTransaction) secara otomatis
            if ($systemUser) {
                try {
                    $this->financialService->recordTransaction(
                        $organizationId,
                        'credit_donation',
                        $nominal,
                        "Penerimaan donasi realtime {$donation->donation_code} via ".strtoupper($payment->payment_method),
                        $systemUser,
                        $donation->donation_program_id,
                        'Donation',
                        $donation->id,
                        $paidTimestamp->toDateString()
                    );
                } catch (\Throwable $e) {
                    Log::warning("Gagal mencatat mutasi kas otomatis untuk donasi {$donation->donation_code}: " . $e->getMessage());
                }
            }

            // 5. Invaliasi cache katalog publik
            Cache::forever('programs:version', ((int) Cache::get('programs:version', 1)) + 1);
            Cache::forever('transparency:version', ((int) Cache::get('transparency:version', 1)) + 1);
            if ($donation->program) {
                Cache::forget("program:public:slug:{$donation->program->slug}");
            }

            // 6. Kirim notifikasi bukti donasi ke donatur dan broadcast event realtime
            $loadedDonation = $donation->fresh(['program', 'organization', 'payment', 'verifiedByUser']);
            try {
                $this->notificationService->sendDonationVerified($loadedDonation);
                event(new \App\Events\DonationSettledEvent($loadedDonation));
            } catch (\Throwable $e) {
                Log::warning("Gagal mengirim notifikasi/event donasi terverifikasi {$donation->donation_code}: " . $e->getMessage());
            }

            // 7. Catat jejak audit aktivitas sistem
            if ($systemUser) {
                $this->auditLogService->log(
                    'payment_received',
                    "Pembayaran realtime donasi {$donation->donation_code} sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil diverifikasi via Payment Gateway ({$payment->payment_method}).",
                    $donation,
                    [
                        'payment_method' => $payment->payment_method,
                        'gateway_reference' => $payment->gateway_reference,
                        'total_amount' => $payment->total_amount,
                        'paid_at' => $paidTimestamp->toIso8601String(),
                    ],
                    $systemUser
                );
            }

            Log::info("Pembayaran donasi [{$donation->donation_code}] berhasil diverifikasi realtime.");

            return $payment->fresh(['donation.program', 'donation.organization']);
        });
    }

    /**
     * Memproses kedaluwarsa transaksi tagihan.
     */
    public function processExpired(string $gatewayReference): DonationPayment
    {
        $payment = DonationPayment::with('donation')
            ->where('gateway_reference', $gatewayReference)
            ->firstOrFail();

        if ($payment->payment_status === 'paid') {
            return $payment;
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'payment_status' => 'expired',
            ]);

            if ($payment->donation && $payment->donation->status === 'pending') {
                $payment->donation->update([
                    'status' => 'cancelled',
                    'donor_notes' => trim(($payment->donation->donor_notes ?? '')."\n[Dibatalkan: Batas waktu pembayaran habis]"),
                ]);
            }
        });

        return $payment->fresh('donation');
    }

    /**
     * Memproses kegagalan transaksi pembayaran.
     */
    public function processFailed(string $gatewayReference, string $reason = 'Pembayaran ditolak'): DonationPayment
    {
        $payment = DonationPayment::with('donation')
            ->where('gateway_reference', $gatewayReference)
            ->firstOrFail();

        if ($payment->payment_status === 'paid') {
            return $payment;
        }

        DB::transaction(function () use ($payment, $reason) {
            $payment->update([
                'payment_status' => 'failed',
            ]);

            if ($payment->donation && $payment->donation->status === 'pending') {
                $payment->donation->update([
                    'status' => 'rejected',
                    'donor_notes' => trim(($payment->donation->donor_notes ?? '')."\n[Gagal: {$reason}]"),
                ]);
            }
        });

        return $payment->fresh('donation');
    }
}

