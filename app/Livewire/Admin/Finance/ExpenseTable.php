<?php

namespace App\Livewire\Admin\Finance;

use App\Exceptions\BusinessException;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Organization;
use App\Services\FinancialService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ExpenseTable extends Component
{
    use WithFileUploads, WithPagination;

    /**
     * Filter & Pencarian.
     */
    public string $search = '';
    public string $statusFilter = '';
    public string $categoryFilter = '';
    public string $programFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?int $selectedOrgId = null;

    /**
     * Jumlah data per halaman.
     */
    public int $perPage = 10;

    /**
     * State Modal Pembuatan Pengeluaran Baru.
     */
    public bool $showCreateModal = false;
    public ?int $expense_category_id = null;
    public ?int $donation_program_id = null;
    public ?float $amount = null;
    public string $expense_date = '';
    public string $paid_to = '';
    public string $description = '';
    public mixed $receipt_file = null;
    public string $status = 'pending';

    /**
     * State Modal Pratinjau Berkas Bukti Nota / Kwitansi.
     */
    public bool $showReceiptModal = false;
    public ?string $viewingReceiptUrl = null;
    public ?string $viewingExpenseCode = null;

    /**
     * Query String untuk URL reaktif.
     */
    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'programFilter' => ['except' => ''],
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

        $this->expense_date = now()->toDateString();
    }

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

    public function updatingProgramFilter(): void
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
        $this->statusFilter = '';
        $this->categoryFilter = '';
        $this->programFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->can('finance.create') && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Anda tidak memiliki hak akses untuk mencatat pengeluaran.');
            return;
        }

        $this->resetErrorBag();
        $this->expense_category_id = null;
        $this->donation_program_id = null;
        $this->amount = null;
        $this->expense_date = now()->toDateString();
        $this->paid_to = '';
        $this->description = '';
        $this->receipt_file = null;
        $this->status = 'pending';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetErrorBag();
    }

    public function openReceiptModal(int $expenseId): void
    {
        $expense = Expense::findOrFail($expenseId);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->isSuperAdmin() && (int) $expense->organization_id !== (int) $user->organization_id) {
            session()->flash('error', 'Akses ditolak ke berkas pengeluaran lembaga lain.');
            return;
        }

        $this->viewingExpenseCode = $expense->expense_code;
        $this->viewingReceiptUrl = $expense->receipt_file_url;
        $this->showReceiptModal = true;
    }

    public function closeReceiptModal(): void
    {
        $this->showReceiptModal = false;
        $this->viewingReceiptUrl = null;
        $this->viewingExpenseCode = null;
    }

    public function saveExpense(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('finance.create') && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Anda tidak memiliki wewenang untuk mencatat pengeluaran.');
            return;
        }

        $this->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'donation_program_id' => ['nullable', 'integer', 'exists:donation_programs,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date'],
            'paid_to' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'status' => ['required', 'string', 'in:pending,approved'],
        ], [
            'expense_category_id.required' => 'Kategori pengeluaran wajib dipilih.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'paid_to.required' => 'Pihak penerima pembayaran wajib diisi.',
            'description.required' => 'Uraian pengeluaran wajib diisi.',
        ]);

        $targetOrgId = $user->isSuperAdmin() && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) $user->organization_id;

        // Validasi tenant kategori
        $category = ExpenseCategory::findOrFail((int) $this->expense_category_id);
        if ((int) $category->organization_id !== $targetOrgId) {
            $this->addError('expense_category_id', 'Kategori pengeluaran tidak sesuai dengan organisasi Anda.');
            return;
        }

        // Validasi tenant program jika diisi
        if ($this->donation_program_id) {
            $program = DonationProgram::findOrFail((int) $this->donation_program_id);
            if ((int) $program->organization_id !== $targetOrgId) {
                $this->addError('donation_program_id', 'Program donasi tidak sesuai dengan organisasi Anda.');
                return;
            }
        }

        // Cek saldo kas jika status langsung approved
        if ($this->status === 'approved') {
            $currentBalance = app(FinancialService::class)->getCurrentBalance($targetOrgId);
            if ($currentBalance < (float) $this->amount) {
                $formattedBal = number_format($currentBalance, 0, ',', '.');
                $formattedReq = number_format((float) $this->amount, 0, ',', '.');
                $this->addError('amount', "Saldo kas tidak mencukupi untuk pembayaran langsung (Saldo: Rp {$formattedBal}, Dibutuhkan: Rp {$formattedReq}). Pilih status 'Pending' untuk menunggu ketersediaan kas.");
                return;
            }
        }

        try {
            $financialService = app(FinancialService::class);
            $receiptUpload = $this->receipt_file instanceof UploadedFile ? $this->receipt_file : null;

            $expense = $financialService->createExpense([
                'organization_id' => $targetOrgId,
                'expense_category_id' => (int) $this->expense_category_id,
                'donation_program_id' => $this->donation_program_id ? (int) $this->donation_program_id : null,
                'amount' => (float) $this->amount,
                'expense_date' => $this->expense_date,
                'paid_to' => $this->paid_to,
                'description' => $this->description,
                'status' => $this->status,
            ], $user, $receiptUpload);

            session()->flash('success', "Pengeluaran {$expense->expense_code} sebesar Rp " . number_format((float) $expense->amount, 0, ',', '.') . " berhasil disimpan.");
            $this->closeCreateModal();
        } catch (BusinessException $e) {
            $this->addError('amount', $e->getMessage());
        }
    }

    public function approveExpense(int $expenseId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Anda tidak memiliki wewenang untuk menyetujui pengeluaran.');
            return;
        }

        $expense = Expense::findOrFail($expenseId);

        // Penegakan Aturan Maker-Checker (Segregation of Duties)
        if ((int) $expense->created_by === (int) $user->id && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Prinsip Maker-Checker: Anda adalah pembuat (Maker) pengeluaran ini, sehingga tidak dapat menyetujui (Checker) transaksi Anda sendiri. Persetujuan harus dilakukan oleh pimpinan atau pejabat berwenang lainnya.');
            return;
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $expense->organization_id !== (int) $user->organization_id) {
            session()->flash('error', 'Akses ditolak pada pengeluaran lembaga lain.');
            return;
        }

        try {
            app(FinancialService::class)->approveExpense($expense, $user);
            session()->flash('success', "Pengeluaran {$expense->expense_code} berhasil disetujui dan dibukukan ke buku kas.");
        } catch (BusinessException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deleteExpense(int $expenseId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->can('finance.create') && ! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Akses ditolak untuk menghapus pengeluaran.');
            return;
        }

        $expense = Expense::findOrFail($expenseId);

        // Penegakan Aturan Maker-Checker (Segregation of Duties)
        if ((int) $expense->created_by === (int) $user->id && ! $user->isSuperAdmin()) {
            session()->flash('error', 'Prinsip Maker-Checker: Anda adalah pembuat (Maker) pengeluaran ini, sehingga tidak dapat menyetujui (Checker) transaksi Anda sendiri. Persetujuan harus dilakukan oleh pimpinan atau pejabat berwenang lainnya.');
            return;
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $expense->organization_id !== (int) $user->organization_id) {
            session()->flash('error', 'Akses ditolak pada pengeluaran lembaga lain.');
            return;
        }

        app(FinancialService::class)->deleteExpense($expense, $user);
        session()->flash('success', "Catatan pengeluaran {$expense->expense_code} berhasil dihapus.");
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();

        $targetOrgId = $isSuperAdmin && $this->selectedOrgId
            ? (int) $this->selectedOrgId
            : (int) ($user->organization_id ?? 0);

        $query = Expense::with(['category', 'program:id,title,slug', 'creator:id,name'])
            ->where('organization_id', $targetOrgId);

        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }
        if (! empty($this->categoryFilter)) {
            $query->where('expense_category_id', (int) $this->categoryFilter);
        }
        if (! empty($this->programFilter)) {
            $query->where('donation_program_id', (int) $this->programFilter);
        }
        if (! empty($this->dateFrom)) {
            $query->whereDate('expense_date', '>=', $this->dateFrom);
        }
        if (! empty($this->dateTo)) {
            $query->whereDate('expense_date', '<=', $this->dateTo);
        }
        if (! empty($this->search)) {
            $s = '%' . $this->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('expense_code', 'like', $s)
                    ->orWhere('paid_to', 'like', $s)
                    ->orWhere('description', 'like', $s);
            });
        }

        $expenses = $query->latest('expense_date')->latest('id')->paginate($this->perPage);

        // Metrik Ringkas Pengeluaran
        $totalApproved = (float) Expense::where('organization_id', $targetOrgId)->where('status', 'approved')->sum('amount');
        $totalPending = (float) Expense::where('organization_id', $targetOrgId)->where('status', 'pending')->sum('amount');
        $countPending = Expense::where('organization_id', $targetOrgId)->where('status', 'pending')->count();
        $currentCashBalance = app(FinancialService::class)->getCurrentBalance($targetOrgId);

        // Data Kategori & Program Organisasi
        $categories = $targetOrgId > 0
            ? ExpenseCategory::where('organization_id', $targetOrgId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        $programs = $targetOrgId > 0
            ? DonationProgram::where('organization_id', $targetOrgId)->orderBy('title')->get(['id', 'title', 'collected_amount'])
            : collect();

        $organizations = $isSuperAdmin
            ? Organization::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.admin.finance.expense-table', [
            'expenses' => $expenses,
            'totalApproved' => $totalApproved,
            'totalPending' => $totalPending,
            'countPending' => $countPending,
            'currentCashBalance' => $currentCashBalance,
            'categories' => $categories,
            'programs' => $programs,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
            'targetOrgId' => $targetOrgId,
        ]);
    }
}

