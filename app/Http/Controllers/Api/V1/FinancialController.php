<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\CreateFundAllocationRequest;
use App\Http\Requests\Financial\ManualTransactionRequest;
use App\Http\Resources\FundAllocationResource;
use App\Http\Resources\FundTransactionResource;
use App\Services\FinancialReconciliationService;
use App\Services\FinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FinancialController extends Controller
{
    public function __construct(
        protected FinancialService $financialService,
        protected FinancialReconciliationService $reconciliationService
    ) {}

    /**
     * Menampilkan ringkasan keuangan dan analitik kas organisasi.
     */
    public function summary(Request $request): JsonResponse
    {
        $orgId = $request->user()->isSuperAdmin() && $request->filled('organization_id')
            ? (int) $request->input('organization_id')
            : (int) $request->user()->organization_id;

        $summary = $this->financialService->getFinancialSummary($orgId);

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan keuangan berhasil dimuat.',
            'data' => $summary,
        ]);
    }

    /**
     * Menampilkan riwayat transaksi buku besar keuangan kas.
     */
    public function transactions(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $paginated = $this->financialService->listTransactions($request->all(), $perPage, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Daftar transaksi buku besar kas berhasil dimuat.',
            'data' => FundTransactionResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'has_more_pages' => $paginated->hasMorePages(),
            ],
        ]);
    }

    /**
     * Mencatat transaksi kas secara manual ke dalam buku besar.
     */
    public function recordManualTransaction(ManualTransactionRequest $request): JsonResponse
    {
        $user = $request->user();
        $orgId = $user->isSuperAdmin() && $request->filled('organization_id')
            ? (int) $request->input('organization_id')
            : (int) $user->organization_id;

        $tx = $this->financialService->recordTransaction(
            $orgId,
            $request->input('type'),
            (float) $request->input('amount'),
            $request->input('description'),
            $user,
            $request->input('donation_program_id'),
            null,
            null,
            $request->input('transaction_date')
        );

        return $this->successResponse(
            new FundTransactionResource($tx),
            'Transaksi buku besar kas berhasil dicatat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan daftar alokasi dana program donasi.
     */
    public function allocations(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $paginated = $this->financialService->listAllocations($request->all(), $perPage, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Daftar alokasi dana program berhasil dimuat.',
            'data' => FundAllocationResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Membuat alokasi dana dari program donasi.
     */
    public function createAllocation(CreateFundAllocationRequest $request): JsonResponse
    {
        $allocation = $this->financialService->createAllocation(
            $request->validated(),
            $request->user()
        );

        return $this->successResponse(
            new FundAllocationResource($allocation),
            'Alokasi dana program berhasil dicatat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menghitung preview kalkulasi rekonsiliasi antara pembayaran gateway dan buku kas.
     */
    public function reconciliationPreview(Request $request): JsonResponse
    {
        $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $user = $request->user();
        $orgId = $user->isSuperAdmin() && $request->filled('organization_id')
            ? (int) $request->input('organization_id')
            : (int) $user->organization_id;

        $preview = $this->reconciliationService->previewReconciliation(
            $orgId,
            $request->input('period_start'),
            $request->input('period_end')
        );

        return response()->json([
            'success' => true,
            'message' => 'Kalkulasi rekonsiliasi berhasil dimuat.',
            'data' => $preview,
        ]);
    }

    /**
     * Memfinalisasi berita acara rekonsiliasi keuangan resmi oleh Bendahara.
     */
    public function commitReconciliation(Request $request): JsonResponse
    {
        $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $orgId = $user->isSuperAdmin() && $request->filled('organization_id')
            ? (int) $request->input('organization_id')
            : (int) $user->organization_id;

        $record = $this->reconciliationService->commitReconciliation(
            $orgId,
            $request->input('period_start'),
            $request->input('period_end'),
            $user,
            $request->input('notes')
        );

        return response()->json([
            'success' => true,
            'message' => 'Berita acara rekonsiliasi berhasil difinalisasi.',
            'data' => $record,
        ], Response::HTTP_CREATED);
    }
}

