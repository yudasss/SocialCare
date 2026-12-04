<?php

namespace App\Livewire\Admin\Assistance;

use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Organization;
use App\Models\User;
use App\Services\AssistanceApplicationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ApplicationTable extends Component
{
    use WithPagination;

    // Filter & Pencarian
    public string $search = '';
    public string $statusFilter = '';
    public string $urgencyFilter = '';
    public string $assistanceTypeFilter = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Pratinjau Cepat (Quick View)
    public bool $showQuickViewModal = false;
    public ?int $quickAppId = null;
    public ?string $quickAppCode = null;
    public ?string $quickBeneficiaryName = null;
    public ?string $quickBeneficiaryNik = null;
    public ?string $quickBeneficiaryPhone = null;
    public ?string $quickBeneficiaryAddress = null;
    public ?string $quickTypeName = null;
    public ?string $quickTypeCategory = null;
    public ?string $quickProgramTitle = null;
    public ?string $quickSubmissionDate = null;
    public ?string $quickUrgencyLevel = null;
    public ?string $quickReasonOfNeed = null;
    public ?float $quickRequestedAmount = null;
    public ?float $quickApprovedAmount = null;
    public ?string $quickStatus = null;
    public ?string $quickOfficerNotes = null;
    public ?string $quickRejectionReason = null;
    public ?string $quickReviewerName = null;
    public ?string $quickReviewedAt = null;
    public array $quickDocuments = [];
    public array $quickFamilies = [];

    // Modal Review & Keputusan Persetujuan (Approval)
    public bool $showReviewModal = false;
    public ?int $reviewAppId = null;
    public ?string $reviewAppCode = null;
    public ?string $reviewBeneficiaryName = null;
    public ?float $reviewRequestedAmount = null;
    public string $reviewStatus = 'in_review';
    public ?float $approvedAmount = null;
    public string $officerNotes = '';
    public string $rejectionReason = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUrgencyFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAssistanceTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingOrganizationFilter(): void
    {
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

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'urgencyFilter',
            'assistanceTypeFilter',
            'organizationFilter',
        ]);
        $this->resetPage();
    }

    /**
     * Membuka modal pratinjau cepat rincian permohonan bantuan.
     */
    public function openQuickView(int $applicationId): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $app = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary.families', 'beneficiary.documents', 'assistanceType', 'donationProgram', 'reviewer'])
            ->findOrFail($applicationId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        $this->quickAppId = $app->id;
        $this->quickAppCode = $app->application_code;
        $this->quickBeneficiaryName = $app->beneficiary?->full_name ?? '-';
        $this->quickBeneficiaryNik = $app->beneficiary?->nik ?? '-';
        $this->quickBeneficiaryPhone = $app->beneficiary?->phone_number ?? '-';
        $this->quickBeneficiaryAddress = $app->beneficiary?->address ?? '-';
        $this->quickTypeName = $app->assistanceType?->name ?? '-';
        $this->quickTypeCategory = $app->assistanceType?->category ?? 'cash';
        $this->quickProgramTitle = $app->donationProgram?->title;
        $this->quickSubmissionDate = $app->submission_date ? $app->submission_date->translatedFormat('d F Y') : '-';
        $this->quickUrgencyLevel = $app->urgency_level;
        $this->quickReasonOfNeed = $app->reason_of_need;
        $this->quickRequestedAmount = (float) $app->requested_amount;
        $this->quickApprovedAmount = $app->approved_amount ? (float) $app->approved_amount : null;
        $this->quickStatus = $app->status;
        $this->quickOfficerNotes = $app->officer_notes;
        $this->quickRejectionReason = $app->rejection_reason;
        $this->quickReviewerName = $app->reviewer?->name;
        $this->quickReviewedAt = $app->reviewed_at ? $app->reviewed_at->translatedFormat('d M Y, H:i') : null;

        $this->quickDocuments = $app->beneficiary?->documents?->map(fn ($doc) => [
            'type' => $doc->document_type,
            'status' => $doc->verification_status,
            'url' => $doc->file_url,
        ])->toArray() ?? [];

        $this->quickFamilies = $app->beneficiary?->families?->map(fn ($f) => [
            'name' => $f->full_name,
            'relation' => $f->relationship,
            'occupation' => $f->occupation ?? '-',
        ])->toArray() ?? [];

        $this->showQuickViewModal = true;
    }

    public function closeQuickView(): void
    {
        $this->showQuickViewModal = false;
        $this->reset([
            'quickAppId',
            'quickAppCode',
            'quickBeneficiaryName',
            'quickBeneficiaryNik',
            'quickBeneficiaryPhone',
            'quickBeneficiaryAddress',
            'quickTypeName',
            'quickTypeCategory',
            'quickProgramTitle',
            'quickSubmissionDate',
            'quickUrgencyLevel',
            'quickReasonOfNeed',
            'quickRequestedAmount',
            'quickApprovedAmount',
            'quickStatus',
            'quickOfficerNotes',
            'quickRejectionReason',
            'quickReviewerName',
            'quickReviewedAt',
            'quickDocuments',
            'quickFamilies',
        ]);
    }

    /**
     * Membuka modal review & approval berkas permohonan bantuan.
     */
    public function openReviewModal(int $applicationId): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('applications.review') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menelaah permohonan bantuan.');
        }

        $app = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType'])
            ->findOrFail($applicationId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        $this->reviewAppId = $app->id;
        $this->reviewAppCode = $app->application_code;
        $this->reviewBeneficiaryName = $app->beneficiary?->full_name ?? '-';
        $this->reviewRequestedAmount = (float) $app->requested_amount;
        $this->reviewStatus = in_array($app->status, ['in_review', 'surveyed', 'approved', 'rejected']) ? $app->status : 'in_review';
        $this->approvedAmount = $app->approved_amount ? (float) $app->approved_amount : (float) $app->requested_amount;
        $this->officerNotes = $app->officer_notes ?? '';
        $this->rejectionReason = $app->rejection_reason ?? '';

        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->resetErrorBag();
        $this->reset([
            'reviewAppId',
            'reviewAppCode',
            'reviewBeneficiaryName',
            'reviewRequestedAmount',
            'reviewStatus',
            'approvedAmount',
            'officerNotes',
            'rejectionReason',
        ]);
    }

    /**
     * Helper untuk menyamakan nominal disetujui dengan nominal diajukan.
     */
    public function useRequestedAmount(): void
    {
        $this->approvedAmount = $this->reviewRequestedAmount;
    }

    /**
     * Menyimpan hasil review / approval permohonan bantuan.
     */
    public function submitReview(): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('applications.review') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menelaah permohonan bantuan.');
        }

        $this->validate([
            'reviewStatus' => ['required', 'string', 'in:in_review,surveyed,approved,rejected'],
            'approvedAmount' => [$this->reviewStatus === 'approved' ? 'required' : 'nullable', 'numeric', 'min:0'],
            'rejectionReason' => [$this->reviewStatus === 'rejected' ? 'required' : 'nullable', 'string', 'max:1000'],
            'officerNotes' => ['nullable', 'string', 'max:1000'],
        ], [
            'approvedAmount.required' => 'Nominal bantuan yang disetujui wajib ditentukan.',
            'approvedAmount.numeric' => 'Nominal persetujuan harus berupa angka valid.',
            'rejectionReason.required' => 'Alasan penolakan pengajuan bantuan sosial wajib diisi.',
        ]);

        $app = AssistanceApplication::withoutGlobalScopes()->findOrFail($this->reviewAppId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        $payload = [
            'status' => $this->reviewStatus,
            'officer_notes' => $this->officerNotes,
        ];

        if ($this->reviewStatus === 'approved') {
            $payload['approved_amount'] = (float) $this->approvedAmount;
        }

        if ($this->reviewStatus === 'rejected') {
            $payload['rejection_reason'] = $this->rejectionReason;
        }

        app(AssistanceApplicationService::class)->reviewApplication($app, $currentUser, $payload);

        $statusLabel = match ($this->reviewStatus) {
            'in_review' => 'Sedang Ditinjau',
            'surveyed' => 'Telah Disurvei Lapangan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => $this->reviewStatus,
        };

        $this->feedbackType = 'success';
        $this->feedbackMessage = "Permohonan {$app->application_code} berhasil diperbarui menjadi status '{$statusLabel}'.";

        $this->closeReviewModal();
    }

    /**
     * Mengambil koleksi permohonan bantuan sosial terpaginasi.
     */
    public function getApplicationsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType', 'donationProgram', 'reviewer']);

        // Scoping Multi-Tenancy
        if ($currentUser->isSuperAdmin()) {
            if (! empty($this->organizationFilter)) {
                $query->where('organization_id', (int) $this->organizationFilter);
            }
        } else {
            $query->where('organization_id', (int) $currentUser->organization_id);
        }

        // Filter Status
        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        // Filter Tingkat Urgensi
        if (! empty($this->urgencyFilter)) {
            $query->where('urgency_level', $this->urgencyFilter);
        }

        // Filter Jenis Bantuan
        if (! empty($this->assistanceTypeFilter)) {
            $query->where('assistance_type_id', (int) $this->assistanceTypeFilter);
        }

        // Filter Pencarian Multikolom
        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('application_code', 'like', "%{$search}%")
                    ->orWhere('reason_of_need', 'like', "%{$search}%")
                    ->orWhereHas('beneficiary', function ($bq) use ($search) {
                        $bq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        // Pengurutan Dinamis
        if (in_array($this->sortField, ['created_at', 'submission_date', 'requested_amount', 'approved_amount', 'urgency_level', 'status'])) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->latest('id');
        }

        return $query->paginate($this->perPage);
    }

    /**
     * Mengambil ringkasan metrik statistik KPI permohonan bantuan.
     */
    public function getStatsProperty(): array
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $base = AssistanceApplication::withoutGlobalScopes();
        if (! $currentUser->isSuperAdmin()) {
            $base->where('organization_id', (int) $currentUser->organization_id);
        } elseif (! empty($this->organizationFilter)) {
            $base->where('organization_id', (int) $this->organizationFilter);
        }

        $counts = (clone $base)->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted_count,
            SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) as in_review_count,
            SUM(CASE WHEN status = 'surveyed' THEN 1 ELSE 0 END) as surveyed_count,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
            SUM(requested_amount) as total_requested,
            SUM(COALESCE(approved_amount, 0)) as total_approved
        ")->first();

        return [
            'total' => (int) ($counts->total ?? 0),
            'submitted' => (int) ($counts->submitted_count ?? 0),
            'in_review' => (int) ($counts->in_review_count ?? 0),
            'surveyed' => (int) ($counts->surveyed_count ?? 0),
            'approved' => (int) ($counts->approved_count ?? 0),
            'rejected' => (int) ($counts->rejected_count ?? 0),
            'total_requested' => (float) ($counts->total_requested ?? 0),
            'total_approved' => (float) ($counts->total_approved ?? 0),
        ];
    }

    /**
     * Mengambil daftar jenis bantuan untuk filter dropdown.
     */
    public function getAssistanceTypesProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = AssistanceType::withoutGlobalScopes()->where('is_active', true);
        if (! $currentUser->isSuperAdmin()) {
            $query->where('organization_id', (int) $currentUser->organization_id);
        } elseif (! empty($this->organizationFilter)) {
            $query->where('organization_id', (int) $this->organizationFilter);
        }

        return $query->orderBy('name')->get();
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
        return view('livewire.admin.assistance.application-table', [
            'applications' => $this->applications,
            'stats' => $this->stats,
            'assistanceTypes' => $this->assistanceTypes,
            'organizations' => $this->organizations,
            'isSuperAdmin' => Auth::user()?->isSuperAdmin() ?? false,
        ]);
    }
}

