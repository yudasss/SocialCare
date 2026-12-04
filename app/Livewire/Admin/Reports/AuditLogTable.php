<?php

namespace App\Livewire\Admin\Reports;

use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLogTable extends Component
{
    use WithPagination;

    /**
     * Filter & Pencarian Audit Trail.
     */
    public string $search = '';
    public string $actionFilter = '';
    public ?int $userFilter = null;
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?int $selectedOrgId = null;
    public int $perPage = 15;

    /**
     * State Modal Inspeksi Payload Properties.
     */
    public bool $showInspectModal = false;
    public ?ActivityLog $inspectingLog = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'actionFilter' => ['except' => ''],
        'userFilter' => ['except' => null],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'selectedOrgId' => ['except' => null],
    ];

    public function mount(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->isSuperAdmin() && $user->organization_id) {
            $this->selectedOrgId = (int) $user->organization_id;
        } elseif ($user->isSuperAdmin() && ! $this->selectedOrgId) {
            $firstOrg = Organization::first();
            $this->selectedOrgId = $firstOrg ? (int) $firstOrg->id : null;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUserFilter(): void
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

    public function updatedSelectedOrgId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->actionFilter = '';
        $this->userFilter = null;
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function openInspectModal(int $logId): void
    {
        $log = ActivityLog::with(['user', 'organization'])->findOrFail($logId);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Anti-IDOR check
        if (! $user->isSuperAdmin() && $log->organization_id && (int) $log->organization_id !== (int) $user->organization_id) {
            session()->flash('error', 'Akses ditolak ke log audit lembaga lain.');
            return;
        }

        $this->inspectingLog = $log;
        $this->showInspectModal = true;
    }

    public function closeInspectModal(): void
    {
        $this->showInspectModal = false;
        $this->inspectingLog = null;
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        $filters = array_filter([
            'organization_id' => $isSuperAdmin ? $this->selectedOrgId : ($user->organization_id ?? null),
            'action' => $this->actionFilter,
            'user_id' => $this->userFilter,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'search' => $this->search,
        ]);

        $auditService = app(AuditLogService::class);
        $logs = $auditService->listLogs($filters, $this->perPage, $user);

        $targetOrgId = $isSuperAdmin && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) ($user->organization_id ?? 0);

        $users = $targetOrgId > 0
            ? User::where('organization_id', $targetOrgId)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.reports.audit-log-table', [
            'logs' => $logs,
            'users' => $users,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
            'targetOrgId' => $targetOrgId,
        ]);
    }
}

