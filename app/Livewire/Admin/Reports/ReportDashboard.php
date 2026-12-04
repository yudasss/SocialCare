<?php

namespace App\Livewire\Admin\Reports;

use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\ReportService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ReportDashboard extends Component
{
    /**
     * Tab aktif laporan: 'donations', 'distributions', 'expenses', 'transparency'.
     */
    public string $activeTab = 'donations';

    /**
     * Filter laporan.
     */
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?int $donationProgramId = null;
    public string $typeFilter = '';
    public string $statusFilter = '';
    public string $channelFilter = '';
    public ?int $selectedOrgId = null;

    /**
     * Query String untuk URL reaktif.
     */
    protected $queryString = [
        'activeTab' => ['except' => 'donations'],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'donationProgramId' => ['except' => null],
        'typeFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'channelFilter' => ['except' => ''],
        'selectedOrgId' => ['except' => null],
    ];

    public function mount(string $defaultTab = 'donations'): void
    {
        $this->activeTab = in_array($defaultTab, ['donations', 'distributions', 'expenses', 'transparency'], true)
            ? $defaultTab
            : 'donations';

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->isSuperAdmin() && $user->organization_id) {
            $this->selectedOrgId = (int) $user->organization_id;
        } elseif ($user->isSuperAdmin() && ! $this->selectedOrgId) {
            $firstOrg = Organization::first();
            $this->selectedOrgId = $firstOrg ? (int) $firstOrg->id : null;
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['donations', 'distributions', 'expenses', 'transparency'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function resetFilters(): void
    {
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->donationProgramId = null;
        $this->typeFilter = '';
        $this->statusFilter = '';
        $this->channelFilter = '';
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        $targetOrgId = $isSuperAdmin && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) ($user->organization_id ?? 0);

        $reportService = app(ReportService::class);

        $filters = array_filter([
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'donation_program_id' => $this->donationProgramId,
            'type' => $this->typeFilter,
            'status' => $this->statusFilter,
            'channel' => $this->channelFilter,
        ]);

        $reportData = [];
        $organization = null;

        if ($targetOrgId > 0) {
            $organization = Organization::find($targetOrgId);

            if ($this->activeTab === 'donations') {
                $reportData = $reportService->getDonationReport($targetOrgId, $filters);
            } elseif ($this->activeTab === 'distributions') {
                $reportData = $reportService->getDistributionReport($targetOrgId, $filters);
            } elseif ($this->activeTab === 'expenses') {
                $reportData = $reportService->getExpenseReport($targetOrgId, $filters);
            } elseif ($this->activeTab === 'transparency') {
                if ($this->donationProgramId) {
                    $program = DonationProgram::where('organization_id', $targetOrgId)->find($this->donationProgramId);
                    $reportData = $program
                        ? $reportService->getProgramTransparency($program)
                        : $reportService->getOrganizationTransparency($organization);
                } else {
                    $reportData = $organization
                        ? $reportService->getOrganizationTransparency($organization)
                        : [];
                }
            }
        }

        $programs = $targetOrgId > 0
            ? DonationProgram::where('organization_id', $targetOrgId)->orderBy('title')->get(['id', 'title'])
            : collect();

        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.reports.report-dashboard', [
            'reportData' => $reportData,
            'organization' => $organization,
            'programs' => $programs,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
            'targetOrgId' => $targetOrgId,
        ]);
    }
}

