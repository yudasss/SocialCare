<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Injeksi layanan pembuatan laporan & ekspor.
     */
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Helper mendapatkan ID organisasi target dengan dukungan Super Admin.
     */
    protected function getTargetOrganizationId(Request $request): int
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isSuperAdmin() && $request->filled('organization_id')) {
            return (int) $request->input('organization_id');
        }

        if ($user->isSuperAdmin()) {
            $firstOrg = Organization::first();
            return $firstOrg ? (int) $firstOrg->id : 0;
        }

        return (int) $user->organization_id;
    }

    /**
     * Menampilkan dashboard utama Laporan Akuntabilitas & Transparansi Publik.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('reports.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul laporan akuntabilitas.');
        }

        $activeTab = $request->query('tab', 'donations');

        return view('admin.reports.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'defaultTab' => in_array($activeTab, ['donations', 'distributions', 'expenses', 'transparency'], true) ? $activeTab : 'donations',
        ]);
    }

    /**
     * Ekspor Laporan Transaksi Donasi ke format CSV.
     */
    public function exportDonations(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('reports.export') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan donasi.');
        }

        $orgId = $this->getTargetOrganizationId($request);
        if ($orgId <= 0) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        return $this->reportService->exportDonationsCsv($orgId, $request->all());
    }

    /**
     * Ekspor Laporan Distribusi Penyaluran Bantuan ke format CSV.
     */
    public function exportDistributions(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('reports.export') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan penyaluran bantuan.');
        }

        $orgId = $this->getTargetOrganizationId($request);
        if ($orgId <= 0) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        return $this->reportService->exportDistributionsCsv($orgId, $request->all());
    }

    /**
     * Ekspor Laporan Catatan Pengeluaran Kas ke format CSV.
     */
    public function exportExpenses(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('reports.export') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan pengeluaran kas.');
        }

        $orgId = $this->getTargetOrganizationId($request);
        if ($orgId <= 0) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        return $this->reportService->exportExpensesCsv($orgId, $request->all());
    }

    /**
     * Ekspor Laporan Arus Kas Jurnal Buku Besar ke format CSV.
     */
    public function exportCashFlow(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('reports.export') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan arus kas.');
        }

        $orgId = $this->getTargetOrganizationId($request);
        if ($orgId <= 0) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        return $this->reportService->exportCashFlowCsv($orgId, $request->all());
    }

    /**
     * Menampilkan lembar laporan akuntabilitas resmi ramah cetak (A4 @media print).
     */
    public function printReport(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('reports.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak lembar akuntabilitas.');
        }

        $orgId = $this->getTargetOrganizationId($request);
        $organization = Organization::findOrFail($orgId);

        $filters = $request->all();
        $donationReport = $this->reportService->getDonationReport($orgId, $filters);
        $distributionReport = $this->reportService->getDistributionReport($orgId, $filters);
        $expenseReport = $this->reportService->getExpenseReport($orgId, $filters);
        $cashFlowReport = $this->reportService->getCashFlowReport($orgId, $filters);

        $selectedProgram = null;
        if (! empty($filters['donation_program_id'])) {
            $selectedProgram = DonationProgram::where('organization_id', $orgId)
                ->find((int) $filters['donation_program_id']);
        }

        return view('admin.reports.print', [
            'organization' => $organization,
            'donationReport' => $donationReport,
            'distributionReport' => $distributionReport,
            'expenseReport' => $expenseReport,
            'cashFlowReport' => $cashFlowReport,
            'filters' => $filters,
            'selectedProgram' => $selectedProgram,
            'user' => $user,
        ]);
    }
}

