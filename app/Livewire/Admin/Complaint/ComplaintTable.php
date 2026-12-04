<?php

namespace App\Livewire\Admin\Complaint;

use App\Models\Complaint;
use App\Models\Organization;
use App\Services\ComplaintService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ComplaintTable extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $categoryFilter = '';
    public string $priorityFilter = '';
    public ?int $selectedOrgId = null;
    public int $perPage = 10;

    // Modal Tindak Lanjut Cepat
    public bool $showActionModal = false;
    public ?int $selectedComplaintId = null;
    public ?string $actionTicketCode = null;
    public ?string $actionSubject = null;
    public string $actionStatus = 'in_investigation';
    public string $resolutionNotes = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'priorityFilter' => ['except' => ''],
        'selectedOrgId' => ['except' => null],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function openActionModal(int $id): void
    {
        $complaint = Complaint::findOrFail($id);
        $this->selectedComplaintId = $complaint->id;
        $this->actionTicketCode = $complaint->ticket_code;
        $this->actionSubject = $complaint->subject;
        $this->actionStatus = in_array($complaint->status, ['submitted', 'in_investigation']) ? 'resolved' : $complaint->status;
        $this->resolutionNotes = $complaint->resolution_notes ?? '';
        $this->showActionModal = true;
    }

    public function closeActionModal(): void
    {
        $this->showActionModal = false;
        $this->selectedComplaintId = null;
        $this->actionTicketCode = null;
        $this->actionSubject = null;
        $this->resolutionNotes = '';
    }

    public function saveAction(): void
    {
        $this->validate([
            'actionStatus' => ['required', 'in:submitted,in_investigation,resolved,rejected'],
            'resolutionNotes' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'resolutionNotes.required' => 'Catatan solusi investigasi wajib dicantumkan.',
            'resolutionNotes.min' => 'Catatan minimal 5 karakter.',
        ]);

        $complaint = Complaint::findOrFail($this->selectedComplaintId);

        app(ComplaintService::class)->updateStatus(
            $complaint,
            $this->actionStatus,
            $this->resolutionNotes,
            Auth::user()
        );

        session()->flash('success', "Status pengaduan [{$complaint->ticket_code}] berhasil diperbarui.");
        $this->closeActionModal();
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        $query = Complaint::with(['organization:id,name', 'user:id,name,email', 'handler:id,name']);

        if (! $isSuperAdmin) {
            $query->where('organization_id', $user->organization_id);
        } elseif ($this->selectedOrgId) {
            $query->where('organization_id', $this->selectedOrgId);
        }

        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        if (! empty($this->categoryFilter)) {
            $query->where('category', $this->categoryFilter);
        }

        if (! empty($this->priorityFilter)) {
            $query->where('priority', $this->priorityFilter);
        }

        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('reporter_email', 'like', "%{$search}%");
            });
        }

        $complaints = $query->latest('id')->paginate($this->perPage);

        $counts = [
            'total' => Complaint::when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))->count(),
            'submitted' => Complaint::when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))->where('status', 'submitted')->count(),
            'in_investigation' => Complaint::when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))->where('status', 'in_investigation')->count(),
            'resolved' => Complaint::when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))->where('status', 'resolved')->count(),
        ];

        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get(['id', 'name']) : collect();

        return view('livewire.admin.complaint.complaint-table', [
            'complaints' => $complaints,
            'counts' => $counts,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }
}

