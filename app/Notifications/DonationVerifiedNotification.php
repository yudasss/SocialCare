<?php

namespace App\Notifications;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DonationVerifiedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Donation $donation
    ) {}

    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'notifications')) {
            return ['mail', 'database'];
        }

        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $donorName = $this->donation->is_anonymous ? 'Hamba Allah' : ($this->donation->donor_name ?? 'Donatur');
        $programTitle = $this->donation->program ? $this->donation->program->title : 'Donasi Umum SocialCare';
        $nominal = $this->donation->payment ? (float) $this->donation->payment->nominal_amount : 0.00;
        $orgName = $this->donation->organization ? $this->donation->organization->name : 'SocialCare';

        $transparencyUrl = config('app.url') . ($this->donation->program ? "/transparency/programs/{$this->donation->program->slug}" : '/');

        return (new MailMessage)
            ->subject("[SocialCare] Kuitansi Donasi Terverifikasi - {$this->donation->donation_code}")
            ->greeting("Yth. {$donorName},")
            ->line("Alhamdulillah, pembayaran donasi Anda dengan kode **{$this->donation->donation_code}** telah berhasil diverifikasi secara resmi.")
            ->line("Program Donasi: **{$programTitle}**")
            ->line("Nominal Donasi Terverifikasi: **Rp " . number_format($nominal, 0, ',', '.') . "**")
            ->line("Organisasi Pengelola: **{$orgName}**")
            ->action('Pantau Penyaluran Program', $transparencyUrl)
            ->line('Seluruh penyaluran bantuan dapat Anda pantau secara transparan melalui tautan di atas.')
            ->line('Semoga kebaikan Anda dibalas dengan pahala yang berlipat ganda.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'donation_verified',
            'donation_id' => $this->donation->id,
            'donation_code' => $this->donation->donation_code,
            'program_title' => $this->donation->program?->title,
            'nominal_amount' => $this->donation->payment ? (float) $this->donation->payment->nominal_amount : 0.00,
            'verified_at' => $this->donation->verified_at?->toIso8601String(),
            'message' => "Donasi Anda sebesar Rp " . number_format($this->donation->payment ? (float) $this->donation->payment->nominal_amount : 0, 0, ',', '.') . " telah diverifikasi.",
            'created_at' => now()->toIso8601String(),
        ];
    }
}

