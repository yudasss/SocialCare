<?php

namespace App\Livewire\Admin\Donor;

use App\Enums\RoleEnum;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\Organization;
use App\Models\User;
use App\Services\DonorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class DonorTable extends Component
{
    use WithPagination;

    // Filter & Pencarian
    public string $search = '';
    public string $anonymousFilter = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Detail Donatur & Riwayat Kontribusi
    public bool $showDetailModal = false;
    public ?int $selectedDonorId = null;
    public ?string $selectedDonorName = null;
    public ?string $selectedDonorEmail = null;
    public ?string $selectedDonorPhone = null;
    public ?string $selectedDonorGender = null;
    public ?string $selectedDonorCity = null;
    public ?string $selectedDonorProvince = null;
    public ?string $selectedDonorAddress = null;
    public ?string $selectedDonorBio = null;
    public bool $selectedIsAnonymousDefault = false;
    public int $selectedTotalVerifiedDonations = 0;
    public float $selectedTotalDonatedAmount = 0.00;
    public array $selectedRecentDonations = [];
    public ?string $selectedRegisteredAt = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingAnonymousFilter(): void
    {
        $this->resetPage();
    }

    public function updatingOrganizationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * Mengatur pengurutan kolom tabel.
     */
    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    /**
     * Mengatur ulang seluruh filter.
     */
    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'anonymousFilter',
            'organizationFilter',
        ]);
        $this->resetPage();
    }

    /**
     * Membuka modal profil detail dan riwayat donasi donatur.
     */
    public function viewDonor(int $donorId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $orgId = $user->isSuperAdmin() ? null : $user->organization_id;

        // Anti-IDOR: Jika bukan super admin, pastikan donatur terkait pernah berdonasi ke organisasinya
        if (! $user->isSuperAdmin()) {
            $hasDonated = Donation::withoutGlobalScopes()
                ->where('user_id', $donorId)
                ->where('organization_id', $user->organization_id)
                ->exists();

            if (! $hasDonated) {
                $this->feedbackMessage = 'Data donatur tidak ditemukan pada organisasi Anda.';
                $this->feedbackType = 'error';
                return;
            }
        }

        try {
            $result = app(DonorService::class)->getDonorDetailForAdmin($donorId, $orgId);
            $donor = $result['donor'];
            $profile = $donor->profile;

            $this->selectedDonorId = $donor->id;
            $this->selectedDonorName = $donor->name;
            $this->selectedDonorEmail = $donor->email;
            $this->selectedDonorPhone = $profile?->phone_number;
            $this->selectedDonorGender = $profile?->gender;
            $this->selectedDonorCity = $profile?->city;
            $this->selectedDonorProvince = $profile?->province;
            $this->selectedDonorAddress = $profile?->address;
            $this->selectedDonorBio = $profile?->bio;
            $this->selectedIsAnonymousDefault = (bool) ($profile?->is_anonymous_default ?? false);
            $this->selectedTotalVerifiedDonations = $result['summary']['total_verified_donations'] ?? 0;
            $this->selectedTotalDonatedAmount = (float) ($result['summary']['total_donated_amount'] ?? 0.00);
            $this->selectedRegisteredAt = $donor->created_at?->format('d M Y, H:i') ?? '-';

            $this->selectedRecentDonations = $result['recent_donations']->map(function ($donation) {
                return [
                    'id' => $donation->id,
                    'donation_code' => $donation->donation_code,
                    'type' => $donation->type,
                    'program_title' => $donation->program?->title ?? 'Donasi Umum Lembaga',
                    'nominal_amount' => $donation->payment ? (float) $donation->payment->nominal_amount : 0.00,
                    'status' => $donation->status,
                    'created_at' => $donation->created_at?->format('d M Y, H:i') ?? '-',
                ];
            })->toArray();

            $this->showDetailModal = true;
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal memuat profil donatur: ' . $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    /**
     * Menutup modal detail donatur.
     */
    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedDonorId = null;
        $this->selectedRecentDonations = [];
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        $query = User::with('profile');

        if (! $isSuperAdmin) {
            // Admin Organisasi hanya melihat donatur yang berdonasi ke organisasinya
            $query->whereHas('donations', function ($q) use ($user) {
                $q->withoutGlobalScopes()->where('organization_id', $user->organization_id);
            });
        } else {
            // Super Admin dapat menyaring per organisasi atau melihat seluruh donatur
            if ($this->organizationFilter) {
                $orgFilter = (int) $this->organizationFilter;
                $query->whereHas('donations', function ($q) use ($orgFilter) {
                    $q->withoutGlobalScopes()->where('organization_id', $orgFilter);
                });
            } else {
                $query->where(function ($q) {
                    $q->role(RoleEnum::DONATUR->value)
                        ->orWhereHas('donations', fn ($dq) => $dq->withoutGlobalScopes());
                });
            }
        }

        // Metrik Ringkasan Real-Time
        $statsDonorsQuery = clone $query;
        $totalDonorsCount = $statsDonorsQuery->count();

        $activeOrgId = ! $isSuperAdmin ? $user->organization_id : ($this->organizationFilter ? (int) $this->organizationFilter : null);

        $activeDonorsCount = (clone $query)->whereHas('donations', function ($q) use ($activeOrgId) {
            $q->withoutGlobalScopes()->where('status', 'verified');
            if ($activeOrgId !== null) {
                $q->where('organization_id', $activeOrgId);
            }
        })->count();

        $totalDonatedAmount = (float) DonationPayment::whereHas('donation', function ($dq) use ($activeOrgId) {
            $dq->withoutGlobalScopes()->where('status', 'verified')->whereNotNull('user_id');
            if ($activeOrgId !== null) {
                $dq->where('organization_id', $activeOrgId);
            }
        })->where('payment_status', 'paid')->sum('total_amount');

        $avgPerDonor = $activeDonorsCount > 0 ? ($totalDonatedAmount / $activeDonorsCount) : 0.00;

        $stats = [
            'total_donors' => $totalDonorsCount,
            'active_donors' => $activeDonorsCount,
            'total_donated_amount' => $totalDonatedAmount,
            'avg_per_donor' => $avgPerDonor,
        ];

        // Filter Pencarian
        if ($this->search) {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profile', function ($pq) use ($search) {
                        $pq->where('phone_number', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%");
                    });
            });
        }

        // Filter Preferensi Anonim
        if ($this->anonymousFilter === 'anonymous_default') {
            $query->whereHas('profile', fn ($pq) => $pq->where('is_anonymous_default', true));
        } elseif ($this->anonymousFilter === 'public') {
            $query->where(function ($q) {
                $q->whereDoesntHave('profile')
                    ->orWhereHas('profile', fn ($pq) => $pq->where('is_anonymous_default', false));
            });
        }

        // Pengurutan
        if (in_array($this->sortField, ['name', 'email', 'created_at'])) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->latest('id');
        }

        $donors = $query->paginate($this->perPage);

        // Agregasi ringkasan donasi per baris donatur
        $donors->getCollection()->transform(function ($donor) use ($activeOrgId) {
            $donationsBase = Donation::withoutGlobalScopes()->where('user_id', $donor->id);

            if ($activeOrgId !== null) {
                $donationsBase->where('organization_id', $activeOrgId);
            }

            $donor->total_donations_count = (clone $donationsBase)->where('status', 'verified')->count();

            $donor->total_donated_amount = (float) DonationPayment::whereHas('donation', function ($q) use ($donor, $activeOrgId) {
                $q->withoutGlobalScopes()->where('user_id', $donor->id)->where('status', 'verified');
                if ($activeOrgId !== null) {
                    $q->where('organization_id', $activeOrgId);
                }
            })->where('payment_status', 'paid')->sum('total_amount');

            $donor->last_donation_date = (clone $donationsBase)->latest('created_at')->value('created_at');

            return $donor;
        });

        // Opsi Organisasi (khusus Super Admin)
        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.donor.donor-table', [
            'donors' => $donors,
            'stats' => $stats,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }
}

