<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\CreateOrganizationRequest;
use App\Http\Requests\Organization\UpdateOrganizationRequest;
use App\Http\Requests\Organization\UpdateOrganizationSettingsRequest;
use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrganizationController extends Controller
{
    public function __construct(
        protected OrganizationService $organizationService
    ) {}

    /**
     * Menampilkan daftar organisasi (Super Admin melihat semua, Admin Org melihat miliknya).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $organizations = $this->organizationService->listOrganizations($request->user(), $perPage);

        return $this->successResponse([
            'items' => OrganizationResource::collection($organizations->items()),
            'meta' => [
                'current_page' => $organizations->currentPage(),
                'last_page' => $organizations->lastPage(),
                'per_page' => $organizations->perPage(),
                'total' => $organizations->total(),
            ],
        ], 'Daftar organisasi berhasil diambil.');
    }

    /**
     * Mendaftarkan organisasi / yayasan baru (Khusus Super Admin Platform).
     */
    public function store(CreateOrganizationRequest $request): JsonResponse
    {
        $organization = $this->organizationService->createOrganization($request->validated());

        return $this->successResponse(
            new OrganizationResource($organization),
            'Organisasi / Yayasan berhasil didaftarkan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan detail profil organisasi tertentu.
     */
    public function show(Request $request, Organization $organization): JsonResponse
    {
        return $this->successResponse(
            new OrganizationResource($organization),
            'Detail profil organisasi berhasil diambil.'
        );
    }

    /**
     * Memperbarui profil, alamat, kontak, atau legalitas organisasi.
     */
    public function update(UpdateOrganizationRequest $request, Organization $organization): JsonResponse
    {
        $updated = $this->organizationService->updateOrganization($organization, $request->validated());

        return $this->successResponse(
            new OrganizationResource($updated),
            'Profil organisasi berhasil diperbarui.'
        );
    }

    /**
     * Memperbarui pengaturan khusus organisasi (JSON settings).
     */
    public function updateSettings(UpdateOrganizationSettingsRequest $request, Organization $organization): JsonResponse
    {
        $updated = $this->organizationService->updateSettings($organization, $request->validated('settings'));

        return $this->successResponse(
            new OrganizationResource($updated),
            'Pengaturan organisasi berhasil disimpan.'
        );
    }

    /**
     * Mengunggah logo organisasi.
     */
    public function uploadLogo(Request $request, Organization $organization): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
        ], [
            'logo.required' => 'File logo wajib diunggah.',
            'logo.image' => 'File harus berupa gambar.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
        ]);

        $updated = $this->organizationService->updateLogo($organization, $request->file('logo'));

        return $this->successResponse(
            new OrganizationResource($updated),
            'Logo organisasi berhasil diperbarui.'
        );
    }

    /**
     * Menghapus organisasi (Khusus Super Admin Platform).
     */
    public function destroy(Request $request, Organization $organization): JsonResponse
    {
        $this->organizationService->deleteOrganization($organization);

        return $this->successResponse(null, 'Organisasi berhasil dihapus.');
    }
}

