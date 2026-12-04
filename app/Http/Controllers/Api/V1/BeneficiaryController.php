<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Beneficiary\AssignWorkerRequest;
use App\Http\Requests\Beneficiary\CreateBeneficiaryRequest;
use App\Http\Requests\Beneficiary\UpdateBeneficiaryRequest;
use App\Http\Requests\Beneficiary\UpdateBeneficiaryStatusRequest;
use App\Http\Requests\Beneficiary\UploadBeneficiaryDocumentRequest;
use App\Http\Requests\Beneficiary\VerifyDocumentRequest;
use App\Http\Resources\BeneficiaryDocumentResource;
use App\Http\Resources\BeneficiaryResource;
use App\Models\Beneficiary;
use App\Models\BeneficiaryDocument;
use App\Services\BeneficiaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BeneficiaryController extends Controller
{
    public function __construct(
        protected BeneficiaryService $beneficiaryService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk model penerima bantuan.
     */
    protected function authorizeTenant(Beneficiary $beneficiary, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $beneficiary->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data penerima bantuan tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Menampilkan daftar penerima bantuan sosial.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $paginated = $this->beneficiaryService->listBeneficiaries($request->all(), $organizationId);

        return response()->json([
            'success' => true,
            'message' => 'Daftar penerima bantuan sosial berhasil diambil.',
            'data' => BeneficiaryResource::collection($paginated->items()),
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
     * Mendaftarkan penerima bantuan sosial baru.
     */
    public function store(CreateBeneficiaryRequest $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? (int) $request->input('organization_id', $user->organization_id)
            : (int) $user->organization_id;

        $beneficiary = $this->beneficiaryService->createBeneficiary($request->validated(), $organizationId);

        return $this->successResponse(
            new BeneficiaryResource($beneficiary),
            'Penerima bantuan sosial berhasil didaftarkan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail lengkap data penerima bantuan sosial.
     */
    public function show(Request $request, Beneficiary $beneficiary): JsonResponse
    {
        $this->authorizeTenant($beneficiary, $request);

        $beneficiary->load(['families', 'documents.verifiedByUser', 'assignedWorker', 'organization']);

        return $this->successResponse(
            new BeneficiaryResource($beneficiary),
            'Detail data penerima bantuan berhasil diambil.'
        );
    }

    /**
     * Memperbarui data penerima bantuan sosial.
     */
    public function update(UpdateBeneficiaryRequest $request, Beneficiary $beneficiary): JsonResponse
    {
        $this->authorizeTenant($beneficiary, $request);

        $updated = $this->beneficiaryService->updateBeneficiary($beneficiary, $request->validated());

        return $this->successResponse(
            new BeneficiaryResource($updated),
            'Data penerima bantuan berhasil diperbarui.'
        );
    }

    /**
     * Menugaskan Petugas Sosial lapangan.
     */
    public function assignWorker(AssignWorkerRequest $request, Beneficiary $beneficiary): JsonResponse
    {
        $this->authorizeTenant($beneficiary, $request);

        $updated = $this->beneficiaryService->assignWorker($beneficiary, (int) $request->input('worker_id'));

        return $this->successResponse(
            new BeneficiaryResource($updated),
            'Petugas sosial berhasil ditugaskan untuk penerima bantuan ini.'
        );
    }

    /**
     * Mengunggah berkas dokumen pendukung (KTP, KK, SKTM, dll).
     */
    public function uploadDocument(UploadBeneficiaryDocumentRequest $request, Beneficiary $beneficiary): JsonResponse
    {
        $this->authorizeTenant($beneficiary, $request);

        $doc = $this->beneficiaryService->uploadDocument(
            $beneficiary,
            $request->validated(),
            $request->file('file')
        );

        return $this->successResponse(
            new BeneficiaryDocumentResource($doc),
            'Dokumen pendukung penerima bantuan berhasil diunggah.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Memverifikasi dokumen pendukung penerima bantuan.
     */
    public function verifyDocument(VerifyDocumentRequest $request, BeneficiaryDocument $document): JsonResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $document->beneficiary->organization_id !== (int) $user->organization_id) {
            abort(404, 'Dokumen tidak ditemukan pada organisasi Anda.');
        }

        $verifiedDoc = $this->beneficiaryService->verifyDocument(
            $document,
            $user,
            $request->input('status'),
            $request->input('notes')
        );

        return $this->successResponse(
            new BeneficiaryDocumentResource($verifiedDoc),
            'Status verifikasi dokumen berhasil diperbarui.'
        );
    }

    /**
     * Memperbarui status verifikasi penerima bantuan.
     */
    public function updateStatus(UpdateBeneficiaryStatusRequest $request, Beneficiary $beneficiary): JsonResponse
    {
        $this->authorizeTenant($beneficiary, $request);

        $updated = $this->beneficiaryService->updateStatus($beneficiary, $request->input('status'));

        return $this->successResponse(
            new BeneficiaryResource($updated),
            'Status penerima bantuan berhasil diperbarui.'
        );
    }

    /**
     * Menghapus penerima bantuan (soft delete).
     */
    public function destroy(Request $request, Beneficiary $beneficiary): JsonResponse
    {
        $this->authorizeTenant($beneficiary, $request);

        $this->beneficiaryService->deleteBeneficiary($beneficiary);

        return $this->successResponse(
            null,
            'Data penerima bantuan berhasil dihapus.'
        );
    }
}

