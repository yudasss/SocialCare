<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\User;
use App\Services\DonorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonorController extends Controller
{
    /**
     * Injeksi layanan donatur.
     */
    public function __construct(
        protected DonorService $donorService
    ) {}

    /**
     * Menampilkan daftar direktori donatur terdaftar multi-tenant.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('donors.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul direktori donatur.');
        }

        return view('admin.donors.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan halaman profil detail dan riwayat kontribusi donatur.
     */
    public function show(Request $request, int $id): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('donors.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat detail donatur.');
        }

        $orgId = $user->isSuperAdmin() ? null : $user->organization_id;

        // Anti-IDOR: Jika bukan Super Admin, pastikan donatur pernah berdonasi ke organisasi terkait
        if (! $user->isSuperAdmin()) {
            $hasDonated = Donation::withoutGlobalScopes()
                ->where('user_id', $id)
                ->where('organization_id', $user->organization_id)
                ->exists();

            if (! $hasDonated) {
                abort(404, 'Data donatur tidak ditemukan pada organisasi Anda.');
            }
        }

        $result = $this->donorService->getDonorDetailForAdmin($id, $orgId);

        return view('admin.donors.show', [
            'donor' => $result['donor'],
            'summary' => $result['summary'],
            'recentDonations' => $result['recent_donations'],
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}

