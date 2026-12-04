<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateDonationCategoryRequest;
use App\Http\Requests\Donation\UpdateDonationCategoryRequest;
use App\Http\Resources\DonationCategoryResource;
use App\Models\DonationCategory;
use App\Services\DonationProgramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DonationCategoryController extends Controller
{
    public function __construct(
        protected DonationProgramService $donationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $categories = $this->donationService->listCategories($request->user());

        return $this->successResponse(
            DonationCategoryResource::collection($categories),
            'Daftar kategori donasi berhasil diambil.'
        );
    }

    public function store(CreateDonationCategoryRequest $request): JsonResponse
    {
        $category = $this->donationService->createCategory($request->user(), $request->validated());

        return $this->successResponse(
            new DonationCategoryResource($category),
            'Kategori donasi berhasil ditambahkan.',
            Response::HTTP_CREATED
        );
    }

    public function show(DonationCategory $donationCategory): JsonResponse
    {
        return $this->successResponse(
            new DonationCategoryResource($donationCategory),
            'Detail kategori donasi berhasil diambil.'
        );
    }

    public function update(UpdateDonationCategoryRequest $request, DonationCategory $donationCategory): JsonResponse
    {
        $updated = $this->donationService->updateCategory($donationCategory, $request->validated());

        return $this->successResponse(
            new DonationCategoryResource($updated),
            'Kategori donasi berhasil diperbarui.'
        );
    }

    public function destroy(DonationCategory $donationCategory): JsonResponse
    {
        $this->donationService->deleteCategory($donationCategory);

        return $this->successResponse(null, 'Kategori donasi berhasil dihapus.');
    }
}
