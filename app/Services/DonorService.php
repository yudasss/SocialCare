<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DonorService extends BaseService
{
    /**
     * Mengambil profil lengkap donatur beserta agregasi statistik donasinya.
     */
    public function getDonorProfile(User $user): array
    {
        $profile = $user->profile ?? $user->profile()->create([
            'is_anonymous_default' => false,
        ]);

        $verifiedDonationsQuery = Donation::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('status', 'verified');

        $totalDonationsCount = (clone $verifiedDonationsQuery)->count();

        $totalDonatedAmount = (float) DonationPayment::whereHas('donation', function ($q) use ($user) {
            $q->withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('status', 'verified');
        })->where('payment_status', 'paid')->sum('total_amount');

        $pendingDonationsCount = Donation::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();

        $campaignsSupportedCount = (clone $verifiedDonationsQuery)
            ->whereNotNull('donation_program_id')
            ->distinct('donation_program_id')
            ->count('donation_program_id');

        return [
            'user' => $user,
            'profile' => $profile,
            'statistics' => [
                'total_donations_count' => $totalDonationsCount,
                'total_donated_amount' => $totalDonatedAmount,
                'pending_donations_count' => $pendingDonationsCount,
                'campaigns_supported_count' => $campaignsSupportedCount,
            ],
        ];
    }

    /**
     * Memperbarui profil donatur dan kontak pribadi.
     */
    public function updateDonorProfile(User $user, array $data): UserProfile
    {
        if (isset($data['name'])) {
            $user->update(['name' => $data['name']]);
            unset($data['name']);
        }

        return $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            $data
        );
    }

    /**
     * Mengunggah berkas foto avatar donatur ke media storage publik.
     */
    public function uploadAvatar(User $user, UploadedFile $file): string
    {
        $profile = $user->profile;

        if ($profile && $profile->avatar_path && Storage::disk('public')->exists($profile->avatar_path)) {
            Storage::disk('public')->delete($profile->avatar_path);
        }

        $path = $file->store('avatars', 'public');

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            ['avatar_path' => $path]
        );

        return Storage::disk('public')->url($path);
    }

    /**
     * Mengambil riwayat donasi pengguna dengan filter status & tipe donasi.
     */
    public function getDonorHistory(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Donation::withoutGlobalScopes()
            ->with(['program:id,title,slug', 'organization:id,name,slug', 'payment'])
            ->where('user_id', $user->id);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $perPage = (int) ($filters['per_page'] ?? 10);

        return $query->latest()->paginate($perPage);
    }

    /**
     * Mengambil detail satu transaksi donasi milik pengguna berdasarkan kode donasi.
     */
    public function getDonationDetail(User $user, string $donationCode): Donation
    {
        return Donation::withoutGlobalScopes()
            ->with(['program', 'organization', 'payment'])
            ->where('user_id', $user->id)
            ->where('donation_code', $donationCode)
            ->firstOrFail();
    }

    /**
     * Melakukan pencarian dan daftar donatur bagi Admin Organisasi / Super Admin.
     */
    public function searchDonors(array $filters = [], ?int $organizationId = null): LengthAwarePaginator
    {
        $query = User::with('profile');

        if ($organizationId !== null) {
            // Admin Organisasi hanya melihat donatur yang berdonasi ke organisasinya
            $query->whereHas('donations', function ($q) use ($organizationId) {
                $q->withoutGlobalScopes()->where('organization_id', $organizationId);
            });
        } else {
            // Super Admin melihat semua pengguna yang memiliki role Donatur atau memiliki donasi
            $query->where(function ($q) {
                $q->role(RoleEnum::DONATUR->value)
                    ->orWhereHas('donations', fn ($dq) => $dq->withoutGlobalScopes());
            });
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profile', function ($pq) use ($search) {
                        $pq->where('phone_number', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        $paginator = $query->latest('id')->paginate($perPage);

        // Menghitung ringkasan donasi per donatur sesuai konteks organisasi
        $paginator->getCollection()->transform(function ($donor) use ($organizationId) {
            $donationsBase = Donation::withoutGlobalScopes()->where('user_id', $donor->id);

            if ($organizationId !== null) {
                $donationsBase->where('organization_id', $organizationId);
            }

            $donor->total_donations_count = (clone $donationsBase)->where('status', 'verified')->count();

            $donor->total_donated_amount = (float) DonationPayment::whereHas('donation', function ($q) use ($donor, $organizationId) {
                $q->withoutGlobalScopes()->where('user_id', $donor->id)->where('status', 'verified');
                if ($organizationId !== null) {
                    $q->where('organization_id', $organizationId);
                }
            })->where('payment_status', 'paid')->sum('total_amount');

            $donor->last_donation_date = (clone $donationsBase)->latest('created_at')->value('created_at');

            return $donor;
        });

        return $paginator;
    }

    /**
     * Mengambil detail profil donatur dan seluruh riwayat donasinya bagi admin.
     */
    public function getDonorDetailForAdmin(int $userId, ?int $organizationId = null): array
    {
        $donor = User::with('profile')->findOrFail($userId);

        $donationsQuery = Donation::withoutGlobalScopes()
            ->with(['program:id,title,slug', 'organization:id,name,slug', 'payment'])
            ->where('user_id', $donor->id);

        if ($organizationId !== null) {
            $donationsQuery->where('organization_id', $organizationId);
        }

        $donations = (clone $donationsQuery)->latest()->take(20)->get();

        $verifiedCount = (clone $donationsQuery)->where('status', 'verified')->count();
        $totalAmount = (float) DonationPayment::whereHas('donation', function ($q) use ($donor, $organizationId) {
            $q->withoutGlobalScopes()->where('user_id', $donor->id)->where('status', 'verified');
            if ($organizationId !== null) {
                $q->where('organization_id', $organizationId);
            }
        })->where('payment_status', 'paid')->sum('total_amount');

        return [
            'donor' => $donor,
            'summary' => [
                'total_verified_donations' => $verifiedCount,
                'total_donated_amount' => $totalAmount,
            ],
            'recent_donations' => $donations,
        ];
    }
}

