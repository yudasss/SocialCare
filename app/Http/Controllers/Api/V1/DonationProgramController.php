<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateDonationProgramRequest;
use App\Http\Requests\Donation\UpdateDonationProgramRequest;
use App\Http\Resources\DonationProgramResource;
use App\Models\DonationProgram;
use App\Services\DonationProgramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class DonationProgramController extends Controller
{
    public function __construct(
        protected DonationProgramService $donationService
    ) {}

    /**
     * Endpoint Publik: Menampilkan daftar program donasi aktif dan terpublikasi.
     */
    public function publicIndex(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 12);
        $programs = $this->donationService->listPublicPrograms($request->all(), $perPage);

        return $this->successResponse([
            'items' => DonationProgramResource::collection($programs->items()),
            'meta' => [
                'current_page' => $programs->currentPage(),
                'last_page' => $programs->lastPage(),
                'per_page' => $programs->perPage(),
                'total' => $programs->total(),
            ],
        ], 'Daftar program donasi publik berhasil diambil.');
    }

    /**
     * Endpoint Publik: Menampilkan detail program donasi berdasarkan slug.
     */
    public function publicShow(string $slug): JsonResponse
    {
        $program = Cache::remember("program:public:slug:{$slug}", 600, function () use ($slug) {
            return DonationProgram::withoutGlobalScopes()
                ->published()
                ->with(['category', 'organization'])
                ->where('slug', $slug)
                ->firstOrFail();
        });

        return $this->successResponse(
            new DonationProgramResource($program),
            'Detail program donasi berhasil diambil.'
        );
    }

    /**
     * Endpoint Admin: Menampilkan daftar seluruh program milik organisasi.
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $programs = $this->donationService->listAdminPrograms($request->user(), $request->all(), $perPage);

        return $this->successResponse([
            'items' => DonationProgramResource::collection($programs->items()),
            'meta' => [
                'current_page' => $programs->currentPage(),
                'last_page' => $programs->lastPage(),
                'per_page' => $programs->perPage(),
                'total' => $programs->total(),
            ],
        ], 'Daftar program donasi organisasi berhasil diambil.');
    }

    /**
     * Endpoint Admin: Membuat program donasi baru.
     */
    public function store(CreateDonationProgramRequest $request): JsonResponse
    {
        $program = $this->donationService->createProgram(
            $request->user(),
            $request->validated(),
            $request->file('featured_image')
        );

        return $this->successResponse(
            new DonationProgramResource($program->load('category')),
            'Program donasi berhasil dibuat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Endpoint Admin: Menampilkan detail program donasi internal.
     */
    public function show(DonationProgram $program): JsonResponse
    {
        return $this->successResponse(
            new DonationProgramResource($program->load(['category', 'creator'])),
            'Detail program donasi berhasil diambil.'
        );
    }

    /**
     * Endpoint Admin: Memperbarui data program donasi.
     */
    public function update(UpdateDonationProgramRequest $request, DonationProgram $program): JsonResponse
    {
        $updated = $this->donationService->updateProgram(
            $program,
            $request->validated(),
            $request->file('featured_image')
        );

        return $this->successResponse(
            new DonationProgramResource($updated->load('category')),
            'Program donasi berhasil diperbarui.'
        );
    }

    /**
     * Endpoint Admin: Mengubah status publikasi (Publish/Unpublish).
     */
    public function togglePublish(DonationProgram $program): JsonResponse
    {
        $updated = $this->donationService->togglePublish($program);
        $statusText = $updated->is_published ? 'dipublikasikan' : 'disembunyikan dari publik';

        return $this->successResponse(
            new DonationProgramResource($updated),
            "Program donasi berhasil {$statusText}."
        );
    }

    /**
     * Endpoint Admin: Mengubah status operasional (draft, active, completed, suspended).
     */
    public function updateStatus(Request $request, DonationProgram $program): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:draft,active,completed,suspended'],
        ]);

        $updated = $this->donationService->updateStatus($program, $request->input('status'));

        return $this->successResponse(
            new DonationProgramResource($updated),
            "Status program donasi berhasil diubah menjadi {$updated->status}."
        );
    }

    /**
     * Endpoint Admin: Menghapus program donasi (Soft delete).
     */
    public function destroy(DonationProgram $program): JsonResponse
    {
        $this->donationService->deleteProgram($program);

        return $this->successResponse(null, 'Program donasi berhasil dihapus.');
    }
}

