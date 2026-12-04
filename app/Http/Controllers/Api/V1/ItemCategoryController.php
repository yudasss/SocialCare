<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateItemCategoryRequest;
use App\Http\Requests\Donation\UpdateItemCategoryRequest;
use App\Http\Resources\ItemCategoryResource;
use App\Models\ItemCategory;
use App\Services\GoodsDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ItemCategoryController extends Controller
{
    public function __construct(
        protected GoodsDonationService $goodsDonationService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk kategori barang.
     */
    protected function authorizeTenant(ItemCategory $category, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $category->organization_id !== (int) $user->organization_id) {
            abort(404, 'Kategori barang tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Menampilkan daftar kategori barang donasi.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $categories = $this->goodsDonationService->listCategories($organizationId);

        return $this->successResponse(
            ItemCategoryResource::collection($categories),
            'Daftar kategori barang berhasil diambil.'
        );
    }

    /**
     * Membuat kategori barang baru.
     */
    public function store(CreateItemCategoryRequest $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? (int) $request->input('organization_id', $user->organization_id)
            : (int) $user->organization_id;

        $category = $this->goodsDonationService->createCategory($request->validated(), $organizationId);

        return $this->successResponse(
            new ItemCategoryResource($category),
            'Kategori barang donasi berhasil dibuat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail kategori barang.
     */
    public function show(Request $request, ItemCategory $itemCategory): JsonResponse
    {
        $this->authorizeTenant($itemCategory, $request);

        return $this->successResponse(
            new ItemCategoryResource($itemCategory),
            'Detail kategori barang berhasil diambil.'
        );
    }

    /**
     * Memperbarui kategori barang.
     */
    public function update(UpdateItemCategoryRequest $request, ItemCategory $itemCategory): JsonResponse
    {
        $this->authorizeTenant($itemCategory, $request);

        $updated = $this->goodsDonationService->updateCategory($itemCategory, $request->validated());

        return $this->successResponse(
            new ItemCategoryResource($updated),
            'Kategori barang donasi berhasil diperbarui.'
        );
    }

    /**
     * Menghapus kategori barang donasi.
     */
    public function destroy(Request $request, ItemCategory $itemCategory): JsonResponse
    {
        $this->authorizeTenant($itemCategory, $request);

        $this->goodsDonationService->deleteCategory($itemCategory);

        return $this->successResponse(
            null,
            'Kategori barang donasi berhasil dihapus.'
        );
    }
}

