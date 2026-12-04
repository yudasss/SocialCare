<?php

namespace App\Livewire\Admin\Donation;

use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationProgram;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Services\GoodsDonationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class GoodsDonationTable extends Component
{
    use WithPagination;

    // Filter & Pencarian
    public string $search = '';
    public string $statusFilter = '';
    public string $deliveryMethodFilter = '';
    public string $categoryFilter = '';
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

    // Modal Detail & Verifikasi Penerimaan Barang di Gudang
    public bool $showDetailModal = false;
    public ?int $selectedDonationId = null;
    public ?string $selectedDonationCode = null;
    public ?string $selectedDonorName = null;
    public ?string $selectedDonorEmail = null;
    public ?string $selectedDonorPhone = null;
    public bool $selectedIsAnonymous = false;
    public ?string $selectedDeliveryMethod = null;
    public ?string $selectedCourierName = null;
    public ?string $selectedTrackingNumber = null;
    public ?string $selectedProgramTitle = null;
    public ?string $selectedStatus = null;
    public ?string $selectedCreatedAt = null;
    public ?string $selectedReceivedAt = null;
    public ?string $selectedVerifiedBy = null;
    public ?string $selectedDonorNotes = null;
    public array $selectedItems = [];

    // Modal Penolakan Donasi Barang
    public bool $showRejectModal = false;
    public ?int $rejectDonationId = null;
    public ?string $rejectDonationCode = null;
    public string $rejectionReason = '';

    // Modal Pembaruan Nomor Resi / Ekspedisi
    public bool $showDeliveryModal = false;
    public ?string $deliveryDonationCode = null;
    public string $deliveryMethod = 'courier';
    public string $courierName = '';
    public string $trackingNumber = '';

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
     * Reset pagination when filters change.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDeliveryMethodFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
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
     * Mengatur ulang seluruh filter pencarian.
     */
    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'deliveryMethodFilter',
            'categoryFilter',
            'programFilter',
            'organizationFilter',
            'dateFrom',
            'dateTo',
        ]);
        $this->resetPage();
    }

    /**
     * Membuka modal rincian donasi barang dan inventaris gudang.
     */
    public function viewDetails(int $donationId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $donation = Donation::withoutGlobalScopes()
            ->goods()
            ->with(['program', 'organization', 'items.category', 'verifiedByUser'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($donationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi barang tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            return;
        }

        $this->selectedDonationId = $donation->id;
        $this->selectedDonationCode = $donation->donation_code;
        $this->selectedDonorName = $donation->donor_name;
        $this->selectedDonorEmail = $donation->donor_email;
        $this->selectedDonorPhone = $donation->donor_phone;
        $this->selectedIsAnonymous = (bool) $donation->is_anonymous;
        $this->selectedDeliveryMethod = $donation->delivery_method;
        $this->selectedCourierName = $donation->courier_name;
        $this->selectedTrackingNumber = $donation->tracking_number;
        $this->selectedProgramTitle = $donation->program?->title ?? 'Donasi Logistik Umum';
        $this->selectedStatus = $donation->status;
        $this->selectedCreatedAt = $donation->created_at?->format('d M Y, H:i') ?? '-';
        $this->selectedReceivedAt = $donation->received_at?->format('d M Y, H:i') ?? '-';
        $this->selectedVerifiedBy = $donation->verifiedByUser?->name;
        $this->selectedDonorNotes = $donation->donor_notes;

        $this->selectedItems = $donation->items->map(function ($item) {
            return [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'category_name' => $item->category?->name ?? 'Umum',
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'condition' => $item->condition,
                'estimated_value' => (float) $item->estimated_value,
                'storage_location' => $item->storage_location ?? 'Gudang Utama',
                'status' => 'in_storage',
                'notes' => $item->notes ?? '',
            ];
        })->toArray();

        $this->showDetailModal = true;
    }

    /**
     * Menutup modal rincian donasi barang.
     */
    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedDonationId = null;
        $this->selectedDonationCode = null;
        $this->selectedItems = [];
    }

    /**
     * Mengonfirmasi penerimaan fisik donasi barang dan menempatkan ke lokasi rak gudang.
     */
    public function confirmReceive(int $donationId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canReceive = $user->can('donations.verify')
            || $user->hasRole('Petugas Sosial')
            || $user->hasRole('Admin Organisasi')
            || $user->isSuperAdmin();

        if (! $canReceive) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk mengonfirmasi penerimaan donasi barang.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $donation = Donation::withoutGlobalScopes()
            ->goods()
            ->with(['items'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($donationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi barang tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        if ($donation->status === 'verified') {
            $this->feedbackMessage = 'Transaksi donasi barang ini sudah diverifikasi sebelumnya.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        try {
            // Ambil data pembaruan lokasi gudang jika sedang dibuka di modal detail
            $itemsData = [];
            if ($this->selectedDonationId === $donationId && ! empty($this->selectedItems)) {
                $itemsData = array_map(function ($it) {
                    if (empty($it['status']) || $it['status'] === 'received') {
                        $it['status'] = 'in_storage';
                    }
                    return $it;
                }, $this->selectedItems);
            }

            app(GoodsDonationService::class)->receiveAndVerifyDonation($donation, $user, $itemsData);

            $this->feedbackMessage = "Donasi barang {$donation->donation_code} berhasil diverifikasi dan dicatat ke inventaris gudang.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            if ($this->showDetailModal) {
                $this->closeDetailModal();
            }
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal mengonfirmasi penerimaan: ' . $e->getMessage();
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
        }
    }

    /**
     * Membuka modal konfirmasi penolakan donasi barang.
     */
    public function openRejectModal(int $donationId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canReject = $user->can('donations.reject')
            || $user->hasRole('Admin Organisasi')
            || $user->hasRole('Verifikator Donasi')
            || $user->isSuperAdmin();

        if (! $canReject) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk menolak donasi barang.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $donation = Donation::withoutGlobalScopes()
            ->goods()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($donationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi barang tidak ditemukan atau berada di luar wewenang organisasi Anda.';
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
     * Menutup modal konfirmasi penolakan donasi barang.
     */
    public function closeRejectModal(): void
    {
        $this->showRejectModal = false;
        $this->rejectDonationId = null;
        $this->rejectDonationCode = null;
        $this->rejectionReason = '';
    }

    /**
     * Mengeksekusi penolakan donasi barang dengan alasan tertulis.
     */
    public function confirmReject(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canReject = $user->can('donations.reject')
            || $user->hasRole('Admin Organisasi')
            || $user->hasRole('Verifikator Donasi')
            || $user->isSuperAdmin();

        if (! $canReject) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk menolak donasi barang.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan donasi barang wajib dicantumkan.',
            'rejectionReason.min' => 'Alasan penolakan minimal 3 karakter.',
            'rejectionReason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $donation = Donation::withoutGlobalScopes()
            ->goods()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($this->rejectDonationId);

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi barang tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        try {
            app(GoodsDonationService::class)->rejectGoodsDonation($donation, $user, $this->rejectionReason);

            $this->feedbackMessage = "Donasi barang {$donation->donation_code} berhasil ditolak.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            $this->closeRejectModal();

            if ($this->showDetailModal) {
                $this->closeDetailModal();
            }
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal menolak donasi barang: ' . $e->getMessage();
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
        }
    }

    /**
     * Membuka modal pembaruan resi / kurir ekspedisi.
     */
    public function openDeliveryModal(string $donationCode): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $donation = Donation::withoutGlobalScopes()
            ->goods()
            ->where('donation_code', $donationCode)
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->first();

        if (! $donation) {
            $this->feedbackMessage = 'Transaksi donasi tidak ditemukan.';
            $this->feedbackType = 'error';
            return;
        }

        $this->deliveryDonationCode = $donation->donation_code;
        $this->deliveryMethod = $donation->delivery_method ?? 'courier';
        $this->courierName = $donation->courier_name ?? '';
        $this->trackingNumber = $donation->tracking_number ?? '';
        $this->showDeliveryModal = true;
    }

    /**
     * Menutup modal pembaruan resi / ekspedisi.
     */
    public function closeDeliveryModal(): void
    {
        $this->showDeliveryModal = false;
        $this->deliveryDonationCode = null;
        $this->courierName = '';
        $this->trackingNumber = '';
    }

    /**
     * Menyimpan pembaruan resi pengiriman donasi barang.
     */
    public function saveDeliveryInfo(): void
    {
        $this->validate([
            'deliveryMethod' => ['required', 'string', 'in:courier,dropoff,pickup'],
            'courierName' => ['nullable', 'string', 'max:50'],
            'trackingNumber' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            app(GoodsDonationService::class)->updateDeliveryInfo($this->deliveryDonationCode, [
                'delivery_method' => $this->deliveryMethod,
                'courier_name' => $this->courierName ?: null,
                'tracking_number' => $this->trackingNumber ?: null,
            ]);

            $this->feedbackMessage = "Informasi pengiriman donasi {$this->deliveryDonationCode} berhasil diperbarui.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            $this->closeDeliveryModal();
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal memperbarui pengiriman: ' . $e->getMessage();
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
        }
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        // Query dasar tenant untuk kalkulasi statistik
        $statsBase = Donation::withoutGlobalScopes()
            ->where('donations.type', 'goods')
            ->when(! $isSuperAdmin, fn ($q) => $q->where('donations.organization_id', $user->organization_id));

        $stats = [
            'total_count' => (clone $statsBase)->count(),
            'pending_count' => (clone $statsBase)->where('donations.status', 'pending')->count(),
            'in_storage_items' => (float) DonationItem::query()
                ->whereHas('donation', function ($dq) use ($user, $isSuperAdmin) {
                    $dq->where('type', 'goods')
                        ->where('status', 'verified');
                    if (! $isSuperAdmin) {
                        $dq->where('organization_id', $user->organization_id);
                    }
                })
                ->whereIn('status', ['received', 'in_storage'])
                ->sum('quantity'),
            'estimated_total_value' => (float) DonationItem::query()
                ->whereHas('donation', function ($dq) use ($user, $isSuperAdmin) {
                    $dq->where('type', 'goods')
                        ->where('status', 'verified');
                    if (! $isSuperAdmin) {
                        $dq->where('organization_id', $user->organization_id);
                    }
                })
                ->sum('estimated_value'),
        ];

        // Query tabel data donasi barang
        $query = Donation::withoutGlobalScopes()
            ->goods()
            ->with(['program:id,title,slug', 'organization:id,name,slug', 'items.category:id,name', 'user:id,name,email', 'verifiedByUser:id,name']);

        if (! $isSuperAdmin) {
            $query->where('donations.organization_id', $user->organization_id);
        } elseif ($this->organizationFilter) {
            $query->where('donations.organization_id', $this->organizationFilter);
        }

        if ($this->statusFilter) {
            $query->where('donations.status', $this->statusFilter);
        }

        if ($this->deliveryMethodFilter) {
            $query->where('donations.delivery_method', $this->deliveryMethodFilter);
        }

        if ($this->programFilter) {
            $query->where('donations.donation_program_id', $this->programFilter);
        }

        if ($this->categoryFilter) {
            $query->whereHas('items', fn ($iq) => $iq->where('item_category_id', $this->categoryFilter));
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
                    ->orWhere('donations.tracking_number', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', "%{$search}%"));
            });
        }

        // Pengurutan
        if (in_array($this->sortField, ['donation_code', 'created_at', 'status', 'donor_name', 'delivery_method'])) {
            $query->orderBy('donations.' . $this->sortField, $this->sortDirection);
        } else {
            $query->latest('donations.created_at');
        }

        $donations = $query->paginate($this->perPage);

        // Opsi Kategori Barang untuk filter
        $categories = ItemCategory::withoutGlobalScopes()
            ->when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        // Opsi Program Donasi untuk filter
        $programs = DonationProgram::withoutGlobalScopes()
            ->when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))
            ->orderBy('title')
            ->get(['id', 'title']);

        // Opsi Organisasi (khusus Super Admin)
        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.donation.goods-donation-table', [
            'donations' => $donations,
            'stats' => $stats,
            'categories' => $categories,
            'programs' => $programs,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }
}

