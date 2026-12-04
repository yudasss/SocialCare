<?php

namespace App\Notifications;

use App\Models\AssistanceDistribution;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssistanceDistributedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AssistanceDistribution $distribution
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
        $app = $this->distribution->application;
        $beneficiaryName = $app?->beneficiary?->full_name ?? 'Penerima Bantuan';
        $channelLabels = [
            'cash' => 'Penyerahan Tunai',
            'bank_transfer' => 'Transfer Rekening Bank',
            'direct_goods' => 'Antar Langsung ke Rumah',
            'courier' => 'Ekspedisi / Kurir Logistik',
        ];

        $channelText = $channelLabels[$this->distribution->channel] ?? strtoupper($this->distribution->channel);

        $mail = (new MailMessage)
            ->subject("[SocialCare] Bantuan Sosial Anda Telah Disalurkan - {$this->distribution->distribution_code}")
            ->greeting("Yth. Bapak/Ibu {$beneficiaryName},")
            ->line("Alhamdulillah, bantuan sosial untuk pengajuan **{$app?->application_code}** telah berhasil disalurkan.")
            ->line("Kode Penyaluran: **{$this->distribution->distribution_code}**")
            ->line("Tanggal Penyerahan: **{$this->distribution->distribution_date?->format('d M Y')}**")
            ->line("Metode Penyaluran: **{$channelText}**");

        $fundsTotal = (float) $this->distribution->funds()->sum('amount');
        if ($fundsTotal > 0) {
            $mail->line("Dana Bantuan: **Rp " . number_format($fundsTotal, 0, ',', '.') . "**");
        }

        $itemsCount = $this->distribution->items()->count();
        if ($itemsCount > 0) {
            $itemsNames = $this->distribution->items()->pluck('item_name')->join(', ');
            $mail->line("Paket Barang: **{$itemsNames}**");
        }

        if ($this->distribution->notes) {
            $mail->line("Catatan Serah Terima: {$this->distribution->notes}");
        }

        $portalUrl = config('app.url') . "/beneficiary/applications/{$app?->id}/distributions";

        return $mail
            ->action('Lihat Bukti Serah Terima', $portalUrl)
            ->line('Terima kasih. Semoga bantuan yang diberikan bermanfaat bagi keluarga Anda.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'assistance_distributed',
            'distribution_id' => $this->distribution->id,
            'distribution_code' => $this->distribution->distribution_code,
            'application_code' => $this->distribution->application?->application_code,
            'channel' => $this->distribution->channel,
            'status' => $this->distribution->status,
            'distribution_date' => $this->distribution->distribution_date?->format('Y-m-d'),
            'message' => "Bantuan sosial ({$this->distribution->distribution_code}) telah berhasil disalurkan.",
            'created_at' => now()->toIso8601String(),
        ];
    }
}

