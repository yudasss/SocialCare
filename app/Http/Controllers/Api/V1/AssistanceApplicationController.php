<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\CreateAssistanceApplicationRequest;
use App\Http\Requests\Assistance\ReviewAssistanceApplicationRequest;
use App\Http\Resources\AssistanceApplicationResource;
use App\Models\AssistanceApplication;
use App\Services\AssistanceApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssistanceApplicationController extends Controller
{
    public function __construct(
        protected AssistanceApplicationService $assistanceService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk pengajuan bantuan sosial.
     */
    protected function authorizeTenant(AssistanceApplication $application, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengajuan bantuan sosial tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Menampilkan daftar permohonan bantuan sosial masuk.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $paginated = $this->assistanceService->listApplications($request->all(), $organizationId, $user);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengajuan bantuan sosial berhasil diambil.',
            'data' => AssistanceApplicationResource::collection($paginated->items()),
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
     * Mendaftarkan pengajuan bantuan sosial baru oleh petugas/admin.
     */
    public function store(CreateAssistanceApplicationRequest $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? (int) $request->input('organization_id', $user->organization_id)
            : (int) $user->organization_id;

        $application = $this->assistanceService->createApplication(
            $request->validated(),
            $organizationId,
            $user
        );

        return $this->successResponse(
            new AssistanceApplicationResource($application),
            'Pengajuan bantuan sosial berhasil didaftarkan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail berkas pengajuan bantuan sosial.
     */
    public function show(Request $request, AssistanceApplication $application): JsonResponse
    {
        $this->authorizeTenant($application, $request);

        $application->load(['beneficiary.families', 'beneficiary.documents', 'assistanceType', 'donationProgram', 'reviewer']);

        return $this->successResponse(
            new AssistanceApplicationResource($application),
            'Detail pengajuan bantuan sosial berhasil diambil.'
        );
    }

    /**
     * Memperbarui status review pengajuan bantuan sosial.
     */
    public function review(ReviewAssistanceApplicationRequest $request, AssistanceApplication $application): JsonResponse
    {
        $this->authorizeTenant($application, $request);

        $reviewed = $this->assistanceService->reviewApplication(
            $application,
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            new AssistanceApplicationResource($reviewed),
            'Status peninjauan pengajuan bantuan sosial berhasil diperbarui.'
        );
    }
}

