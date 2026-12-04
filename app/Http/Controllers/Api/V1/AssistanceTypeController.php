<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\CreateAssistanceTypeRequest;
use App\Http\Requests\Assistance\UpdateAssistanceTypeRequest;
use App\Http\Resources\AssistanceTypeResource;
use App\Models\AssistanceType;
use App\Services\AssistanceApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssistanceTypeController extends Controller
{
    public function __construct(
        protected AssistanceApplicationService $assistanceService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk jenis bantuan sosial.
     */
    protected function authorizeTenant(AssistanceType $type, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $type->organization_id !== (int) $user->organization_id) {
            abort(404, 'Jenis bantuan sosial tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Menampilkan daftar jenis bantuan sosial.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $onlyActive = ! $request->has('include_inactive');
        $types = $this->assistanceService->listTypes($organizationId, $onlyActive);

        return $this->successResponse(
            AssistanceTypeResource::collection($types),
            'Daftar jenis bantuan sosial berhasil diambil.'
        );
    }

    /**
     * Membuat jenis bantuan sosial baru.
     */
    public function store(CreateAssistanceTypeRequest $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? (int) $request->input('organization_id', $user->organization_id)
            : (int) $user->organization_id;

        $type = $this->assistanceService->createType($request->validated(), $organizationId);

        return $this->successResponse(
            new AssistanceTypeResource($type),
            'Jenis bantuan sosial berhasil dibuat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail jenis bantuan sosial.
     */
    public function show(Request $request, AssistanceType $assistanceType): JsonResponse
    {
        $this->authorizeTenant($assistanceType, $request);

        return $this->successResponse(
            new AssistanceTypeResource($assistanceType),
            'Detail jenis bantuan sosial berhasil diambil.'
        );
    }

    /**
     * Memperbarui jenis bantuan sosial.
     */
    public function update(UpdateAssistanceTypeRequest $request, AssistanceType $assistanceType): JsonResponse
    {
        $this->authorizeTenant($assistanceType, $request);

        $updated = $this->assistanceService->updateType($assistanceType, $request->validated());

        return $this->successResponse(
            new AssistanceTypeResource($updated),
            'Jenis bantuan sosial berhasil diperbarui.'
        );
    }

    /**
     * Menghapus jenis bantuan sosial.
     */
    public function destroy(Request $request, AssistanceType $assistanceType): JsonResponse
    {
        $this->authorizeTenant($assistanceType, $request);

        $this->assistanceService->deleteType($assistanceType);

        return $this->successResponse(
            null,
            'Jenis bantuan sosial berhasil dihapus.'
        );
    }
}

