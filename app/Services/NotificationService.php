<?php

namespace App\Services;

use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\Donation;
use App\Models\User;
use App\Notifications\AssistanceApplicationStatusNotification;
use App\Notifications\AssistanceDistributedNotification;
use App\Notifications\DonationCreatedNotification;
use App\Notifications\DonationVerifiedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Notification;

class NotificationService extends BaseService
{
    /**
     * Mengirim notifikasi instruksi pembayaran donasi kepada donatur.
     */
    public function sendDonationCreated(Donation $donation): void
    {
        $notification = new DonationCreatedNotification($donation);

        if ($donation->user_id && $donation->user) {
            $donation->user->notify($notification);
        } elseif (! empty($donation->donor_email)) {
            Notification::route('mail', $donation->donor_email)->notify($notification);
        }
    }

    /**
     * Mengirim notifikasi kuitansi dan konfirmasi bahwa donasi telah diverifikasi.
     */
    public function sendDonationVerified(Donation $donation): void
    {
        $notification = new DonationVerifiedNotification($donation);

        if ($donation->user_id && $donation->user) {
            $donation->user->notify($notification);
        } elseif (! empty($donation->donor_email)) {
            Notification::route('mail', $donation->donor_email)->notify($notification);
        }
    }

    /**
     * Mengirim notifikasi pembaruan status permohonan bantuan kepada penerima manfaat.
     */
    public function sendApplicationStatusUpdated(
        AssistanceApplication $application,
        string $oldStatus,
        string $newStatus,
        ?string $notes = null
    ): void {
        $user = $application->beneficiary?->user;

        if ($user) {
            $user->notify(new AssistanceApplicationStatusNotification(
                $application,
                $oldStatus,
                $newStatus,
                $notes
            ));
        }
    }

    /**
     * Mengirim notifikasi bahwa bantuan sosial telah berhasil disalurkan.
     */
    public function sendAssistanceDistributed(AssistanceDistribution $distribution): void
    {
        $user = $distribution->application?->beneficiary?->user;

        if ($user) {
            $user->notify(new AssistanceDistributedNotification($distribution));
        }
    }

    /**
     * Menampilkan daftar riwayat notifikasi in-app untuk pengguna saat ini.
     */
    public function listUserNotifications(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $user->notifications()->latest()->paginate($perPage);
    }

    /**
     * Menandai satu notifikasi sebagai sudah dibaca (read).
     */
    public function markAsRead(User $user, string $notificationId): void
    {
        $notification = $user->notifications()->where('id', $notificationId)->first();

        if ($notification) {
            $notification->markAsRead();
        }
    }

    /**
     * Menandai seluruh notifikasi yang belum dibaca sebagai sudah dibaca.
     */
    public function markAllAsRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }

    /**
     * Menghitung total notifikasi yang belum dibaca (badge counter).
     */
    public function getUnreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }
}

