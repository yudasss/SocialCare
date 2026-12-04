<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\SearchDonorRequest;
use App\Http\Resources\AdminDonorResource;
use App\Http\Resources\DonorHistoryResource;
use App\Services\DonorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDonorController extends Controller
{
    public function __construct(
        protected DonorService $donorService
    ) {}

    /**
     * Menampilkan daftar dan pencarian donatur bagi Admin Organisasi / Super Admin.
     */
    public function index(SearchDonorRequest $request): JsonResponse
    {
        $organizationId = $request->user()->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $request->user()->organization_id;

        $paginated = $this->donorService->searchDonors($request->validated(), $organizationId);

        return response()->json([
            'success' => true,
            'message' => 'Daftar donatur berhasil diambil.',
            'data' => AdminDonorResource::collection($paginated->items()),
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
     * Menampilkan detail profil dan riwayat kontribusi donatur spesifik.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $organizationId = $request->user()->isSuperAdmin()
            ? null
            : $request->user()->organization_id;

        $result = $this->donorService->getDonorDetailForAdmin($id, $organizationId);
        $donor = $result['donor'];

        return $this->successResponse([
            'id' => $donor->id,
            'name' => $donor->name,
            'email' => $donor->email,
            'phone_number' => $donor->profile?->phone_number,
            'gender' => $donor->profile?->gender,
            'birth_date' => $donor->profile?->birth_date?->format('Y-m-d'),
            'address' => $donor->profile?->address,
            'city' => $donor->profile?->city,
            'province' => $donor->profile?->province,
            'avatar_url' => $donor->profile?->avatar_url,
            'bio' => $donor->profile?->bio,
            'summary' => $result['summary'],
            'recent_donations' => DonorHistoryResource::collection($result['recent_donations']),
            'registered_at' => $donor->created_at?->toIso8601String(),
        ], 'Detail data donatur berhasil diambil.');
    }
}

