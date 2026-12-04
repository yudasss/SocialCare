<?php

namespace App\Livewire\Admin\Donation;

use App\Models\Donation;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\MoneyDonationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MoneyDonationTable extends Component
{
    use WithPagination;

    // Filter & Pencarian
    public string $search = '';
    public string $statusFilter = '';
    public string $paymentMethodFilter = '';
    public string $programFilter = '';
    public string $organizationFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Bukti Transfer
    public bool $showProofModal = false;
    public ?int $selectedDonationId = null;
    public ?string $selectedDonationCode = null;
    public ?string $selectedDonorName = null;
    public ?string $selectedDonorEmail = null;
    public ?string $selectedDonorPhone = null;
    public bool $selectedIsAnonymous = false;
    public ?string $selectedProgramTitle = null;
    public ?float $selectedNominal = null;
    public ?int $selectedUniqueCode = null;
    public ?float $selectedTotalAmount = null;
    public ?string $selectedPaymentMethod = null;
    public ?string $selectedProofUrl = null;
    public ?string $selectedStatus = null;
    public ?string $selectedCreatedAt = null;
    public ?string $selectedDonorNotes = null;

    // Modal Penolakan Donasi
    public bool $showRejectModal = false;
    public ?int $rejectDonationId = null;
    public ?string $rejectDonationCode = null;
    public string $rejectionReason = '';

    /**
     * Inisialisasi filter query URL saat komponen dimuat.
     */
    public function mount(): void
    {
        $this->search = (string) request()->query('search', '');
        $status = (string) request()->query('status', '');
        if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $this->statusFilter = $status;
        }
    }

    /**
     * Reset pagination when search query or filters change.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPaymentMethodFilter(): void
    {
        $this->resetPage();
    }

    public function updatingProgramFilter(): void
    {
        $this->resetPage();
    }

    public function updatingOrganizationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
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
     * Mengatur ulang seluruh filter pencarian ke nilai awal.
     */
    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'paymentMethodFilter',
            'programFilter',
            'organizationFilter',
            'dateFrom',
            'dateTo',
        ]);
        $this->resetPage();
    }

    /**
     * Membuka modal pratinjau bukti transfer pembayaran.
     */
    public function viewProof(int $donationId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $donation = Donation::withoutGlobalScopes()
            ->money()
            ->with(['program', 'payment', 'organization'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($donationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            return;
        }

        $payment = $donation->payment;

        $this->selectedDonationId = $donation->id;
        $this->selectedDonationCode = $donation->donation_code;
        $this->selectedDonorName = $donation->donor_name;
        $this->selectedDonorEmail = $donation->donor_email;
        $this->selectedDonorPhone = $donation->donor_phone;
        $this->selectedIsAnonymous = (bool) $donation->is_anonymous;
        $this->selectedProgramTitle = $donation->program?->title ?? 'Donasi Umum Lembaga';
        $this->selectedNominal = $payment ? (float) $payment->nominal_amount : 0.00;
        $this->selectedUniqueCode = $payment ? (int) $payment->unique_code : 0;
        $this->selectedTotalAmount = $payment ? (float) $payment->total_amount : 0.00;
        $this->selectedPaymentMethod = $payment?->payment_method ?? 'manual_bank_transfer';
        $this->selectedProofUrl = $payment?->payment_proof_url;
        $this->selectedStatus = $donation->status;
        $this->selectedCreatedAt = $donation->created_at?->format('d M Y, H:i') ?? '-';
        $this->selectedDonorNotes = $donation->donor_notes;

        $this->showProofModal = true;
    }

    /**
     * Menutup modal bukti transfer pembayaran.
     */
    public function closeProofModal(): void
    {
        $this->showProofModal = false;
        $this->selectedDonationId = null;
        $this->selectedDonationCode = null;
        $this->selectedProofUrl = null;
    }

    /**
     * Memverifikasi transaksi donasi uang masuk.
     */
    public function confirmVerify(int $donationId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('donations.verify')) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk memverifikasi transaksi donasi.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $donation = Donation::withoutGlobalScopes()
            ->money()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($donationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        if ($donation->status === 'verified') {
            $this->feedbackMessage = 'Transaksi donasi ini sudah diverifikasi sebelumnya.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        try {
            app(MoneyDonationService::class)->verifyDonation($donation, $user);

            $this->feedbackMessage = "Donasi {$donation->donation_code} berhasil diverifikasi dan dana program telah diperbarui.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            if ($this->showProofModal) {
                $this->closeProofModal();
            }
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal memverifikasi donasi: ' . $e->getMessage();
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
        }
    }

    /**
     * Membuka modal konfirmasi penolakan donasi.
     */
    public function openRejectModal(int $donationId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('donations.reject')) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk menolak transaksi donasi.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $donation = Donation::withoutGlobalScopes()
            ->money()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($donationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $this->rejectDonationId = $donation->id;
        $this->rejectDonationCode = $donation->donation_code;
        $this->rejectionReason = '';
        $this->showRejectModal = true;
    }

    /**
     * Menutup modal konfirmasi penolakan donasi.
     */
    public function closeRejectModal(): void
    {
        $this->showRejectModal = false;
        $this->rejectDonationId = null;
        $this->rejectDonationCode = null;
        $this->rejectionReason = '';
    }

    /**
     * Mengeksekusi penolakan donasi dengan alasan tertentu.
     */
    public function confirmReject(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('donations.reject')) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk menolak transaksi donasi.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan donasi wajib dicantumkan.',
            'rejectionReason.min' => 'Alasan penolakan minimal 3 karakter.',
            'rejectionReason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $donation = Donation::withoutGlobalScopes()
            ->money()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($this->rejectDonationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        try {
            app(MoneyDonationService::class)->rejectDonation($donation, $user, $this->rejectionReason);

            $this->feedbackMessage = "Donasi {$donation->donation_code} berhasil ditolak.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            $this->closeRejectModal();

            if ($this->showProofModal) {
                $this->closeProofModal();
            }
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal menolak donasi: ' . $e->getMessage();
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
        }
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        // Query dasar tenant untuk metrik
        $statsBase = Donation::withoutGlobalScopes()
            ->where('donations.type', 'money')
            ->when(! $isSuperAdmin, fn ($q) => $q->where('donations.organization_id', $user->organization_id));

        $stats = [
            'total_count' => (clone $statsBase)->count(),
            'pending_count' => (clone $statsBase)->where('donations.status', 'pending')->count(),
            'verified_amount' => (float) (clone $statsBase)
                ->where('donations.status', 'verified')
                ->join('donation_payments', 'donations.id', '=', 'donation_payments.donation_id')
                ->sum('donation_payments.nominal_amount'),
            'today_verified_amount' => (float) (clone $statsBase)
                ->where('donations.status', 'verified')
                ->whereDate('donations.verified_at', now()->toDateString())
                ->join('donation_payments', 'donations.id', '=', 'donation_payments.donation_id')
                ->sum('donation_payments.nominal_amount'),
        ];

        // Query tabel data donasi uang
        $query = Donation::withoutGlobalScopes()
            ->money()
            ->with(['program:id,title,slug', 'organization:id,name,slug', 'payment', 'verifiedByUser:id,name']);

        if (! $isSuperAdmin) {
            $query->where('donations.organization_id', $user->organization_id);
        } elseif ($this->organizationFilter) {
            $query->where('donations.organization_id', $this->organizationFilter);
        }

        if ($this->statusFilter) {
            $query->where('donations.status', $this->statusFilter);
        }

        if ($this->programFilter) {
            $query->where('donations.donation_program_id', $this->programFilter);
        }

        if ($this->paymentMethodFilter) {
            $query->whereHas('payment', fn ($pq) => $pq->where('payment_method', $this->paymentMethodFilter));
        }

        if ($this->dateFrom) {
            $query->whereDate('donations.created_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('donations.created_at', '<=', $this->dateTo);
        }

        if ($this->search) {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('donations.donation_code', 'like', "%{$search}%")
                    ->orWhere('donations.donor_name', 'like', "%{$search}%")
                    ->orWhere('donations.donor_email', 'like', "%{$search}%");
            });
        }

        // Pengurutan
        if ($this->sortField === 'nominal_amount') {
            $query->leftJoin('donation_payments', 'donations.id', '=', 'donation_payments.donation_id')
                ->select('donations.*')
                ->orderBy('donation_payments.nominal_amount', $this->sortDirection);
        } elseif (in_array($this->sortField, ['donation_code', 'created_at', 'status', 'donor_name'])) {
            $query->orderBy('donations.' . $this->sortField, $this->sortDirection);
        } else {
            $query->latest('donations.created_at');
        }

        $donations = $query->paginate($this->perPage);

        // Opsi Program Donasi untuk filter
        $programs = DonationProgram::withoutGlobalScopes()
            ->when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))
            ->orderBy('title')
            ->get(['id', 'title']);

        // Opsi Organisasi (khusus Super Admin)
        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.donation.money-donation-table', [
            'donations' => $donations,
            'stats' => $stats,
            'programs' => $programs,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }
}

