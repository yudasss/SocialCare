<?php

namespace App\Notifications;

use App\Models\AssistanceApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssistanceApplicationStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AssistanceApplication $application,
        public string $oldStatus,
        public string $newStatus,
        public ?string $notes = null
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
        $beneficiaryName = $this->application->beneficiary?->full_name ?? 'Penerima Bantuan';
        $typeName = $this->application->assistanceType?->name ?? 'Bantuan Sosial';
        $statusLabels = [
            'submitted' => 'Terkirim (Menunggu Verifikasi)',
            'in_review' => 'Sedang Ditinjau Tim Verifikator',
            'surveyed' => 'Survei Lapangan Telah Selesai',
            'approved' => 'Permohonan Bantuan DISETUJUI',
            'rejected' => 'Permohonan Bantuan DITOLAK',
            'distributed' => 'Penyaluran Telah Dijadwalkan',
            'completed' => 'Bantuan Telah Diserahkan & Selesai',
        ];

        $statusText = $statusLabels[$this->newStatus] ?? strtoupper($this->newStatus);

        $mail = (new MailMessage)
            ->subject("[SocialCare] Pembaruan Status Permohonan Bantuan - {$this->application->application_code}")
            ->greeting("Yth. Bapak/Ibu {$beneficiaryName},")
            ->line("Terdapat pembaruan status pada berkas permohonan bantuan sosial Anda.")
            ->line("Kode Pengajuan: **{$this->application->application_code}**")
            ->line("Jenis Bantuan: **{$typeName}**")
            ->line("Status Terkini: **{$statusText}**");

        if ($this->newStatus === 'approved' && $this->application->approved_amount) {
            $mail->line("Plafon Nominal Bantuan Disetujui: **Rp " . number_format((float) $this->application->approved_amount, 0, ',', '.') . "**");
        }

        if ($this->notes) {
            $label = $this->newStatus === 'rejected' ? 'Catatan / Alasan' : 'Catatan Petugas';
            $mail->line("{$label}: {$this->notes}");
        }

        $portalUrl = config('app.url') . '/beneficiary/applications';

        return $mail
            ->action('Lihat Detail di Portal', $portalUrl)
            ->line('Silakan login ke portal penerima bantuan untuk melihat informasi selengkapnya.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'assistance_status_updated',
            'application_id' => $this->application->id,
            'application_code' => $this->application->application_code,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'approved_amount' => $this->application->approved_amount !== null ? (float) $this->application->approved_amount : null,
            'notes' => $this->notes,
            'message' => "Status permohonan bantuan {$this->application->application_code} diperbarui menjadi {$this->newStatus}.",
            'created_at' => now()->toIso8601String(),
        ];
    }
}

