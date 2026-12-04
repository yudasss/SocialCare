<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __construct(
        protected AuditLogService $auditService
    ) {}

    /**
     * Menampilkan riwayat jejak audit (Audit Trail) sistem.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $paginated = $this->auditService->listLogs($request->all(), $perPage, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Daftar audit log aktivitas berhasil dimuat.',
            'data' => ActivityLogResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Menampilkan detail satu catatan audit log.
     */
    public function show(ActivityLog $activityLog, Request $request): JsonResponse
    {
        $user = $request->user();

        // Isolasi tenant
        if (! $user->isSuperAdmin() && $activityLog->organization_id && (int) $activityLog->organization_id !== (int) $user->organization_id) {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint atau sumber daya yang diminta tidak ditemukan.',
                'errors' => null,
            ], 404);
        }

        return $this->successResponse(
            new ActivityLogResource($activityLog->load(['user', 'organization'])),
            'Detail audit log berhasil dimuat.'
        );
    }
}

