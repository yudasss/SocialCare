<?php

namespace App\Livewire\Admin\Finance;

use App\Exceptions\BusinessException;
use App\Models\DonationProgram;
use App\Models\FundAllocation;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\PaymentReconciliation;
use App\Services\FinancialReconciliationService;
use App\Services\FinancialService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class FinancialOverview extends Component
{
    use WithPagination;

    /**
     * Tab aktif di tampilan: 'summary' | 'cash_flow' | 'allocations' | 'categories' | 'reconciliation'
     */
    public string $activeTab = 'summary';

    /**
     * State Modul Rekonsiliasi Keuangan Gateway.
     */
    public string $reconPeriodStart = '';
    public string $reconPeriodEnd = '';
    public ?array $reconPreview = null;
    public string $reconNotes = '';

    /**
     * Filter Organisasi (Khusus Super Admin Platform).
     */
    public ?int $selectedOrgId = null;

    /**
     * Filter Buku Kas & Mutasi Transaksi.
     */
    public string $typeFilter = '';
    public string $programFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $searchTx = '';

    /**
     * Filter Alokasi Dana Program.
     */
    public string $allocationProgramFilter = '';
    public string $searchAllocation = '';

    /**
     * Jumlah baris per halaman pagination.
     */
    public int $perPage = 10;

    /**
     * State Modal Buat Alokasi Dana Program Baru.
     */
    public bool $showAllocationModal = false;
    public ?int $allocation_program_id = null;
    public ?float $allocation_amount = null;
    public string $allocation_date = '';
    public string $allocation_purpose = '';
    public float $availableProgramFunds = 0.00;

    /**
     * Binding query string untuk navigasi URL yang bookmarkable.
     */
    protected $queryString = [
        'activeTab' => ['except' => 'summary'],
        'typeFilter' => ['except' => ''],
        'programFilter' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'searchTx' => ['except' => ''],
        'selectedOrgId' => ['except' => null],
    ];

    public function mount(?string $defaultTab = 'summary'): void
    {
        if ($defaultTab && in_array($defaultTab, ['summary', 'cash_flow', 'allocations', 'categories', 'reconciliation'], true)) {
            $this->activeTab = $defaultTab;
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->isSuperAdmin() && $user->organization_id) {
            $this->selectedOrgId = (int) $user->organization_id;
        } elseif ($user->isSuperAdmin() && ! $this->selectedOrgId) {
            $firstOrg = Organization::first();
            $this->selectedOrgId = $firstOrg ? (int) $firstOrg->id : null;
        }

        $this->allocation_date = now()->toDateString();
        $this->reconPeriodStart = now()->startOfMonth()->toDateString();
        $this->reconPeriodEnd = now()->toDateString();
    }

    public function switchTab(string $tab): void
    {
        if (in_array($tab, ['summary', 'cash_flow', 'allocations', 'categories', 'reconciliation'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function updatedSelectedOrgId(): void
    {
        $this->resetPage();
        $this->closeAllocationModal();
    }

    public function updatingSearchTx(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingProgramFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAllocationProgramFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->typeFilter = '';
        $this->programFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->searchTx = '';
        $this->allocationProgramFilter = '';
        $this->searchAllocation = '';
        $this->resetPage();
    }

    public function openAllocationModal(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->can('finance.create') && ! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Anda tidak memiliki hak akses untuk membuat alokasi dana program.');
            return;
        }

        $this->resetErrorBag();
        $this->allocation_program_id = null;
        $this->allocation_amount = null;
        $this->allocation_date = now()->toDateString();
        $this->allocation_purpose = '';
        $this->availableProgramFunds = 0.00;
        $this->showAllocationModal = true;
    }

    public function closeAllocationModal(): void
    {
        $this->showAllocationModal = false;
        $this->resetErrorBag();
    }

    public function updatedAllocationProgramId($value): void
    {
        if (! $value) {
            $this->availableProgramFunds = 0.00;
            return;
        }

        $program = DonationProgram::find((int) $value);
        if ($program) {
            $alreadyAllocated = (float) FundAllocation::where('donation_program_id', $program->id)->sum('allocated_amount');
            $this->availableProgramFunds = max(0.00, (float) $program->collected_amount - $alreadyAllocated);
        } else {
            $this->availableProgramFunds = 0.00;
        }
    }

    public function saveAllocation(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('finance.create') && ! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Akses ditolak untuk pembuatan alokasi dana.');
            return;
        }

        $this->validate([
            'allocation_program_id' => ['required', 'integer', 'exists:donation_programs,id'],
            'allocation_amount' => ['required', 'numeric', 'min:1'],
            'allocation_date' => ['required', 'date'],
            'allocation_purpose' => ['required', 'string', 'max:255'],
        ], [
            'allocation_program_id.required' => 'Program donasi sumber alokasi wajib dipilih.',
            'allocation_amount.required' => 'Nominal alokasi wajib diisi.',
            'allocation_amount.min' => 'Nominal alokasi minimal Rp 1.',
            'allocation_date.required' => 'Tanggal alokasi wajib diisi.',
            'allocation_purpose.required' => 'Tujuan peruntukan alokasi dana wajib diisi.',
        ]);

        $program = DonationProgram::findOrFail((int) $this->allocation_program_id);

        // Validasi tenant
        if (! $user->isSuperAdmin() && (int) $program->organization_id !== (int) $user->organization_id) {
            $this->addError('allocation_program_id', 'Program donasi bukan milik organisasi Anda.');
            return;
        }

        $alreadyAllocated = (float) FundAllocation::where('donation_program_id', $program->id)->sum('allocated_amount');
        $availableAmount = (float) $program->collected_amount - $alreadyAllocated;

        if ((float) $this->allocation_amount > $availableAmount) {
            $formattedAvail = number_format(max(0, $availableAmount), 0, ',', '.');
            $this->addError('allocation_amount', "Nominal melebihi sisa dana tersedia pada program ini (Tersedia: Rp {$formattedAvail}).");
            return;
        }

        try {
            $financialService = app(FinancialService::class);
            $allocation = $financialService->createAllocation([
                'donation_program_id' => $program->id,
                'allocated_amount' => (float) $this->allocation_amount,
                'allocation_date' => $this->allocation_date,
                'purpose' => $this->allocation_purpose,
            ], $user);

            session()->flash('success', "Alokasi dana {$allocation->allocation_code} sebesar Rp " . number_format((float) $allocation->allocated_amount, 0, ',', '.') . " berhasil disimpan.");
            $this->closeAllocationModal();
            $this->activeTab = 'allocations';
        } catch (BusinessException $e) {
            $this->addError('allocation_amount', $e->getMessage());
        }
    }

    /**
     * Menghitung preview kalkulasi rekonsiliasi antara pembayaran gateway dan buku besar kas.
     */
    public function calculateReconciliationPreview(): void
    {
        $this->validate([
            'reconPeriodStart' => ['required', 'date'],
            'reconPeriodEnd' => ['required', 'date', 'after_or_equal:reconPeriodStart'],
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $targetOrgId = $user->isSuperAdmin() && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) ($user->organization_id ?? 0);

        if (! $targetOrgId) {
            session()->flash('error', 'Silakan pilih organisasi terlebih dahulu.');
            return;
        }

        $this->reconPreview = app(FinancialReconciliationService::class)->previewReconciliation(
            $targetOrgId,
            $this->reconPeriodStart,
            $this->reconPeriodEnd
        );
    }

    /**
     * Memfinalisasi berita acara rekonsiliasi keuangan resmi oleh Bendahara.
     */
    public function commitReconciliation(): void
    {
        $this->validate([
            'reconPeriodStart' => ['required', 'date'],
            'reconPeriodEnd' => ['required', 'date', 'after_or_equal:reconPeriodStart'],
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $targetOrgId = $user->isSuperAdmin() && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) ($user->organization_id ?? 0);

        if (! $targetOrgId) {
            session()->flash('error', 'Silakan pilih organisasi terlebih dahulu.');
            return;
        }

        $record = app(FinancialReconciliationService::class)->commitReconciliation(
            $targetOrgId,
            $this->reconPeriodStart,
            $this->reconPeriodEnd,
            $user,
            $this->reconNotes
        );

        session()->flash('success', "Berita Acara Rekonsiliasi [{$record->reconciliation_code}] berhasil dibukukan dengan status " . strtoupper($record->status));
        $this->reconNotes = '';
        $this->calculateReconciliationPreview();
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        $targetOrgId = $isSuperAdmin && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) ($user->organization_id ?? 0);

        $financialService = app(FinancialService::class);

        // 1. Ringkasan Keuangan Utama (Summary KPIs)
        $summary = $targetOrgId > 0
            ? $financialService->getFinancialSummary($targetOrgId)
            : [
                'current_balance' => 0.00,
                'total_credit' => 0.00,
                'total_debit' => 0.00,
                'total_expenses' => 0.00,
                'total_allocations' => 0.00,
                'category_breakdown' => collect(),
            ];

        $netCashFlow = (float) $summary['total_credit'] - (float) $summary['total_debit'];

        // 2. Daftar Transaksi Buku Besar (Buku Kas)
        $txFilters = [
            'type' => $this->typeFilter,
            'donation_program_id' => $this->programFilter,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'search' => $this->searchTx,
        ];

        // Scoping user untuk list transactions
        $txQuery = FundTransaction::with(['program:id,title,slug', 'creator:id,name,email'])
            ->where('organization_id', $targetOrgId);

        if (! empty($this->typeFilter)) {
            $txQuery->where('type', $this->typeFilter);
        }
        if (! empty($this->programFilter)) {
            $txQuery->where('donation_program_id', (int) $this->programFilter);
        }
        if (! empty($this->dateFrom)) {
            $txQuery->whereDate('transaction_date', '>=', $this->dateFrom);
        }
        if (! empty($this->dateTo)) {
            $txQuery->whereDate('transaction_date', '<=', $this->dateTo);
        }
        if (! empty($this->searchTx)) {
            $search = '%' . $this->searchTx . '%';
            $txQuery->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        $transactions = $txQuery->latest('transaction_date')->latest('id')->paginate($this->perPage, ['*'], 'tx_page');

        // 3. Daftar Alokasi Dana Program
        $allocQuery = FundAllocation::with(['program:id,title,slug,collected_amount', 'approver:id,name'])
            ->where('organization_id', $targetOrgId);

        if (! empty($this->allocationProgramFilter)) {
            $allocQuery->where('donation_program_id', (int) $this->allocationProgramFilter);
        }
        if (! empty($this->searchAllocation)) {
            $search = '%' . $this->searchAllocation . '%';
            $allocQuery->where(function ($q) use ($search) {
                $q->where('allocation_code', 'like', $search)
                    ->orWhere('purpose', 'like', $search);
            });
        }

        $allocations = $allocQuery->latest('allocation_date')->latest('id')->paginate($this->perPage, ['*'], 'alloc_page');

        // 4. Data Tren Arus Kas 6 Bulan Terakhir untuk Chart.js
        $monthlyTrend = $this->getMonthlyCashFlowTrend($targetOrgId);

        // 5. Data Referensi Dropdown
        $programs = $targetOrgId > 0
            ? DonationProgram::where('organization_id', $targetOrgId)->orderBy('title')->get(['id', 'title', 'collected_amount'])
            : collect();

        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        // 6. Data Riwayat Rekonsiliasi Keuangan
        $reconciliations = PaymentReconciliation::with(['reconciler:id,name', 'organization:id,name'])
            ->where('organization_id', $targetOrgId)
            ->latest('id')
            ->paginate($this->perPage, ['*'], 'recon_page');

        return view('livewire.admin.finance.financial-overview', [
            'summary' => $summary,
            'netCashFlow' => $netCashFlow,
            'transactions' => $transactions,
            'allocations' => $allocations,
            'reconciliations' => $reconciliations,
            'programs' => $programs,
            'organizations' => $organizations,
            'monthlyTrend' => $monthlyTrend,
            'targetOrgId' => $targetOrgId,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    /**
     * Menghitung data agregat arus kas masuk (kredit) dan keluar (debit) per bulan (6 bulan terakhir).
     *
     * @return array{labels: list<string>, inflow: list<float>, outflow: list<float>}
     */
    protected function getMonthlyCashFlowTrend(int $orgId): array
    {
        $labels = [];
        $inflow = [];
        $outflow = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $year = $date->year;
            $month = $date->month;
            $monthLabel = $date->translatedFormat('M Y');

            $labels[] = $monthLabel;

            $credit = (float) FundTransaction::where('organization_id', $orgId)
                ->whereYear('transaction_date', $year)
                ->whereMonth('transaction_date', $month)
                ->whereIn('type', ['credit_donation', 'reversal'])
                ->sum('amount');

            $debit = (float) FundTransaction::where('organization_id', $orgId)
                ->whereYear('transaction_date', $year)
                ->whereMonth('transaction_date', $month)
                ->whereIn('type', ['debit_expense', 'debit_distribution'])
                ->sum('amount');

            $inflow[] = $credit;
            $outflow[] = $debit;
        }

        return [
            'labels' => $labels,
            'inflow' => $inflow,
            'outflow' => $outflow,
        ];
    }
}

