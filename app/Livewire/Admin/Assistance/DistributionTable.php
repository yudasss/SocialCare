<?php

namespace App\Livewire\Admin\Assistance;

use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\Organization;
use App\Models\User;
use App\Services\AssistanceDistributionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class DistributionTable extends Component
{
    use WithFileUploads, WithPagination;

    // Filter & Pencarian
    public string $search = '';
    public string $statusFilter = '';
    public string $channelFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'distribution_date';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Jadwalkan Penyaluran Baru
    public bool $showCreateModal = false;
    public ?int $selectedAppId = null;
    public ?string $selectedAppCode = null;
    public ?string $selectedBeneficiaryName = null;
    public ?float $selectedApprovedAmount = null;
    public string $distributionDate = '';
    public string $channel = 'direct_goods';
    public string $status = 'planned';
    public ?int $officerId = null;
    public string $notes = '';
    public array $items = [];
    public array $funds = [];
    public $handoverProof;
    public $recipientSignature;

    // Modal Update Status Penyaluran & Bukti
    public bool $showUpdateStatusModal = false;
    public ?int $updateDistributionId = null;
    public ?string $updateDistributionCode = null;
    public ?string $updateBeneficiaryName = null;
    public string $newStatus = 'completed';
    public string $updateNotes = '';
    public $updateHandoverProof;
    public $updateRecipientSignature;

    // Modal Quick View Rincian Penyaluran
    public bool $showQuickViewModal = false;
    public ?int $quickDistributionId = null;
    public ?string $quickDistCode = null;
    public ?string $quickBeneficiaryName = null;
    public ?string $quickOfficerName = null;
    public ?string $quickDistDate = null;
    public ?string $quickChannel = null;
    public ?string $quickStatus = null;
    public ?string $quickNotes = null;
    public array $quickItems = [];
    public array $quickFunds = [];
    public ?string $quickHandoverProofUrl = null;
    public ?string $quickRecipientSignatureUrl = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingChannelFilter(): void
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

    public function updatingOrganizationFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'channelFilter',
            'dateFrom',
            'dateTo',
            'organizationFilter',
        ]);
        $this->resetPage();
    }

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
     * Item Repeater Helpers.
     */
    public function addItemRow(): void
    {
        $this->items[] = [
            'item_name' => '',
            'quantity' => 1,
            'unit' => 'Paket',
            'notes' => '',
        ];
    }

    public function removeItemRow(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    /**
     * Fund Repeater Helpers.
     */
    public function addFundRow(): void
    {
        $this->funds[] = [
            'amount' => 0,
            'payment_method' => 'cash',
            'disbursement_reference' => '',
        ];
    }

    public function removeFundRow(int $index): void
    {
        unset($this->funds[$index]);
        $this->funds = array_values($this->funds);
    }

    /**
     * Membuka modal jadwalkan penyaluran bantuan sosial.
     */
    public function openCreateModal(?int $applicationId = null): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('distributions.create') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menjadwalkan penyaluran bantuan.');
        }

        $this->resetErrorBag();
        $this->distributionDate = now()->toDateString();
        $this->channel = 'direct_goods';
        $this->status = 'planned';
        $this->notes = '';
        $this->officerId = $currentUser->id;
        $this->handoverProof = null;
        $this->recipientSignature = null;
        $this->items = [];
        $this->funds = [];

        if ($applicationId) {
            $app = AssistanceApplication::withoutGlobalScopes()
                ->with(['beneficiary', 'assistanceType'])
                ->findOrFail($applicationId);

            // Anti-IDOR Check
            if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
                abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
            }

            $this->selectedAppId = $app->id;
            $this->selectedAppCode = $app->application_code;
            $this->selectedBeneficiaryName = $app->beneficiary?->full_name ?? '-';
            $this->selectedApprovedAmount = $app->approved_amount ? (float) $app->approved_amount : (float) $app->requested_amount;

            // Inisialisasi item / dana sesuai jenis bantuan
            if ($app->assistanceType && $app->assistanceType->category === 'cash') {
                $this->funds[] = [
                    'amount' => $this->selectedApprovedAmount,
                    'payment_method' => 'cash',
                    'disbursement_reference' => '',
                ];
                $this->channel = 'cash';
            } else {
                $this->items[] = [
                    'item_name' => $app->assistanceType?->name ?? 'Paket Bantuan Sosial',
                    'quantity' => 1,
                    'unit' => 'Paket',
                    'notes' => '',
                ];
                $this->channel = 'direct_goods';
            }
        } else {
            $this->selectedAppId = null;
            $this->selectedAppCode = null;
            $this->selectedBeneficiaryName = null;
            $this->selectedApprovedAmount = null;
            $this->items[] = [
                'item_name' => '',
                'quantity' => 1,
                'unit' => 'Paket',
                'notes' => '',
            ];
        }

        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetErrorBag();
        $this->reset([
            'selectedAppId',
            'selectedAppCode',
            'selectedBeneficiaryName',
            'selectedApprovedAmount',
            'distributionDate',
            'channel',
            'status',
            'officerId',
            'notes',
            'items',
            'funds',
            'handoverProof',
            'recipientSignature',
        ]);
    }

    /**
     * Reaktif: Saat pengajuan bantuan dipilih dari dropdown modal.
     */
    public function updatedSelectedAppId(?int $value): void
    {
        if (! $value) {
            $this->selectedAppCode = null;
            $this->selectedBeneficiaryName = null;
            $this->selectedApprovedAmount = null;
            $this->items = [];
            $this->funds = [];
            return;
        }

        $app = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType'])
            ->find($value);

        if (! $app) {
            return;
        }

        $this->selectedAppCode = $app->application_code;
        $this->selectedBeneficiaryName = $app->beneficiary?->full_name ?? '-';
        $this->selectedApprovedAmount = $app->approved_amount ? (float) $app->approved_amount : (float) $app->requested_amount;

        $this->items = [];
        $this->funds = [];

        // Inisialisasi item / dana sesuai jenis bantuan
        if ($app->assistanceType && $app->assistanceType->category === 'cash') {
            $this->funds[] = [
                'amount' => $this->selectedApprovedAmount,
                'payment_method' => 'cash',
                'disbursement_reference' => '',
            ];
            $this->channel = 'cash';
        } else {
            $this->items[] = [
                'item_name' => $app->assistanceType?->name ?? 'Paket Bantuan Sosial',
                'quantity' => 1,
                'unit' => 'Paket',
                'notes' => '',
            ];
            $this->channel = 'direct_goods';
        }
    }

    /**
     * Reset pilihan permohonan agar dapat memilih berkas lain.
     */
    public function clearSelectedApp(): void
    {
        $this->selectedAppId = null;
        $this->selectedAppCode = null;
        $this->selectedBeneficiaryName = null;
        $this->selectedApprovedAmount = null;
        $this->items = [
            [
                'item_name' => '',
                'quantity' => 1,
                'unit' => 'Paket',
                'notes' => '',
            ],
        ];
        $this->funds = [];
    }

    /**
     * Menyimpan data penyaluran bantuan baru.
     */
    public function submitCreateDistribution(): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('distributions.create') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menjadwalkan penyaluran bantuan.');
        }

        $this->validate([
            'selectedAppId' => ['required', 'integer', 'exists:assistance_applications,id'],
            'distributionDate' => ['required', 'date'],
            'channel' => ['required', 'string', 'in:cash,bank_transfer,direct_goods,courier'],
            'status' => ['required', 'string', 'in:planned,in_transit,completed,failed'],
            'officerId' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required_with:items', 'string', 'max:30'],
            'funds.*.amount' => ['required_with:funds', 'numeric', 'min:1'],
            'funds.*.payment_method' => ['required_with:funds', 'string', 'in:cash,bank_transfer'],
            'handoverProof' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'recipientSignature' => ['nullable', 'file', 'mimes:jpeg,png,jpg', 'max:3072'],
        ], [
            'selectedAppId.required' => 'Nomor berkas pengajuan bantuan wajib ditentukan.',
            'distributionDate.required' => 'Tanggal pelaksanaan penyaluran wajib diisi.',
            'channel.required' => 'Kanal penyaluran bantuan wajib dipilih.',
            'items.*.item_name.required_with' => 'Nama barang bantuan wajib diisi.',
            'funds.*.amount.required_with' => 'Nominal dana bantuan wajib diisi minimal Rp 1.',
        ]);

        $app = AssistanceApplication::withoutGlobalScopes()->findOrFail($this->selectedAppId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        $payload = [
            'distribution_date' => $this->distributionDate,
            'channel' => $this->channel,
            'status' => $this->status,
            'officer_id' => $this->officerId ?? $currentUser->id,
            'notes' => $this->notes,
            'items' => ! empty($this->items) ? $this->items : null,
            'funds' => ! empty($this->funds) ? $this->funds : null,
        ];

        $distribution = app(AssistanceDistributionService::class)->scheduleOrRecordDistribution(
            $app,
            $currentUser,
            $payload,
            $this->handoverProof,
            $this->recipientSignature
        );

        $this->feedbackType = 'success';
        $this->feedbackMessage = "Penyaluran bantuan {$distribution->distribution_code} berhasil dijadwalkan / dicatat.";

        $this->closeCreateModal();
    }

    /**
     * Membuka modal pembaruan status penyaluran & upload bukti serah terima.
     */
    public function openUpdateStatusModal(int $distributionId): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('distributions.confirm') && ! $currentUser->can('distributions.proof_upload') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui status penyaluran.');
        }

        $dist = AssistanceDistribution::with('application.beneficiary')->findOrFail($distributionId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $dist->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data penyaluran bantuan sosial tidak ditemukan.');
        }

        // Relawan Lapangan Task Isolation Check
        if ($currentUser->hasRole(\App\Enums\RoleEnum::RELAWAN->value) && (int) $dist->officer_id !== (int) $currentUser->id) {
            abort(403, 'Akses ditolak: Anda hanya berhak mengakses tugas penyaluran yang ditugaskan kepada Anda.');
        }

        $this->updateDistributionId = $dist->id;
        $this->updateDistributionCode = $dist->distribution_code;
        $this->updateBeneficiaryName = $dist->application?->beneficiary?->full_name ?? '-';
        $this->newStatus = $dist->status === 'planned' ? 'in_transit' : 'completed';
        $this->updateNotes = $dist->notes ?? '';
        $this->updateHandoverProof = null;
        $this->updateRecipientSignature = null;

        $this->showUpdateStatusModal = true;
    }

    public function closeUpdateStatusModal(): void
    {
        $this->showUpdateStatusModal = false;
        $this->resetErrorBag();
        $this->reset([
            'updateDistributionId',
            'updateDistributionCode',
            'updateBeneficiaryName',
            'newStatus',
            'updateNotes',
            'updateHandoverProof',
            'updateRecipientSignature',
        ]);
    }

    /**
     * Menyimpan pembaruan status penyaluran bantuan.
     */
    public function submitUpdateStatus(): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('distributions.confirm') && ! $currentUser->can('distributions.proof_upload') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui status penyaluran.');
        }

        $this->validate([
            'newStatus' => ['required', 'string', 'in:planned,in_transit,completed,failed'],
            'updateNotes' => ['nullable', 'string', 'max:2000'],
            'updateHandoverProof' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'updateRecipientSignature' => ['nullable', 'file', 'mimes:jpeg,png,jpg', 'max:3072'],
        ], [
            'newStatus.required' => 'Status penyaluran wajib dipilih.',
        ]);

        $dist = AssistanceDistribution::findOrFail($this->updateDistributionId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $dist->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data penyaluran bantuan sosial tidak ditemukan.');
        }

        // Relawan Lapangan Task Isolation Check
        if ($currentUser->hasRole(\App\Enums\RoleEnum::RELAWAN->value) && (int) $dist->officer_id !== (int) $currentUser->id) {
            abort(403, 'Akses ditolak: Anda hanya berhak mengakses tugas penyaluran yang ditugaskan kepada Anda.');
        }

        app(AssistanceDistributionService::class)->updateDistributionStatus(
            $dist,
            $currentUser,
            [
                'status' => $this->newStatus,
                'notes' => $this->updateNotes,
            ],
            $this->updateHandoverProof,
            $this->updateRecipientSignature
        );

        $statusLabel = match ($this->newStatus) {
            'planned' => 'Dijadwalkan',
            'in_transit' => 'Dalam Perjalanan / Pengiriman',
            'completed' => 'Selesai Tersalurkan',
            'failed' => 'Gagal / Tertunda',
            default => $this->newStatus,
        };

        $this->feedbackType = 'success';
        $this->feedbackMessage = "Status penyaluran {$dist->distribution_code} berhasil diperbarui menjadi '{$statusLabel}'.";

        $this->closeUpdateStatusModal();
    }

    /**
     * Membuka modal Quick View ringkasan penyaluran.
     */
    public function openQuickView(int $distributionId): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $dist = AssistanceDistribution::with([
            'officer',
            'application.beneficiary',
            'items.donationItem',
            'funds',
        ])->findOrFail($distributionId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $dist->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data penyaluran bantuan sosial tidak ditemukan.');
        }

        // Relawan Lapangan Task Isolation Check
        if ($currentUser->hasRole(\App\Enums\RoleEnum::RELAWAN->value) && (int) $dist->officer_id !== (int) $currentUser->id) {
            abort(403, 'Akses ditolak: Anda hanya berhak mengakses tugas penyaluran yang ditugaskan kepada Anda.');
        }

        $this->quickDistributionId = $dist->id;
        $this->quickDistCode = $dist->distribution_code;
        $this->quickBeneficiaryName = $dist->application?->beneficiary?->full_name ?? '-';
        $this->quickOfficerName = $dist->officer?->name ?? '-';
        $this->quickDistDate = $dist->distribution_date ? $dist->distribution_date->translatedFormat('d F Y') : '-';
        $this->quickChannel = $dist->channel;
        $this->quickStatus = $dist->status;
        $this->quickNotes = $dist->notes;
        $this->quickHandoverProofUrl = $dist->handover_proof_url;
        $this->quickRecipientSignatureUrl = $dist->recipient_signature_url;

        $this->quickItems = $dist->items->map(fn ($it) => [
            'item_name' => $it->item_name,
            'quantity' => (float) $it->quantity,
            'unit' => $it->unit,
            'notes' => $it->notes,
        ])->toArray();

        $this->quickFunds = $dist->funds->map(fn ($f) => [
            'amount' => (float) $f->amount,
            'payment_method' => $f->payment_method,
            'disbursement_reference' => $f->disbursement_reference,
        ])->toArray();

        $this->showQuickViewModal = true;
    }

    public function closeQuickView(): void
    {
        $this->showQuickViewModal = false;
        $this->reset([
            'quickDistributionId',
            'quickDistCode',
            'quickBeneficiaryName',
            'quickOfficerName',
            'quickDistDate',
            'quickChannel',
            'quickStatus',
            'quickNotes',
            'quickItems',
            'quickFunds',
            'quickHandoverProofUrl',
            'quickRecipientSignatureUrl',
        ]);
    }

    /**
     * Mengambil daftar data transaksi penyaluran terpaginasi.
     */
    public function getDistributionsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = AssistanceDistribution::with([
            'officer',
            'application.beneficiary',
            'items',
            'funds',
        ]);

        // Multi-Tenancy Scoping
        if ($currentUser->isSuperAdmin()) {
            if (! empty($this->organizationFilter)) {
                $query->where('organization_id', (int) $this->organizationFilter);
            }
        } else {
            $query->where('organization_id', (int) $currentUser->organization_id);
        }

        // Relawan Lapangan Task Isolation
        if ($currentUser->hasRole(\App\Enums\RoleEnum::RELAWAN->value)) {
            $query->where('officer_id', $currentUser->id);
        }

        // Filter Status
        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        // Filter Kanal Penyaluran
        if (! empty($this->channelFilter)) {
            $query->where('channel', $this->channelFilter);
        }

        // Filter Rentang Tanggal
        if (! empty($this->dateFrom)) {
            $query->whereDate('distribution_date', '>=', $this->dateFrom);
        }
        if (! empty($this->dateTo)) {
            $query->whereDate('distribution_date', '<=', $this->dateTo);
        }

        // Filter Pencarian Teks
        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('distribution_code', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('application.beneficiary', function ($bq) use ($search) {
                        $bq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    })
                    ->orWhereHas('officer', fn ($oq) => $oq->where('name', 'like', "%{$search}%"));
            });
        }

        // Pengurutan Dinamis
        if (in_array($this->sortField, ['created_at', 'distribution_date', 'status', 'channel'])) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->latest('distribution_date')->latest('id');
        }

        return $query->paginate($this->perPage);
    }

    /**
     * Mengambil ringkasan metrik statistik KPI penyaluran.
     */
    public function getStatsProperty(): array
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $base = AssistanceDistribution::query();
        if (! $currentUser->isSuperAdmin()) {
            $base->where('organization_id', (int) $currentUser->organization_id);
        } elseif (! empty($this->organizationFilter)) {
            $base->where('organization_id', (int) $this->organizationFilter);
        }

        if ($currentUser->hasRole(\App\Enums\RoleEnum::RELAWAN->value)) {
            $base->where('officer_id', $currentUser->id);
        }

        $counts = (clone $base)->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned_count,
            SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
        ")->first();

        // Hitung akumulasi dana yang disalurkan
        $fundBase = \App\Models\DistributionFund::query();
        if (! $currentUser->isSuperAdmin()) {
            $fundBase->whereHas('distribution', fn ($q) => $q->where('organization_id', (int) $currentUser->organization_id));
        } elseif (! empty($this->organizationFilter)) {
            $fundBase->whereHas('distribution', fn ($q) => $q->where('organization_id', (int) $this->organizationFilter));
        }

        if ($currentUser->hasRole(\App\Enums\RoleEnum::RELAWAN->value)) {
            $fundBase->whereHas('distribution', fn ($q) => $q->where('officer_id', $currentUser->id));
        }

        $totalFunds = (float) $fundBase->sum('amount');

        return [
            'total' => (int) ($counts->total ?? 0),
            'planned' => (int) ($counts->planned_count ?? 0),
            'in_transit' => (int) ($counts->in_transit_count ?? 0),
            'completed' => (int) ($counts->completed_count ?? 0),
            'failed' => (int) ($counts->failed_count ?? 0),
            'total_funds' => $totalFunds,
        ];
    }

    /**
     * Mengambil daftar permohonan yang berstatus approved untuk dipilih pada modal pembuatan jadwal distribusi.
     */
    public function getApprovedApplicationsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType'])
            ->whereIn('status', ['approved', 'distributed']);

        if (! $currentUser->isSuperAdmin()) {
            $query->where('organization_id', (int) $currentUser->organization_id);
        } elseif (! empty($this->organizationFilter)) {
            $query->where('organization_id', (int) $this->organizationFilter);
        }

        return $query->latest('id')->limit(50)->get();
    }

    /**
     * Mengambil daftar staf / petugas penyalur di organisasi.
     */
    public function getStaffOfficersProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = User::query();
        if (! $currentUser->isSuperAdmin()) {
            $query->where('organization_id', (int) $currentUser->organization_id);
        }

        return $query->orderBy('name')->get(['id', 'name', 'email']);
    }

    /**
     * Mengambil daftar organisasi aktif (khusus Super Admin).
     */
    public function getOrganizationsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->isSuperAdmin()) {
            return collect();
        }

        return Organization::active()->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        return view('livewire.admin.assistance.distribution-table', [
            'distributions' => $this->distributions,
            'stats' => $this->stats,
            'approvedApplications' => $this->approvedApplications,
            'staffOfficers' => $this->staffOfficers,
            'organizations' => $this->organizations,
            'isSuperAdmin' => Auth::user()?->isSuperAdmin() ?? false,
        ]);
    }
}

