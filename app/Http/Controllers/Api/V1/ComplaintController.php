<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function __construct(
        protected ComplaintService $complaintService
    ) {}

    /**
     * Mengambil daftar tiket pengaduan (Admin).
     */
    public function index(Request $request): JsonResponse
    {
        $complaints = $this->complaintService->getComplaints(
            $request->all(),
            $request->user(),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar tiket pengaduan berhasil dimuat.',
            'data' => $complaints,
        ]);
    }

    /**
     * Menyampaikan tiket pengaduan baru (Publik / User).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'reporter_name' => ['required', 'string', 'max:150'],
            'reporter_email' => ['required', 'email', 'max:150'],
            'reporter_phone' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'string', 'in:donation_issue,distribution_fraud,service_quality,transparency,technical,other'],
            'subject' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'priority' => ['nullable', 'string', 'in:low,medium,high,urgent'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $complaint = $this->complaintService->createComplaint(
            $validated,
            $request->user(),
            $request->file('attachment')
        );

        return response()->json([
            'success' => true,
            'message' => 'Tiket pengaduan berhasil dibuat.',
            'data' => $complaint,
        ], 201);
    }

    /**
     * Menampilkan detail satu tiket pengaduan.
     */
    public function show(Complaint $complaint, Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && ! $user->isSuperAdmin() && $complaint->organization_id && (int) $complaint->organization_id !== (int) $user->organization_id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak pada tiket pengaduan yayasan lain.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail tiket pengaduan berhasil dimuat.',
            'data' => $complaint->load(['organization', 'user', 'handler']),
        ]);
    }

    /**
     * Memperbarui status penanganan dan catatan investigasi tiket pengaduan.
     */
    public function updateStatus(Complaint $complaint, Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $complaint->organization_id && (int) $complaint->organization_id !== (int) $user->organization_id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak pada tiket pengaduan yayasan lain.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:submitted,in_investigation,resolved,rejected'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $updated = $this->complaintService->updateStatus(
            $complaint,
            $validated['status'],
            $validated['resolution_notes'],
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pengaduan berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    /**
     * Melacak tiket pengaduan publik.
     */
    public function track(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'reporter_email' => ['required', 'email'],
        ]);

        $complaint = $this->complaintService->trackTicket(
            $validated['ticket_code'],
            $validated['reporter_email']
        );

        if (! $complaint) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket pengaduan tidak ditemukan atau email tidak sesuai.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status tiket pengaduan ditemukan.',
            'data' => $complaint,
        ]);
    }
}

