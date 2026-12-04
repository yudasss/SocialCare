<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundAllocation;
use App\Models\FundTransaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinancialService extends BaseService
{
    /**
     * Mengambil saldo kas kumulatif terakhir organisasi.
     */
    public function getCurrentBalance(int $organizationId): float
    {
        $lastTxn = FundTransaction::where('organization_id', $organizationId)
            ->latest('id')
            ->first();

        return $lastTxn ? (float) $lastTxn->balance_after : 0.00;
    }

    /**
     * Mencatat mutasi kas baru ke dalam buku besar (FundTransaction).
     */
    public function recordTransaction(
        int $organizationId,
        string $type,
        float $amount,
        string $description,
        User $actor,
        ?int $programId = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $transactionDate = null
    ): FundTransaction {
        $currentBalance = $this->getCurrentBalance($organizationId);

        // Perhitungan saldo berjalan (running balance)
        if (in_array($type, ['credit_donation'], true)) {
            $newBalance = $currentBalance + $amount;
        } elseif (in_array($type, ['debit_distribution', 'debit_expense'], true)) {
            if ($currentBalance < $amount) {
                $formattedBalance = number_format($currentBalance, 0, ',', '.');
                $formattedAmount = number_format($amount, 0, ',', '.');
                throw new BusinessException("Saldo kas organisasi tidak mencukupi untuk transaksi ini (Saldo: Rp {$formattedBalance}, Dibutuhkan: Rp {$formattedAmount}).");
            }
            $newBalance = $currentBalance - $amount;
        } elseif ($type === 'reversal') {
            // Reversal default: jika bernilai positif menambah kas
            $newBalance = $currentBalance + $amount;
        } else {
            $newBalance = $currentBalance;
        }

        $code = $this->generateTransactionCode();

        $transaction = FundTransaction::create([
            'organization_id' => $organizationId,
            'donation_program_id' => $programId,
            'created_by' => $actor->id,
            'transaction_code' => $code,
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $newBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'transaction_date' => $transactionDate ?? now(),
        ]);

        event(new \App\Events\LedgerEntryCreatedEvent($transaction));

        return $transaction;
    }

    /**
     * Menampilkan daftar mutasi buku besar kas.
     */
    public function listTransactions(array $filters = [], int $perPage = 15, ?User $actor = null): LengthAwarePaginator
    {
        $query = FundTransaction::with(['program:id,title,slug', 'creator:id,name,email']);

        if ($actor && ! $actor->isSuperAdmin() && $actor->organization_id) {
            $query->where('organization_id', $actor->organization_id);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', (int) $filters['donation_program_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        return $query->latest('id')->paginate($perPage);
    }

    /**
     * Membuat kategori pengeluaran baru.
     */
    public function createExpenseCategory(array $data, User $actor): ExpenseCategory
    {
        $orgId = $actor->isSuperAdmin() && isset($data['organization_id'])
            ? (int) $data['organization_id']
            : (int) $actor->organization_id;

        $exists = ExpenseCategory::where('organization_id', $orgId)
            ->where('code', $data['code'])
            ->exists();

        if ($exists) {
            throw new BusinessException("Kode kategori pengeluaran '{$data['code']}' sudah digunakan pada organisasi ini.");
        }

        return ExpenseCategory::create([
            'organization_id' => $orgId,
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * Menampilkan daftar kategori pengeluaran.
     */
    public function listExpenseCategories(array $filters = [], ?User $actor = null): Collection
    {
        $query = ExpenseCategory::query();

        if ($actor && ! $actor->isSuperAdmin() && $actor->organization_id) {
            $query->where('organization_id', $actor->organization_id);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Memperbarui kategori pengeluaran.
     */
    public function updateExpenseCategory(ExpenseCategory $category, array $data, User $actor): ExpenseCategory
    {
        $this->verifyOrganizationAccess($category->organization_id, $actor);

        if (isset($data['code']) && $data['code'] !== $category->code) {
            $exists = ExpenseCategory::where('organization_id', $category->organization_id)
                ->where('code', $data['code'])
                ->where('id', '!=', $category->id)
                ->exists();

            if ($exists) {
                throw new BusinessException("Kode kategori pengeluaran '{$data['code']}' sudah digunakan.");
            }
        }

        $category->update([
            'name' => $data['name'] ?? $category->name,
            'code' => isset($data['code']) ? strtoupper($data['code']) : $category->code,
            'description' => $data['description'] ?? $category->description,
        ]);

        return $category;
    }

    /**
     * Menghapus kategori pengeluaran.
     */
    public function deleteExpenseCategory(ExpenseCategory $category, User $actor): void
    {
        $this->verifyOrganizationAccess($category->organization_id, $actor);

        if ($category->expenses()->exists()) {
            throw new BusinessException('Kategori pengeluaran ini tidak dapat dihapus karena telah digunakan pada catatan pengeluaran.');
        }

        $category->delete();
    }

    /**
     * Mencatat pengeluaran operasional / program baru.
     */
    public function createExpense(
        array $data,
        User $actor,
        ?UploadedFile $receiptFile = null
    ): Expense {
        $orgId = $actor->isSuperAdmin() && isset($data['organization_id'])
            ? (int) $data['organization_id']
            : (int) $actor->organization_id;

        $amount = (float) $data['amount'];
        $status = $data['status'] ?? 'approved';
        $programId = ! empty($data['donation_program_id']) ? (int) $data['donation_program_id'] : null;

        // Validasi program milik organisasi
        if ($programId) {
            $program = DonationProgram::find($programId);
            if ($program && $program->organization_id !== $orgId) {
                throw new BusinessException('Program donasi tidak sesuai dengan organisasi Anda.');
            }
        }

        return DB::transaction(function () use (
            $orgId,
            $actor,
            $data,
            $amount,
            $status,
            $programId,
            $receiptFile
        ) {
            $expenseCode = $this->generateExpenseCode();

            $receiptPath = null;
            if ($receiptFile instanceof UploadedFile) {
                $receiptPath = $receiptFile->store("expenses/{$expenseCode}", 'public');
            }

            // Jika status pengeluaran langsung approved, periksa saldo dan catat debit di buku besar
            if ($status === 'approved') {
                $this->recordTransaction(
                    $orgId,
                    'debit_expense',
                    $amount,
                    "Pengeluaran [{$expenseCode}]: {$data['description']}",
                    $actor,
                    $programId,
                    'Expense',
                    null, // diisi setelah expense dibuat
                    $data['expense_date']
                );
            }

            $expense = Expense::create([
                'organization_id' => $orgId,
                'donation_program_id' => $programId,
                'expense_category_id' => (int) $data['expense_category_id'],
                'created_by' => $actor->id,
                'expense_code' => $expenseCode,
                'amount' => $amount,
                'expense_date' => $data['expense_date'],
                'paid_to' => $data['paid_to'],
                'description' => $data['description'],
                'receipt_file_path' => $receiptPath,
                'status' => $status,
            ]);

            // Sinkronkan reference_id di FundTransaction jika tadi dibuat
            if ($status === 'approved') {
                FundTransaction::where('transaction_code', 'like', 'TXN-%')
                    ->where('reference_type', 'Expense')
                    ->whereNull('reference_id')
                    ->latest('id')
                    ->first()
                    ?->update(['reference_id' => $expense->id]);
            }

            $loadedExpense = $expense->load(['category', 'program', 'creator:id,name,email']);

            // Rekam jejak audit aktivitas pencatatan pengeluaran
            app(AuditLogService::class)->log(
                'create',
                "Pencatatan pengeluaran baru [{$expenseCode}] sebesar Rp " . number_format($amount, 0, ',', '.'),
                $expense,
                ['amount' => $amount, 'paid_to' => $expense->paid_to, 'status' => $status],
                $actor
            );

            return $loadedExpense;
        });
    }

    /**
     * Menyetujui pengeluaran yang berstatus pending dan memotong saldo kas.
     * Menerapkan prinsip ketat Pemisahan Wewenang (Segregation of Duties / Maker-Checker):
     * Pembuat pengeluaran (Maker) TIDAK BOLEH menyetujui (Approve / Checker) transaksinya sendiri.
     */
    public function approveExpense(Expense $expense, User $actor): Expense
    {
        $this->verifyOrganizationAccess($expense->organization_id, $actor);

        if ($expense->status === 'approved') {
            throw new BusinessException('Pengeluaran ini sudah disetujui sebelumnya.');
        }

        // Penegakan Aturan Maker-Checker (Pencegahan Self-Approval)
        if ((int) $expense->created_by === (int) $actor->id && ! $actor->isSuperAdmin()) {
            throw new BusinessException('Prinsip Pemisahan Wewenang (Maker-Checker): Pembuat pengeluaran tidak boleh menyetujui transaksinya sendiri. Persetujuan harus dilakukan oleh pimpinan atau verifikator yang berwenang.');
        }

        return DB::transaction(function () use ($expense, $actor) {
            $this->recordTransaction(
                $expense->organization_id,
                'debit_expense',
                (float) $expense->amount,
                "Pengeluaran [{$expense->expense_code}]: {$expense->description}",
                $actor,
                $expense->donation_program_id,
                'Expense',
                $expense->id,
                $expense->expense_date?->toDateString()
            );

            $expense->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            // Rekam jejak audit aktivitas persetujuan pengeluaran
            app(AuditLogService::class)->log(
                'approve',
                "Persetujuan pengeluaran kas [{$expense->expense_code}] sebesar Rp " . number_format((float) $expense->amount, 0, ',', '.'),
                $expense,
                ['amount' => (float) $expense->amount, 'paid_to' => $expense->paid_to, 'approved_by' => $actor->id],
                $actor
            );

            return $expense->fresh(['category', 'program', 'creator:id,name,email', 'approver:id,name,email']);
        });
    }

    /**
     * Menolak pengeluaran operasional yang berstatus pending.
     */
    public function rejectExpense(Expense $expense, User $actor, string $reason): Expense
    {
        $this->verifyOrganizationAccess($expense->organization_id, $actor);

        if ($expense->status === 'approved') {
            throw new BusinessException('Pengeluaran yang sudah disetujui tidak dapat ditolak.');
        }

        if ((int) $expense->created_by === (int) $actor->id && ! $actor->isSuperAdmin()) {
            throw new BusinessException('Prinsip Pemisahan Wewenang (Maker-Checker): Pembuat pengeluaran tidak boleh menolak transaksinya sendiri.');
        }

        $expense->update([
            'status' => 'rejected',
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        app(AuditLogService::class)->log(
            'reject',
            "Penolakan pengeluaran kas [{$expense->expense_code}]: {$reason}",
            $expense,
            ['reason' => $reason, 'rejected_by' => $actor->id],
            $actor
        );

        return $expense->fresh(['category', 'program', 'creator:id,name,email', 'approver:id,name,email']);
    }

    /**
     * Menampilkan daftar pengeluaran dengan filter.
     */
    public function listExpenses(array $filters = [], int $perPage = 15, ?User $actor = null): LengthAwarePaginator
    {
        $query = Expense::with(['category', 'program:id,title,slug', 'creator:id,name,email']);

        if ($actor && ! $actor->isSuperAdmin() && $actor->organization_id) {
            $query->where('organization_id', $actor->organization_id);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['expense_category_id'])) {
            $query->where('expense_category_id', (int) $filters['expense_category_id']);
        }

        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', (int) $filters['donation_program_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expense_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expense_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('expense_code', 'like', $search)
                    ->orWhere('paid_to', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        return $query->latest('expense_date')->latest('id')->paginate($perPage);
    }

    /**
     * Menghapus catatan pengeluaran (soft delete).
     */
    public function deleteExpense(Expense $expense, User $actor): void
    {
        $this->verifyOrganizationAccess($expense->organization_id, $actor);
        $expense->delete();
    }

    /**
     * Mencatat alokasi dana dari program donasi.
     */
    public function createAllocation(array $data, User $actor): FundAllocation
    {
        $program = DonationProgram::findOrFail((int) $data['donation_program_id']);
        $this->verifyOrganizationAccess($program->organization_id, $actor);

        $allocatedAmount = (float) $data['allocated_amount'];
        $alreadyAllocated = (float) FundAllocation::where('donation_program_id', $program->id)->sum('allocated_amount');
        $availableAmount = (float) $program->collected_amount - $alreadyAllocated;

        if ($allocatedAmount > $availableAmount) {
            $formattedAvail = number_format(max(0, $availableAmount), 0, ',', '.');
            throw new BusinessException("Nominal alokasi melebihi sisa dana terkumpul pada program donasi ini (Tersedia: Rp {$formattedAvail}).");
        }

        $code = $this->generateAllocationCode();

        return FundAllocation::create([
            'organization_id' => $program->organization_id,
            'donation_program_id' => $program->id,
            'allocation_code' => $code,
            'allocated_amount' => $allocatedAmount,
            'allocation_date' => $data['allocation_date'],
            'purpose' => $data['purpose'],
            'approved_by' => $actor->id,
        ])->load(['program:id,title,slug,collected_amount', 'approver:id,name']);
    }

    /**
     * Menampilkan daftar alokasi dana program.
     */
    public function listAllocations(array $filters = [], int $perPage = 15, ?User $actor = null): LengthAwarePaginator
    {
        $query = FundAllocation::with(['program:id,title,slug,collected_amount', 'approver:id,name']);

        if ($actor && ! $actor->isSuperAdmin() && $actor->organization_id) {
            $query->where('organization_id', $actor->organization_id);
        }

        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', (int) $filters['donation_program_id']);
        }

        return $query->latest('allocation_date')->latest('id')->paginate($perPage);
    }

    /**
     * Mengambil ringkasan keuangan dan analitik kas organisasi.
     */
    public function getFinancialSummary(int $organizationId): array
    {
        $currentBalance = $this->getCurrentBalance($organizationId);

        $totalCredit = (float) FundTransaction::where('organization_id', $organizationId)
            ->whereIn('type', ['credit_donation', 'reversal'])
            ->sum('amount');

        $totalDebit = (float) FundTransaction::where('organization_id', $organizationId)
            ->whereIn('type', ['debit_expense', 'debit_distribution'])
            ->sum('amount');

        $totalExpenses = (float) Expense::where('organization_id', $organizationId)
            ->where('status', 'approved')
            ->sum('amount');

        $totalAllocations = (float) FundAllocation::where('organization_id', $organizationId)
            ->sum('allocated_amount');

        // Breakdown per kategori pengeluaran
        $categoryBreakdown = ExpenseCategory::where('organization_id', $organizationId)
            ->withSum(['expenses' => function ($q) {
                $q->where('status', 'approved');
            }], 'amount')
            ->get()
            ->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'code' => $cat->code,
                    'total_expense' => (float) ($cat->expenses_sum_amount ?? 0),
                ];
            });

        return [
            'current_balance' => $currentBalance,
            'total_credit' => $totalCredit,
            'total_debit' => $totalDebit,
            'total_expenses' => $totalExpenses,
            'total_allocations' => $totalAllocations,
            'category_breakdown' => $categoryBreakdown,
        ];
    }

    /**
     * Memeriksa otorisasi batas organisasi/tenant.
     */
    protected function verifyOrganizationAccess(int $resourceOrgId, User $actor): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        if ((int) $actor->organization_id !== $resourceOrgId) {
            throw new BusinessException('Akses ditolak: Anda tidak memiliki wewenang pada data organisasi ini.');
        }
    }

    protected function generateTransactionCode(): string
    {
        do {
            $code = 'TXN-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        } while (FundTransaction::where('transaction_code', $code)->exists());

        return $code;
    }

    protected function generateExpenseCode(): string
    {
        do {
            $code = 'EXP-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        } while (Expense::where('expense_code', $code)->exists());

        return $code;
    }

    protected function generateAllocationCode(): string
    {
        do {
            $code = 'ALC-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        } while (FundAllocation::where('allocation_code', $code)->exists());

        return $code;
    }
}

