<?php

namespace App\Livewire\Admin\Program;

use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\AuditLogService;
use App\Services\DonationProgramService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ProgramTable extends Component
{
    use WithPagination;

    public string $search = '';
    public string $categoryFilter = '';
    public string $statusFilter = '';
    public string $publishFilter = '';
    public string $urgentFilter = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    /**
     * Reset pagination when search query changes.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Reset pagination when filters change.
     */
    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPublishFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUrgentFilter(): void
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
     * Reset seluruh filter kembali ke nilai awal.
     */
    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'categoryFilter',
            'statusFilter',
            'publishFilter',
            'urgentFilter',
            'organizationFilter',
        ]);
        $this->resetPage();
    }

    /**
     * Mengubah status publikasi program donasi (Publish / Unpublish).
     */
    public function togglePublish(int $programId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('programs.publish') && ! $user->can('programs.update')) {
            $this->feedbackMessage = 'Anda tidak memiliki wewenang untuk mengubah status publikasi program.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $program = DonationProgram::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($programId);

        if (! $program) {
            $this->feedbackMessage = 'Program donasi tidak ditemukan atau berada di luar wewenang organisasi Anda.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $newState = ! $program->is_published;
        $program->update(['is_published' => $newState]);

        // Bersihkan cache katalog publik
        app(DonationProgramService::class)->flushPublicProgramsCache($program->slug);

        // Catat Audit Trail
        app(AuditLogService::class)->log(
            action: $newState ? 'program_published' : 'program_unpublished',
            description: "Pengguna {$user->name} " . ($newState ? 'mempublikasikan' : 'menarik publikasi') . " program '{$program->title}'.",
            subject: $program,
            properties: ['is_published' => $newState],
            actor: $user
        );

        $this->feedbackMessage = "Status publikasi program '{$program->title}' berhasil diperbarui.";
        $this->feedbackType = 'success';
        session()->flash('success', $this->feedbackMessage);
    }

    /**
     * Mengubah status urgensi mendesak program donasi.
     */
    public function toggleUrgent(int $programId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('programs.update')) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk mengubah status mendesak program.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $program = DonationProgram::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('organization_id', $user->organization_id))
            ->find($programId);

        if (! $program) {
            $this->feedbackMessage = 'Program donasi tidak ditemukan.';
            $this->feedbackType = 'error';
            session()->flash('error', $this->feedbackMessage);
            return;
        }

        $newState = ! $program->is_urgent;
        $program->update(['is_urgent' => $newState]);

        app(DonationProgramService::class)->flushPublicProgramsCache($program->slug);

        $this->feedbackMessage = "Status urgensi program '{$program->title}' berhasil diubah.";
        $this->feedbackType = 'success';
        session()->flash('success', $this->feedbackMessage);
    }

    public function render(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        // 1. Query dasar dengan pembatasan tenant
        $baseQuery = DonationProgram::query()
            ->when(! $isSuperAdmin, function ($q) use ($user) {
                $q->where('organization_id', $user->organization_id);
            });

        // 2. Metrik Ringkasan Real-Time dari MySQL
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('status', 'active')->count(),
            'collected' => (float) (clone $baseQuery)->sum('collected_amount'),
            'urgent' => (clone $baseQuery)->where('is_urgent', true)->count(),
        ];

        // 3. Query Program dengan Filter & Pencarian
        $query = (clone $baseQuery)
            ->with(['category:id,name', 'organization:id,name,slug', 'creator:id,name'])
            ->withCount('donations')
            ->when($this->search, function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', $term)
                        ->orWhere('summary', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('creator', fn ($c) => $c->where('name', 'like', $term));
                });
            })
            ->when($this->categoryFilter, function ($q) {
                $q->where('donation_category_id', $this->categoryFilter);
            })
            ->when($this->statusFilter, function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->when($this->publishFilter !== '', function ($q) {
                $q->where('is_published', $this->publishFilter === 'published');
            })
            ->when($this->urgentFilter !== '', function ($q) {
                $q->where('is_urgent', $this->urgentFilter === 'urgent');
            })
            ->when($isSuperAdmin && $this->organizationFilter, function ($q) {
                $q->where('organization_id', $this->organizationFilter);
            })
            ->orderBy($this->sortField, $this->sortDirection);

        $programs = $query->paginate($this->perPage);

        // 4. Daftar Kategori untuk Filter Dropdown
        $categories = DonationCategory::query()
            ->when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $user->organization_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        // 5. Daftar Organisasi untuk Super Admin
        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.program.program-table', compact(
            'programs',
            'stats',
            'categories',
            'organizations',
            'isSuperAdmin',
            'user'
        ));
    }
}
