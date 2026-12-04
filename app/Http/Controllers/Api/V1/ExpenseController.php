<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\CreateExpenseRequest;
use App\Http\Requests\Financial\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\FinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpenseController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    /**
     * Menampilkan daftar pengeluaran organisasi dengan filter dan paginasi.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $paginated = $this->financialService->listExpenses($request->all(), $perPage, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengeluaran berhasil dimuat.',
            'data' => ExpenseResource::collection($paginated->items()),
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
     * Mencatat pengeluaran operasional atau program baru.
     */
    public function store(CreateExpenseRequest $request): JsonResponse
    {
        $expense = $this->financialService->createExpense(
            $request->validated(),
            $request->user(),
            $request->file('receipt_file')
        );

        return $this->successResponse(
            new ExpenseResource($expense),
            'Catatan pengeluaran berhasil disimpan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail satu catatan pengeluaran.
     */
    public function show(Expense $expense): JsonResponse
    {
        return $this->successResponse(
            new ExpenseResource($expense->load(['category', 'program', 'creator:id,name,email'])),
            'Detail catatan pengeluaran berhasil dimuat.'
        );
    }

    /**
     * Menyetujui pengeluaran yang berstatus pending dan mendebit buku besar kas.
     */
    public function approve(Expense $expense, Request $request): JsonResponse
    {
        $approved = $this->financialService->approveExpense($expense, $request->user());

        return $this->successResponse(
            new ExpenseResource($approved),
            'Pengeluaran berhasil disetujui dan kas telah didebit.'
        );
    }

    /**
     * Menghapus catatan pengeluaran (soft delete).
     */
    public function destroy(Expense $expense, Request $request): JsonResponse
    {
        $this->financialService->deleteExpense($expense, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Catatan pengeluaran berhasil dihapus.',
        ]);
    }
}

