<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\ExpenseCategoryRequest;
use App\Http\Resources\ExpenseCategoryResource;
use App\Models\ExpenseCategory;
use App\Services\FinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpenseCategoryController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    /**
     * Menampilkan daftar seluruh kategori pengeluaran organisasi.
     */
    public function index(Request $request): JsonResponse
    {
        $categories = $this->financialService->listExpenseCategories($request->all(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Daftar kategori pengeluaran berhasil dimuat.',
            'data' => ExpenseCategoryResource::collection($categories),
        ]);
    }

    /**
     * Menyimpan kategori pengeluaran baru.
     */
    public function store(ExpenseCategoryRequest $request): JsonResponse
    {
        $category = $this->financialService->createExpenseCategory($request->validated(), $request->user());

        return $this->successResponse(
            new ExpenseCategoryResource($category),
            'Kategori pengeluaran berhasil ditambahkan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail satu kategori pengeluaran.
     */
    public function show(ExpenseCategory $expenseCategory): JsonResponse
    {
        return $this->successResponse(
            new ExpenseCategoryResource($expenseCategory),
            'Detail kategori pengeluaran berhasil dimuat.'
        );
    }

    /**
     * Memperbarui kategori pengeluaran.
     */
    public function update(ExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): JsonResponse
    {
        $updated = $this->financialService->updateExpenseCategory(
            $expenseCategory,
            $request->validated(),
            $request->user()
        );

        return $this->successResponse(
            new ExpenseCategoryResource($updated),
            'Kategori pengeluaran berhasil diperbarui.'
        );
    }

    /**
     * Menghapus kategori pengeluaran.
     */
    public function destroy(ExpenseCategory $expenseCategory, Request $request): JsonResponse
    {
        $this->financialService->deleteExpenseCategory($expenseCategory, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Kategori pengeluaran berhasil dihapus.',
        ]);
    }
}

