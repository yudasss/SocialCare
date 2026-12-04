<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Menampilkan dashboard rekam jejak aktivitas audit sistem (Audit Trail).
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('audit.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memeriksa rekaman audit trail sistem.');
        }

        return view('admin.audit-logs.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan rincian inspeksi detail satu catatan rekaman audit log.
     */
    public function show(Request $request, ActivityLog $activityLog): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('audit.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memeriksa rincian audit log ini.');
        }

        // Anti-IDOR: Pastikan log aktivitas milik organisasi pengguna jika bukan Super Admin
        if (! $user->isSuperAdmin() && $activityLog->organization_id && (int) $activityLog->organization_id !== (int) $user->organization_id) {
            abort(404, 'Catatan audit log tidak ditemukan pada organisasi Anda.');
        }

        $activityLog->load(['user:id,name,email', 'organization:id,name']);

        return view('admin.audit-logs.show', [
            'activityLog' => $activityLog,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}

