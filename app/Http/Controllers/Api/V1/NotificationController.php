<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Menampilkan daftar notifikasi in-app untuk pengguna yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = (int) $request->input('per_page', 15);
        $paginated = $this->notificationService->listUserNotifications($user, $perPage);
        $unreadCount = $this->notificationService->getUnreadCount($user);

        return response()->json([
            'success' => true,
            'message' => 'Daftar notifikasi berhasil dimuat.',
            'unread_count' => $unreadCount,
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Menandai satu notifikasi sebagai telah dibaca.
     */
    public function markAsRead(string $id, Request $request): JsonResponse
    {
        $this->notificationService->markAsRead($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi telah ditandai sebagai sudah dibaca.',
        ]);
    }

    /**
     * Menandai seluruh notifikasi sebagai telah dibaca.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $this->notificationService->markAllAsRead($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi telah ditandai sebagai sudah dibaca.',
        ]);
    }
}

