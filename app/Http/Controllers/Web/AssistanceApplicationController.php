<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\ReviewAssistanceApplicationRequest;
use App\Models\AssistanceApplication;
use App\Services\AssistanceApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistanceApplicationController extends Controller
{
    /**
     * Injeksi dependensi layanan pengajuan bantuan sosial.
     */
    public function __construct(
        protected AssistanceApplicationService $assistanceService
    ) {}

    /**
     * Menampilkan daftar permohonan bantuan sosial masuk (multi-tenant).
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('applications.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul permohonan bantuan sosial.');
        }

        return view('admin.applications.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan berkas detail permohonan bantuan sosial, verifikasi berkas, survei, dan approval.
     */
    public function show(Request $request, AssistanceApplication $application): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('applications.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian pengajuan bantuan ini.');
        }

        // Anti-IDOR: Jika bukan Super Admin, pastikan pengajuan milik organisasi yang sama
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan pada organisasi Anda.');
        }

        $application->load([
            'organization',
            'beneficiary.families',
            'beneficiary.documents.verifiedByUser',
            'beneficiary.assignedWorker',
            'assistanceType',
            'donationProgram',
            'reviewer',
            'surveys.surveyor',
            'assessments.assessor',
            'distributions.officer',
        ]);

        return view('admin.applications.show', [
            'application' => $application,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Memproses review dan approval berkas permohonan bantuan sosial via web form.
     */
    public function review(ReviewAssistanceApplicationRequest $request, AssistanceApplication $application): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('applications.review') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menelaah dan menyetujui pengajuan bantuan.');
        }

        // Anti-IDOR
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan pada organisasi Anda.');
        }

        $this->assistanceService->reviewApplication($application, $user, $request->validated());

        return redirect()->route('admin.applications.show', $application)
            ->with('success', "Status review pengajuan bantuan {$application->application_code} berhasil diperbarui.");
    }
}

