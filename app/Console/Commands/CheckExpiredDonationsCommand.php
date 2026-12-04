<?php

namespace App\Console\Commands;

use App\Models\DonationPayment;
use App\Services\Payment\PaymentProcessingService;
use Illuminate\Console\Command;

class CheckExpiredDonationsCommand extends Command
{
    /**
     * Nama dan signature perintah artisan.
     *
     * @var string
     */
    protected $signature = 'payments:check-expired';

    /**
     * Deskripsi perintah artisan.
     *
     * @var string
     */
    protected $description = 'Memeriksa dan menandai tagihan donasi yang telah melewati batas waktu kedaluwarsa.';

    /**
     * Eksekusi perintah artisan.
     */
    public function handle(PaymentProcessingService $processingService): int
    {
        $this->info('Memeriksa tagihan donasi yang kedaluwarsa...');

        $expiredPayments = DonationPayment::where('payment_status', 'pending')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', now())
            ->get();

        $count = $expiredPayments->count();

        if ($count === 0) {
            $this->info('Tidak ada tagihan donasi yang kedaluwarsa.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        foreach ($expiredPayments as $payment) {
            $ref = $payment->gateway_reference ?: (string) $payment->donation_id;
            try {
                $processingService->processExpired($ref);
            } catch (\Throwable $e) {
                $this->error("Gagal memproses kedaluwarsa payment #{$payment->id}: " . $e->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Berhasil memperbarui {$count} transaksi donasi menjadi kedaluwarsa.");

        return self::SUCCESS;
    }
}

