<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\CreateAssistanceApplicationRequest;
use App\Http\Resources\AssistanceApplicationResource;
use App\Http\Resources\AssistanceDistributionResource;
use App\Models\AssistanceApplication;
use App\Models\Beneficiary;
use App\Services\AssistanceApplicationService;
use App\Services\AssistanceDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BeneficiaryApplicationController extends Controller
{
    public function __construct(
        protected AssistanceApplicationService $assistanceService
    ) {}

    /**
     * Menampilkan daftar permohonan bantuan sosial milik akun penerima bantuan saat ini.
     */
    public function myApplications(Request $request): JsonResponse
    {
        $user = $request->user();

        $paginated = $this->assistanceService->listApplications(
            $request->all(),
            null,
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pengajuan bantuan sosial berhasil diambil.',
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
     * Mengajukan permohonan bantuan sosial secara mandiri oleh penerima bantuan.
     */
    public function submit(CreateAssistanceApplicationRequest $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = (int) $request->input('organization_id');

        $application = $this->assistanceService->createApplication(
            $request->validated(),
            $organizationId,
            $user
        );

        return $this->successResponse(
            new AssistanceApplicationResource($application),
            'Permohonan bantuan sosial Anda berhasil diajukan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan daftar riwayat penyaluran bantuan sosial untuk pengajuan milik penerima bantuan.
     */
    public function distributions(AssistanceApplication $application, Request $request): JsonResponse
    {
        $user = $request->user();
        $distributions = app(AssistanceDistributionService::class)->getBeneficiaryDistributions($application, $user);

        return response()->json([
            'success' => true,
            'message' => 'Daftar riwayat penyaluran bantuan berhasil diambil.',
            'data' => AssistanceDistributionResource::collection($distributions),
        ]);
    }
}

