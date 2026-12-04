<?php

namespace App\Livewire\Admin\Beneficiary;

use App\Models\Beneficiary;
use App\Models\Organization;
use App\Models\User;
use App\Services\BeneficiaryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class BeneficiaryTable extends Component
{
    use WithPagination;

    // Filter & Pencarian
    public string $search = '';
    public string $statusFilter = '';
    public string $genderFilter = '';
    public string $housingFilter = '';
    public string $assignedFilter = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Penugasan Petugas Sosial
    public bool $showAssignModal = false;
    public ?int $assignBeneficiaryId = null;
    public ?string $assignBeneficiaryName = null;
    public ?int $selectedWorkerId = null;

    // Modal Pembaruan Status Kelayakan
    public bool $showStatusModal = false;
    public ?int $statusBeneficiaryId = null;
    public ?string $statusBeneficiaryName = null;
    public string $newStatus = 'verified';

    // Modal Pratinjau Cepat Mustahik
    public bool $showQuickViewModal = false;
    public ?int $quickBeneficiaryId = null;
    public ?string $quickNik = null;
    public ?string $quickFamilyCardNumber = null;
    public ?string $quickFullName = null;
    public ?string $quickGender = null;
    public ?int $quickAge = null;
    public ?string $quickBirthDate = null;
    public ?string $quickPhoneNumber = null;
    public ?string $quickAddress = null;
    public ?string $quickOccupation = null;
    public ?float $quickMonthlyIncome = null;
    public ?int $quickDependentsCount = null;
    public ?string $quickHousingStatus = null;
    public ?string $quickStatus = null;
    public ?string $quickAssignedWorker = null;
    public array $quickFamilies = [];
    public array $quickDocuments = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingGenderFilter(): void
    {
        $this->resetPage();
    }

    public function updatingHousingFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAssignedFilter(): void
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
     * Mengatur pengurutan kolom.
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
            'statusFilter',
            'genderFilter',
            'housingFilter',
            'assignedFilter',
            'organizationFilter',
        ]);
        $this->resetPage();
    }

    /**
     * Membuka modal penugasan petugas sosial lapangan.
     */
    public function openAssignModal(int $beneficiaryId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canAssign = $user->can('beneficiaries.update')
            || $user->hasRole('Admin Organisasi')
            || $user->isSuperAdmin();

        if (! $canAssign) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk menugaskan petugas sosial.';
            $this->feedbackType = 'error';
            return;
        }

        $beneficiary = Beneficiary::withoutGlobalScopes()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($beneficiaryId);

        if (! $beneficiary) {
            $this->feedbackMessage = 'Data penerima bantuan tidak ditemukan pada organisasi Anda.';
            $this->feedbackType = 'error';
            return;
        }

        $this->assignBeneficiaryId = $beneficiary->id;
        $this->assignBeneficiaryName = $beneficiary->full_name;
        $this->selectedWorkerId = $beneficiary->assigned_to;
        $this->showAssignModal = true;
    }

    /**
     * Menutup modal penugasan petugas.
     */
    public function closeAssignModal(): void
    {
        $this->showAssignModal = false;
        $this->assignBeneficiaryId = null;
        $this->selectedWorkerId = null;
    }

    /**
     * Menyimpan penugasan petugas sosial.
     */
    public function saveAssignWorker(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->validate([
            'selectedWorkerId' => ['required', 'integer', 'exists:users,id'],
        ], [
            'selectedWorkerId.required' => 'Pilih salah satu petugas sosial yang ditugaskan.',
        ]);

        $beneficiary = Beneficiary::withoutGlobalScopes()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($this->assignBeneficiaryId);

        if (! $beneficiary) {
            $this->feedbackMessage = 'Data penerima bantuan tidak ditemukan.';
            $this->feedbackType = 'error';
            return;
        }

        try {
            app(BeneficiaryService::class)->assignWorker($beneficiary, (int) $this->selectedWorkerId);

            $this->feedbackMessage = "Petugas sosial pendamping untuk {$beneficiary->full_name} berhasil ditugaskan.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            $this->closeAssignModal();
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal menugaskan petugas: ' . $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    /**
     * Membuka modal perubahan status kelayakan / blacklist.
     */
    public function openStatusModal(int $beneficiaryId, string $status = 'verified'): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canUpdate = $user->can('beneficiaries.verify')
            || $user->can('beneficiaries.approve')
            || $user->hasRole('Admin Organisasi')
            || $user->isSuperAdmin();

        if (! $canUpdate) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk memperbarui status penerima bantuan.';
            $this->feedbackType = 'error';
            return;
        }

        $beneficiary = Beneficiary::withoutGlobalScopes()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($beneficiaryId);

        if (! $beneficiary) {
            $this->feedbackMessage = 'Data penerima bantuan tidak ditemukan.';
            $this->feedbackType = 'error';
            return;
        }

        $this->statusBeneficiaryId = $beneficiary->id;
        $this->statusBeneficiaryName = $beneficiary->full_name;
        $this->newStatus = $status;
        $this->showStatusModal = true;
    }

    /**
     * Menutup modal status kelayakan.
     */
    public function closeStatusModal(): void
    {
        $this->showStatusModal = false;
        $this->statusBeneficiaryId = null;
    }

    /**
     * Menyimpan pembaruan status kelayakan penerima bantuan.
     */
    public function saveStatusUpdate(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->validate([
            'newStatus' => ['required', 'string', 'in:pending,verified,blacklisted'],
        ]);

        $beneficiary = Beneficiary::withoutGlobalScopes()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($this->statusBeneficiaryId);

        if (! $beneficiary) {
            $this->feedbackMessage = 'Data penerima bantuan tidak ditemukan.';
            $this->feedbackType = 'error';
            return;
        }

        try {
            app(BeneficiaryService::class)->updateStatus($beneficiary, $this->newStatus);

            $statusLabel = match($this->newStatus) {
                'verified' => 'Terverifikasi (Layak Bantuan)',
                'blacklisted' => 'Masuk Daftar Hitam (Blacklisted)',
                default => 'Menunggu Verifikasi (Pending)',
            };

            $this->feedbackMessage = "Status kelayakan penerima {$beneficiary->full_name} berhasil diubah menjadi {$statusLabel}.";
            $this->feedbackType = 'success';
            session()->flash('success', $this->feedbackMessage);

            $this->closeStatusModal();
        } catch (\Throwable $e) {
            $this->feedbackMessage = 'Gagal memperbarui status: ' . $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    /**
     * Membuka modal pratinjau cepat profil mustahik.
     */
    public function quickView(int $beneficiaryId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $beneficiary = Beneficiary::withoutGlobalScopes()
            ->with(['families', 'documents.verifiedByUser', 'assignedWorker', 'organization'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($beneficiaryId);

        if (! $beneficiary) {
            $this->feedbackMessage = 'Data penerima bantuan tidak ditemukan pada organisasi Anda.';
            $this->feedbackType = 'error';
            return;
        }

        $this->quickBeneficiaryId = $beneficiary->id;
        $this->quickNik = $beneficiary->nik;
        $this->quickFamilyCardNumber = $beneficiary->family_card_number;
        $this->quickFullName = $beneficiary->full_name;
        $this->quickGender = $beneficiary->gender;
        $this->quickAge = $beneficiary->age;
        $this->quickBirthDate = $beneficiary->birth_date?->format('d M Y');
        $this->quickPhoneNumber = $beneficiary->phone_number;
        $this->quickAddress = $beneficiary->address . ($beneficiary->city ? ", {$beneficiary->city}" : '');
        $this->quickOccupation = $beneficiary->occupation;
        $this->quickMonthlyIncome = (float) $beneficiary->monthly_income;
        $this->quickDependentsCount = (int) $beneficiary->dependents_count;
        $this->quickHousingStatus = $beneficiary->housing_status;
        $this->quickStatus = $beneficiary->status;
        $this->quickAssignedWorker = $beneficiary->assignedWorker?->name;

        $this->quickFamilies = $beneficiary->families->map(function ($f) {
            return [
                'full_name' => $f->full_name,
                'relationship' => $f->relationship,
                'gender' => $f->gender,
                'occupation' => $f->occupation ?? '-',
                'is_dependent' => (bool) $f->is_dependent,
            ];
        })->toArray();

        $this->quickDocuments = $beneficiary->documents->map(function ($d) {
            return [
                'document_type' => $d->document_type,
                'file_name' => $d->file_name,
                'verification_status' => $d->verification_status,
            ];
        })->toArray();

        $this->showQuickViewModal = true;
    }

    /**
     * Menutup modal pratinjau cepat mustahik.
     */
    public function closeQuickViewModal(): void
    {
        $this->showQuickViewModal = false;
        $this->quickBeneficiaryId = null;
        $this->quickFamilies = [];
        $this->quickDocuments = [];
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        // 1. Query dasar untuk kalkulasi ringkasan statistik real-time
        $statsBase = Beneficiary::withoutGlobalScopes()
            ->when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))
            ->when($isSuperAdmin && $this->organizationFilter, fn ($q) => $q->where('organization_id', (int) $this->organizationFilter));

        $stats = [
            'total_beneficiaries' => (clone $statsBase)->count(),
            'verified_beneficiaries' => (clone $statsBase)->where('status', 'verified')->count(),
            'pending_beneficiaries' => (clone $statsBase)->where('status', 'pending')->count(),
            'blacklisted_beneficiaries' => (clone $statsBase)->where('status', 'blacklisted')->count(),
        ];

        // 2. Query tabel data penerima manfaat
        $query = Beneficiary::withoutGlobalScopes()
            ->with(['assignedWorker:id,name,email', 'organization:id,name,slug', 'families', 'documents']);

        if (! $isSuperAdmin) {
            $query->where('organization_id', $user->organization_id);
        } elseif ($this->organizationFilter) {
            $query->where('organization_id', (int) $this->organizationFilter);
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->genderFilter) {
            $query->where('gender', $this->genderFilter);
        }

        if ($this->housingFilter) {
            $query->where('housing_status', $this->housingFilter);
        }

        if ($this->assignedFilter) {
            if ($this->assignedFilter === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', (int) $this->assignedFilter);
            }
        }

        if ($this->search) {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('family_card_number', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%");
            });
        }

        // Pengurutan
        if (in_array($this->sortField, ['full_name', 'nik', 'monthly_income', 'created_at', 'status'])) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->latest('id');
        }

        $beneficiaries = $query->paginate($this->perPage);

        // Opsi Petugas Sosial penanggung jawab
        $workers = User::where(function ($q) use ($user, $isSuperAdmin) {
            if (! $isSuperAdmin) {
                $q->where('organization_id', $user->organization_id);
            }
        })->role(['Petugas Sosial', 'Admin Organisasi'])->orderBy('name')->get(['id', 'name']);

        // Opsi Organisasi (khusus Super Admin)
        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.beneficiary.beneficiary-table', [
            'beneficiaries' => $beneficiaries,
            'stats' => $stats,
            'workers' => $workers,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }
}

