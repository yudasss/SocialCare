<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\CreateFundAllocationRequest;
use App\Services\FinancialService;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    /**
     * Injeksi dependensi layanan keuangan dan pelaporan akuntabilitas.
     */
    public function __construct(
        protected FinancialService $financialService,
        protected ReportService $reportService
    ) {}

    /**
     * Menampilkan dashboard ringkasan keuangan, arus kas, dan alokasi dana program.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.view') && ! $user->can('reports.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul ringkasan keuangan dan transparansi.');
        }

        return view('admin.finance.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'defaultTab' => $request->query('tab', 'summary'),
        ]);
    }

    /**
     * Mengunduh ekspor laporan arus kas (Cash Flow) dalam format CSV.
     */
    public function exportCashFlow(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.view') && ! $user->can('reports.export') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan arus kas.');
        }

        $orgId = $user->isSuperAdmin() && $request->filled('organization_id')
            ? (int) $request->input('organization_id')
            : (int) $user->organization_id;

        return $this->reportService->exportCashFlowCsv($orgId, $request->all());
    }

    /**
     * Mencatat alokasi dana baru dari program donasi via web POST form.
     */
    public function storeAllocation(CreateFundAllocationRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('finance.create') && ! $user->can('finance.approve') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat alokasi dana program.');
        }

        $program = \App\Models\DonationProgram::findOrFail((int) $request->input('donation_program_id'));

        // Anti-IDOR Check: Pastikan program milik organisasi yang sama jika bukan Super Admin
        if (! $user->isSuperAdmin() && (int) $program->organization_id !== (int) $user->organization_id) {
            abort(404, 'Program donasi tidak ditemukan pada organisasi Anda.');
        }

        try {
            $allocation = $this->financialService->createAllocation(
                $request->validated(),
                $user
            );

            return redirect()->route('admin.finances.index', ['tab' => 'allocations'])
                ->with('success', "Alokasi dana {$allocation->allocation_code} sebesar Rp " . number_format((float) $allocation->allocated_amount, 0, ',', '.') . " berhasil disimpan.");
        } catch (\App\Exceptions\BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
