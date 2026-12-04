<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Beneficiary;
use App\Services\BeneficiaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BeneficiaryController extends Controller
{
    /**
     * Injeksi dependensi layanan penerima bantuan sosial.
     */
    public function __construct(
        protected BeneficiaryService $beneficiaryService
    ) {}

    /**
     * Menampilkan daftar direktori penerima bantuan sosial (mustahik) multi-tenant.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('beneficiaries.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul penerima bantuan sosial.');
        }

        return view('admin.beneficiaries.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan profil detail penerima bantuan, keluarga, dokumen, dan riwayat permohonan.
     */
    public function show(Request $request, Beneficiary $beneficiary): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('beneficiaries.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat detail penerima bantuan.');
        }

        // Anti-IDOR: Jika bukan super admin, pastikan penerima milik organisasi yang sama
        if (! $user->isSuperAdmin() && (int) $beneficiary->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data penerima bantuan tidak ditemukan pada organisasi Anda.');
        }

        $beneficiary->load([
            'families',
            'documents.verifiedByUser',
            'assignedWorker',
            'organization',
            'applications.assistanceType',
        ]);

        return view('admin.beneficiaries.show', [
            'beneficiary' => $beneficiary,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}

