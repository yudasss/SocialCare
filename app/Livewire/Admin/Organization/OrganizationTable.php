<?php

namespace App\Livewire\Admin\Organization;

use App\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class OrganizationTable extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    /**
     * Reset pagination when search query changes.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Reset pagination when status filter changes.
     */
    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Reset pagination when rows per page change.
     */
    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * Handle sorting by field.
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
     * Reset all filters back to default.
     */
    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter']);
        $this->resetPage();
    }

    /**
     * Memperbarui status verifikasi / operasional organisasi yayasan.
     */
    public function updateOrganizationStatus(int $orgId, string $status): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->isSuperAdmin() && ! $user->can('organizations.manage')) {
            session()->flash('error', 'Anda tidak memiliki hak akses untuk mengubah status organisasi.');
            return;
        }

        if (! in_array($status, ['active', 'verified', 'pending', 'suspended', 'inactive'], true)) {
            session()->flash('error', 'Status organisasi tidak valid.');
            return;
        }

        $organization = Organization::findOrFail($orgId);
        $organization->update(['status' => $status]);

        session()->flash('success', "Status organisasi {$organization->name} berhasil diperbarui menjadi {$status}.");
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Query daftar organisasi dari MySQL terisolasi tenant
        $query = Organization::query()
            ->withCount(['users', 'programs', 'beneficiaries', 'donations'])
            ->when(! $user->isSuperAdmin(), function ($q) use ($user) {
                // Admin organisasi hanya dapat melihat organisasinya sendiri
                $q->where('id', $user->organization_id);
            })
            ->when($this->search, function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('city', 'like', $term)
                        ->orWhere('legal_number', 'like', $term);
                });
            })
            ->when($this->statusFilter, function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->orderBy($this->sortField, $this->sortDirection);

        $organizations = $query->paginate($this->perPage);

        return view('livewire.admin.organization.organization-table', compact('organizations'));
    }
}

