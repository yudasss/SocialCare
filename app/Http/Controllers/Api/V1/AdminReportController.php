<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportFilterRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Helper mendapatkan ID organisasi berdasarkan aktor.
     */
    protected function getOrganizationId(ReportFilterRequest $request): int
    {
        $user = $request->user();

        if ($user->isSuperAdmin() && $request->filled('organization_id')) {
            return (int) $request->input('organization_id');
        }

        return (int) $user->organization_id;
    }

    /**
     * Menampilkan laporan arus kas (Cash Flow).
     */
    public function cashFlow(ReportFilterRequest $request): JsonResponse
    {
        $orgId = $this->getOrganizationId($request);
        $data = $this->reportService->getCashFlowReport($orgId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Laporan arus kas berhasil dimuat.',
            'data' => $data,
        ]);
    }

    /**
     * Menampilkan laporan donasi masuk (uang & barang).
     */
    public function donations(ReportFilterRequest $request): JsonResponse
    {
        $orgId = $this->getOrganizationId($request);
        $data = $this->reportService->getDonationReport($orgId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Laporan donasi berhasil dimuat.',
            'data' => $data,
        ]);
    }

    /**
     * Menampilkan laporan distribusi penyaluran bantuan sosial.
     */
    public function distributions(ReportFilterRequest $request): JsonResponse
    {
        $orgId = $this->getOrganizationId($request);
        $data = $this->reportService->getDistributionReport($orgId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Laporan penyaluran bantuan berhasil dimuat.',
            'data' => $data,
        ]);
    }

    /**
     * Menampilkan laporan catatan pengeluaran organisasi.
     */
    public function expenses(ReportFilterRequest $request): JsonResponse
    {
        $orgId = $this->getOrganizationId($request);
        $data = $this->reportService->getExpenseReport($orgId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Laporan pengeluaran berhasil dimuat.',
            'data' => $data,
        ]);
    }

    /**
     * Unduh berkas ekspor CSV arus kas.
     */
    public function exportCashFlow(ReportFilterRequest $request): StreamedResponse
    {
        $orgId = $this->getOrganizationId($request);

        return $this->reportService->exportCashFlowCsv($orgId, $request->validated());
    }

    /**
     * Unduh berkas ekspor CSV transaksi donasi.
     */
    public function exportDonations(ReportFilterRequest $request): StreamedResponse
    {
        $orgId = $this->getOrganizationId($request);

        return $this->reportService->exportDonationsCsv($orgId, $request->validated());
    }

    /**
     * Unduh berkas ekspor CSV distribusi bantuan sosial.
     */
    public function exportDistributions(ReportFilterRequest $request): StreamedResponse
    {
        $orgId = $this->getOrganizationId($request);

        return $this->reportService->exportDistributionsCsv($orgId, $request->validated());
    }

    /**
     * Unduh berkas ekspor CSV pengeluaran.
     */
    public function exportExpenses(ReportFilterRequest $request): StreamedResponse
    {
        $orgId = $this->getOrganizationId($request);

        return $this->reportService->exportExpensesCsv($orgId, $request->validated());
    }
}

