<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\CreateDistributionRequest;
use App\Http\Requests\Assistance\UpdateDistributionStatusRequest;
use App\Http\Resources\AssistanceDistributionResource;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Services\AssistanceDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssistanceDistributionController extends Controller
{
    public function __construct(
        protected AssistanceDistributionService $distributionService
    ) {}

    /**
     * Menampilkan daftar seluruh transaksi penyaluran bantuan sosial.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $paginated = $this->distributionService->listDistributions($request->all(), $perPage, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Daftar penyaluran bantuan sosial berhasil dimuat.',
            'data' => AssistanceDistributionResource::collection($paginated->items()),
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
     * Menjadwalkan atau mencatat penyaluran bantuan baru untuk suatu permohonan.
     */
    public function store(CreateDistributionRequest $request, AssistanceApplication $application): JsonResponse
    {
        $distribution = $this->distributionService->scheduleOrRecordDistribution(
            $application,
            $request->user(),
            $request->validated(),
            $request->file('handover_proof'),
            $request->file('recipient_signature')
        );

        return $this->successResponse(
            new AssistanceDistributionResource($distribution),
            'Penyaluran bantuan sosial berhasil dijadwalkan / dicatat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail satu transaksi penyaluran bantuan sosial.
     */
    public function show(AssistanceDistribution $distribution, Request $request): JsonResponse
    {
        $detail = $this->distributionService->getDistributionDetail($distribution, $request->user());

        return $this->successResponse(
            new AssistanceDistributionResource($detail),
            'Detail penyaluran bantuan sosial berhasil dimuat.'
        );
    }

    /**
     * Memperbarui status penyaluran dan mengunggah dokumentasi serah terima / tanda tangan.
     */
    public function updateStatus(UpdateDistributionStatusRequest $request, AssistanceDistribution $distribution): JsonResponse
    {
        $updated = $this->distributionService->updateDistributionStatus(
            $distribution,
            $request->user(),
            $request->validated(),
            $request->file('handover_proof'),
            $request->file('recipient_signature')
        );

        return $this->successResponse(
            new AssistanceDistributionResource($updated),
            'Status penyaluran bantuan sosial berhasil diperbarui.'
        );
    }

    /**
     * Menampilkan daftar penyaluran bantuan sosial untuk pengajuan tertentu.
     */
    public function applicationDistributions(AssistanceApplication $application, Request $request): JsonResponse
    {
        $paginated = $this->distributionService->listDistributions(
            ['assistance_application_id' => $application->id],
            50,
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar penyaluran untuk pengajuan ini berhasil dimuat.',
            'data' => AssistanceDistributionResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }
}

