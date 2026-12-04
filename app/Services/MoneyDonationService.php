<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MoneyDonationService extends BaseService
{
    /**
     * Menginisiasi transaksi donasi uang baru (mendukung donatur terdaftar maupun tamu/anonim).
     */
    public function initiateDonation(array $data, ?User $user = null): Donation
    {
        $organization = Organization::findOrFail($data['organization_id']);

        if (! $organization->isActive()) {
            throw new BusinessException('Organisasi penerima donasi saat ini sedang tidak aktif.');
        }

        $program = null;
        if (! empty($data['donation_program_id'])) {
            $program = DonationProgram::withoutGlobalScopes()->findOrFail($data['donation_program_id']);

            if ((int) $program->organization_id !== (int) $organization->id) {
                throw new BusinessException('Program donasi yang dipilih bukan milik organisasi tujuan.');
            }

            if ($program->status !== 'active' || ! $program->is_published) {
                throw new BusinessException('Program donasi yang dipilih sedang tidak aktif atau belum dipublikasikan.');
            }

            if ($program->is_expired) {
                throw new BusinessException('Masa penggalangan dana untuk program donasi ini telah berakhir.');
            }
        }

        // Tentukan data donatur (prioritas: input request -> profil pengguna login -> guest)
        $userId = $user?->id;
        $donorName = $data['donor_name'] ?? $user?->name ?? 'Hamba Allah';
        $donorEmail = $data['donor_email'] ?? $user?->email;
        $donorPhone = $data['donor_phone'] ?? $user?->profile?->phone_number;
        $isAnonymous = isset($data['is_anonymous'])
            ? (bool) $data['is_anonymous']
            : (bool) ($user?->profile?->is_anonymous_default ?? false);

        $paymentMethod = $data['payment_method'];
        $nominalAmount = (float) $data['nominal_amount'];

        // Menghasilkan 3 digit kode unik transfer jika metode transfer manual
        $uniqueCode = ($paymentMethod === 'manual_bank_transfer') ? random_int(100, 999) : 0;
        $totalAmount = $nominalAmount + $uniqueCode;

        // Menghasilkan kode donasi unik yang terbaca: DON-YYYYMMDD-XXXXXX
        do {
            $donationCode = 'DON-'.date('Ymd').'-'.strtoupper(Str::random(6));
        } while (Donation::withoutGlobalScopes()->where('donation_code', $donationCode)->exists());

        $expiredAt = now()->addHours(24);

        return DB::transaction(function () use (
            $organization,
            $program,
            $userId,
            $donationCode,
            $donorName,
            $donorEmail,
            $donorPhone,
            $isAnonymous,
            $data,
            $paymentMethod,
            $nominalAmount,
            $uniqueCode,
            $totalAmount,
            $expiredAt
        ) {
            $donation = Donation::create([
                'organization_id' => $organization->id,
                'donation_program_id' => $program?->id,
                'user_id' => $userId,
                'donation_code' => $donationCode,
                'type' => 'money',
                'donor_name' => $donorName,
                'donor_email' => $donorEmail,
                'donor_phone' => $donorPhone,
                'is_anonymous' => $isAnonymous,
                'status' => 'pending',
                'donor_notes' => $data['donor_notes'] ?? null,
            ]);

            $payment = DonationPayment::create([
                'donation_id' => $donation->id,
                'payment_method' => $paymentMethod,
                'nominal_amount' => $nominalAmount,
                'unique_code' => $uniqueCode,
                'total_amount' => $totalAmount,
                'payment_status' => 'pending',
                'expired_at' => $expiredAt,
            ]);

            // Proses pembuatan tagihan realtime pada payment gateway (lewati jika transfer manual rekening yayasan)
            if ($paymentMethod !== 'manual_bank_transfer') {
                try {
                    app(\App\Services\Payment\PaymentGatewayManager::class)->charge($payment);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Gagal inisiasi payment gateway: " . $e->getMessage());
                }
            }

            $loaded = $donation->load(['program', 'organization', 'payment']);

            // Kirim notifikasi instruksi pembayaran donasi via email / database
            app(NotificationService::class)->sendDonationCreated($loaded);

            return $loaded;
        });
    }

    /**
     * Mengambil detail donasi berdasarkan kode donasi publik.
     */
    public function getDonationByCode(string $code): Donation
    {
        return Donation::withoutGlobalScopes()
            ->with(['program:id,title,slug', 'organization:id,name,slug,settings', 'payment'])
            ->where('donation_code', $code)
            ->firstOrFail();
    }

    /**
     * Mengunggah berkas bukti transfer pembayaran donasi.
     */
    public function uploadPaymentProof(string $code, UploadedFile $file): Donation
    {
        $donation = Donation::withoutGlobalScopes()
            ->with('payment')
            ->where('donation_code', $code)
            ->firstOrFail();

        if ($donation->status !== 'pending') {
            throw new BusinessException('Bukti pembayaran hanya dapat diunggah untuk donasi yang berstatus pending.');
        }

        $payment = $donation->payment;
        if (! $payment) {
            throw new BusinessException('Data pembayaran untuk transaksi donasi ini tidak ditemukan.');
        }

        if ($payment->payment_proof_path && Storage::disk('public')->exists($payment->payment_proof_path)) {
            Storage::disk('public')->delete($payment->payment_proof_path);
        }

        $path = $file->store('payment_proofs', 'public');

        $payment->update([
            'payment_proof_path' => $path,
        ]);

        return $donation->fresh(['program', 'organization', 'payment']);
    }

    /**
     * Memverifikasi transaksi donasi uang masuk dan memperbarui progress program.
     */
    public function verifyDonation(Donation $donation, User $adminUser): Donation
    {
        if ($donation->status === 'verified') {
            throw new BusinessException('Transaksi donasi ini sudah diverifikasi sebelumnya.');
        }

        if ($donation->type !== 'money') {
            throw new BusinessException('Hanya donasi berjenis uang yang dapat diverifikasi pada alur ini.');
        }

        // Pemisahan Wewenang Verifikator Donasi:
        // Transaksi gateway realtime (QRIS, VA, E-Wallet) diselesaikan otomatis oleh webhook payment gateway.
        // Verifikator manusia hanya memverifikasi transfer manual (manual_bank_transfer).
        $payment = $donation->payment;
        if ($payment && $payment->payment_method && $payment->payment_method !== 'manual_bank_transfer' && $payment->payment_gateway !== 'manual') {
            throw new BusinessException('Pemisahan Verifikasi: Transaksi ini menggunakan Payment Gateway Realtime (' . strtoupper(str_replace('_', ' ', (string) $payment->payment_method)) . '). Konfirmasi pembayaran dilakukan otomatis oleh webhook gateway dan tidak diverifikasi secara manual.');
        }

        return DB::transaction(function () use ($donation, $adminUser) {
            $donation->update([
                'status' => 'verified',
                'verified_by' => $adminUser->id,
                'verified_at' => now(),
            ]);

            $payment = $donation->payment;
            if ($payment) {
                $payment->update([
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                ]);
            }

            // Jika donasi terikat ke program tertentu, tambahkan dana terkumpul
            if ($donation->donation_program_id) {
                DonationProgram::withoutGlobalScopes()
                    ->where('id', $donation->donation_program_id)
                    ->increment('collected_amount', $payment ? $payment->nominal_amount : 0);
            }

            // Invaliasi cache katalog program dan transparansi publik
            Cache::forever('programs:version', ((int) Cache::get('programs:version', 1)) + 1);
            Cache::forever('transparency:version', ((int) Cache::get('transparency:version', 1)) + 1);
            if ($donation->program) {
                Cache::forget("program:public:slug:{$donation->program->slug}");
            }

            $verified = $donation->fresh(['program', 'organization', 'payment', 'verifiedByUser']);

            // Kirim notifikasi kuitansi dan konfirmasi donasi terverifikasi serta broadcast event
            app(NotificationService::class)->sendDonationVerified($verified);
            event(new \App\Events\DonationSettledEvent($verified));

            // Rekam jejak audit aktivitas verifikasi donasi
            $nominal = $payment ? (float) $payment->nominal_amount : 0.00;
            app(AuditLogService::class)->log(
                'verify',
                "Verifikasi transaksi donasi uang {$donation->donation_code} sebesar Rp " . number_format($nominal, 0, ',', '.'),
                $donation,
                ['nominal' => $nominal, 'donor' => $donation->donor_name],
                $adminUser
            );

            return $verified;
        });
    }

    /**
     * Menolak transaksi donasi uang (misal bukti transfer palsu atau kedaluwarsa).
     */
    public function rejectDonation(Donation $donation, User $adminUser, ?string $reason = null): Donation
    {
        if ($donation->status !== 'pending') {
            throw new BusinessException('Hanya transaksi donasi berstatus pending yang dapat ditolak.');
        }

        return DB::transaction(function () use ($donation, $adminUser, $reason) {
            $notes = $donation->donor_notes;
            if ($reason) {
                $notes = trim($notes."\n[Alasan Penolakan: {$reason}]");
            }

            $donation->update([
                'status' => 'rejected',
                'verified_by' => $adminUser->id,
                'verified_at' => now(),
                'donor_notes' => $notes,
            ]);

            $payment = $donation->payment;
            if ($payment) {
                $payment->update([
                    'payment_status' => 'failed',
                ]);
            }

            $rejected = $donation->fresh(['program', 'organization', 'payment', 'verifiedByUser']);

            // Rekam jejak audit aktivitas penolakan donasi
            app(AuditLogService::class)->log(
                'reject',
                "Penolakan transaksi donasi uang {$donation->donation_code}" . ($reason ? ". Alasan: {$reason}" : ''),
                $donation,
                ['reason' => $reason],
                $adminUser
            );

            return $rejected;
        });
    }

    /**
     * Mengambil daftar seluruh donasi uang masuk bagi admin (terisolasi per tenant).
     */
    public function listMoneyDonations(array $filters = [], ?int $organizationId = null): LengthAwarePaginator
    {
        $query = Donation::withoutGlobalScopes()
            ->money()
            ->with(['program:id,title,slug', 'organization:id,name,slug', 'payment', 'user:id,name,email']);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['payment_status'])) {
            $paymentStatus = $filters['payment_status'];
            $query->whereHas('payment', fn ($pq) => $pq->where('payment_status', $paymentStatus));
        }

        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', $filters['donation_program_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('donation_code', 'like', "%{$search}%")
                    ->orWhere('donor_name', 'like', "%{$search}%")
                    ->orWhere('donor_email', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->latest()->paginate($perPage);
    }
}

