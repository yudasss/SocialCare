<?php

namespace App\Notifications;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DonationCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Donation $donation
    ) {}

    /**
     * Kanal pengiriman notifikasi (email dan database jika user terdaftar).
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Jika notifiable adalah instance User di database, simpan juga ke database channel
        if (method_exists($notifiable, 'notifications')) {
            return ['mail', 'database'];
        }

        return ['mail'];
    }

    /**
     * Representasi notifikasi dalam format pesan email.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $donorName = $this->donation->is_anonymous ? 'Hamba Allah' : ($this->donation->donor_name ?? 'Donatur');
        $programTitle = $this->donation->program ? $this->donation->program->title : 'Donasi Umum SocialCare';
        $payment = $this->donation->payment;
        $totalAmount = $payment ? (float) $payment->total_amount : 0.00;
        $uniqueCode = $payment ? $payment->unique_code : 0;
        $paymentMethod = $payment ? strtoupper(str_replace('_', ' ', $payment->payment_method)) : 'TRANSFER BANK';

        $mail = (new MailMessage)
            ->subject("[SocialCare] Instruksi Pembayaran Donasi - {$this->donation->donation_code}")
            ->greeting("Halo, {$donorName}!")
            ->line("Terima kasih atas niat mulia Anda berdonasi untuk program: **{$programTitle}**.")
            ->line("Kode Donasi Anda: **{$this->donation->donation_code}**")
            ->line("Metode Pembayaran: **{$paymentMethod}**")
            ->line("Total Transfer Tepat: **Rp " . number_format($totalAmount, 0, ',', '.') . "** (termasuk kode unik: **{$uniqueCode}**)")
            ->line("Mohon transfer dengan nominal persis hingga 3 digit terakhir untuk memudahkan verifikasi otomatis oleh sistem.");

        if ($payment && $payment->expired_at) {
            $mail->line("Batas Waktu Pembayaran: **" . $payment->expired_at->format('d M Y H:i') . " WIB**.");
        }

        $frontendUrl = config('app.url') . "/donations/{$this->donation->donation_code}";

        return $mail
            ->action('Unggah Bukti Pembayaran', $frontendUrl)
            ->line('Jika Anda telah menyelesaikan transfer, silakan klik tombol di atas untuk mengunggah bukti transfer.');
    }

    /**
     * Representasi notifikasi yang disimpan ke tabel database notifications.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'donation_created',
            'donation_id' => $this->donation->id,
            'donation_code' => $this->donation->donation_code,
            'program_title' => $this->donation->program?->title,
            'total_amount' => $this->donation->payment ? (float) $this->donation->payment->total_amount : 0.00,
            'message' => "Instruksi pembayaran donasi untuk program {$this->donation->program?->title} telah diterbitkan.",
            'created_at' => now()->toIso8601String(),
        ];
    }
}

