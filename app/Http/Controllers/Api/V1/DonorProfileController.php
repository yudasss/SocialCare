<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\UpdateDonorProfileRequest;
use App\Http\Requests\Donor\UploadAvatarRequest;
use App\Http\Resources\DonorHistoryResource;
use App\Http\Resources\DonorProfileResource;
use App\Services\DonorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DonorProfileController extends Controller
{
    public function __construct(
        protected DonorService $donorService
    ) {}

    /**
     * Menampilkan profil dan ringkasan statistik donatur saat ini.
     */
    public function show(Request $request): JsonResponse
    {
        $profileData = $this->donorService->getDonorProfile($request->user());

        return $this->successResponse(
            new DonorProfileResource($profileData),
            'Profil donatur berhasil diambil.'
        );
    }

    /**
     * Memperbarui profil dan kontak pribadi donatur.
     */
    public function update(UpdateDonorProfileRequest $request): JsonResponse
    {
        $this->donorService->updateDonorProfile($request->user(), $request->validated());
        $profileData = $this->donorService->getDonorProfile($request->user());

        return $this->successResponse(
            new DonorProfileResource($profileData),
            'Profil donatur berhasil diperbarui.'
        );
    }

    /**
     * Mengunggah avatar foto profil donatur.
     */
    public function uploadAvatar(UploadAvatarRequest $request): JsonResponse
    {
        $avatarUrl = $this->donorService->uploadAvatar($request->user(), $request->file('avatar'));

        return $this->successResponse(
            ['avatar_url' => $avatarUrl],
            'Avatar donatur berhasil diperbarui.'
        );
    }

    /**
     * Menampilkan riwayat donasi pengguna secara terpaginasi.
     */
    public function history(Request $request): JsonResponse
    {
        $paginated = $this->donorService->getDonorHistory(
            $request->user(),
            $request->only(['status', 'type', 'per_page'])
        );

        return response()->json([
            'success' => true,
            'message' => 'Riwayat donasi berhasil diambil.',
            'data' => DonorHistoryResource::collection($paginated->items()),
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
     * Menampilkan detail satu riwayat donasi milik donatur.
     */
    public function historyDetail(Request $request, string $code): JsonResponse
    {
        $donation = $this->donorService->getDonationDetail($request->user(), $code);

        return $this->successResponse(
            new DonorHistoryResource($donation),
            'Detail donasi berhasil diambil.'
        );
    }
}

