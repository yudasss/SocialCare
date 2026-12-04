<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\CreateExpenseRequest;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\FinancialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    /**
     * Injeksi dependensi layanan keuangan & mutasi kas.
     */
    public function __construct(
        protected FinancialService $financialService
    ) {}

    /**
     * Menampilkan daftar catatan pengeluaran operasional yayasan / program.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul pengeluaran operasional.');
        }

        return view('admin.expenses.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan rincian detail catatan pengeluaran, bukti nota fisik, dan mutasi kas buku besar.
     */
    public function show(Request $request, Expense $expense): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian pengeluaran ini.');
        }

        // Anti-IDOR Check: Pastikan pengeluaran milik organisasi yang sama jika bukan Super Admin
        if (! $user->isSuperAdmin() && (int) $expense->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengeluaran tidak ditemukan pada organisasi Anda.');
        }

        $expense->load(['category', 'program', 'creator:id,name,email', 'transaction', 'organization']);

        return view('admin.expenses.show', [
            'expense' => $expense,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Mencatat pengeluaran operasional baru via web form POST.
     */
    public function store(CreateExpenseRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.create') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat catatan pengeluaran.');
        }

        $programId = $request->input('donation_program_id');
        if ($programId) {
            $program = DonationProgram::findOrFail((int) $programId);
            if (! $user->isSuperAdmin() && (int) $program->organization_id !== (int) $user->organization_id) {
                abort(404, 'Program donasi tidak ditemukan pada organisasi Anda.');
            }
        }

        $category = ExpenseCategory::findOrFail((int) $request->input('expense_category_id'));
        if (! $user->isSuperAdmin() && (int) $category->organization_id !== (int) $user->organization_id) {
            abort(404, 'Kategori pengeluaran tidak ditemukan pada organisasi Anda.');
        }

        try {
            $expense = $this->financialService->createExpense(
                $request->validated(),
                $user,
                $request->file('receipt_file')
            );

            return redirect()->route('admin.expenses.index')
                ->with('success', "Catatan pengeluaran {$expense->expense_code} sebesar Rp " . number_format((float) $expense->amount, 0, ',', '.') . " berhasil disimpan.");
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Menyetujui pengeluaran yang berstatus pending dan membukukan mutasi debit kas.
     */
    public function approve(Request $request, Expense $expense): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui pengeluaran operasional.');
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $expense->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengeluaran tidak ditemukan pada organisasi Anda.');
        }

        // Penegakan Aturan Maker-Checker (Segregation of Duties)
        if ((int) $expense->created_by === (int) $user->id && ! $user->isSuperAdmin()) {
            abort(403, 'Prinsip Maker-Checker: Pembuat pengeluaran tidak boleh menyetujui transaksinya sendiri.');
        }

        try {
            $this->financialService->approveExpense($expense, $user);

            return redirect()->back()
                ->with('success', "Pengeluaran {$expense->expense_code} berhasil disetujui dan saldo kas telah terdebit.");
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Menghapus catatan pengeluaran (soft delete).
     */
    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.create') && ! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus catatan pengeluaran.');
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $expense->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengeluaran tidak ditemukan pada organisasi Anda.');
        }

        $this->financialService->deleteExpense($expense, $user);

        return redirect()->route('admin.expenses.index')
            ->with('success', "Catatan pengeluaran {$expense->expense_code} berhasil dihapus.");
    }
}

