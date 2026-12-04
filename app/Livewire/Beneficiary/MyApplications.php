<?php

namespace App\Livewire\Beneficiary;

use App\Models\AssistanceApplication;
use App\Models\Beneficiary;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MyApplications extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';
    public string $statusFilter = '';
    public int $perPage = 10;

    // Detail Modal
    public bool $showDetailModal = false;
    public ?AssistanceApplication $selectedApplication = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openDetail(int $applicationId): void
    {
        $userId = Auth::id();

        $application = AssistanceApplication::withoutGlobalScopes()
            ->with([
                'assistanceType',
                'donationProgram',
                'organization',
                'surveys.surveyor',
                'reviewer',
                'distributions.officer',
            ])
            ->whereHas('beneficiary', fn ($b) => $b->where('user_id', $userId))
            ->findOrFail($applicationId);

        $this->selectedApplication = $application;
        $this->showDetailModal = true;
    }

    public function render(): View
    {
        $userId = Auth::id();

        $beneficiary = Beneficiary::withoutGlobalScopes()->where('user_id', $userId)->first();

        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['assistanceType', 'donationProgram', 'organization'])
            ->whereHas('beneficiary', fn ($b) => $b->where('user_id', $userId))
            ->when(! empty($this->search), function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('application_code', 'like', $term)
                        ->orWhere('reason_of_need', 'like', $term)
                        ->orWhereHas('assistanceType', fn ($t) => $t->where('name', 'like', $term));
                });
            })
            ->when(! empty($this->statusFilter), function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->latest('id');

        $applications = $query->paginate($this->perPage);

        // Stats
        $baseStatQuery = AssistanceApplication::withoutGlobalScopes()->whereHas('beneficiary', fn ($b) => $b->where('user_id', $userId));
        $totalApplications = (clone $baseStatQuery)->count();
        $totalPending = (clone $baseStatQuery)->whereIn('status', [
            AssistanceApplication::STATUS_SUBMITTED,
            AssistanceApplication::STATUS_UNDER_REVIEW,
            AssistanceApplication::STATUS_NEED_REVISION,
            AssistanceApplication::STATUS_VERIFICATION,
        ])->count();
        $totalApproved = (clone $baseStatQuery)->whereIn('status', [
            AssistanceApplication::STATUS_APPROVED,
            AssistanceApplication::STATUS_WAITING_ALLOCATION,
            AssistanceApplication::STATUS_SCHEDULED,
            AssistanceApplication::STATUS_DISTRIBUTED,
            AssistanceApplication::STATUS_COMPLETED,
        ])->count();
        $totalSurvey = (clone $baseStatQuery)->whereIn('status', [
            AssistanceApplication::STATUS_SURVEY_SCHEDULED,
            AssistanceApplication::STATUS_SURVEY_COMPLETED,
            AssistanceApplication::STATUS_ASSESSMENT,
        ])->count();

        $statusLabels = AssistanceApplication::getStatusLabels();

        return view('livewire.beneficiary.my-applications', [
            'applications' => $applications,
            'beneficiary' => $beneficiary,
            'statusLabels' => $statusLabels,
            'totalApplications' => $totalApplications,
            'totalPending' => $totalPending,
            'totalApproved' => $totalApproved,
            'totalSurvey' => $totalSurvey,
        ]);
    }
}

