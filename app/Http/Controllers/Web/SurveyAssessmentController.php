<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\RecordAssessmentRequest;
use App\Http\Requests\Assistance\RecordSurveyRequest;
use App\Models\AssistanceApplication;
use App\Models\BeneficiarySurvey;
use App\Services\SurveyAssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SurveyAssessmentController extends Controller
{
    /**
     * Injeksi dependensi layanan survei lapangan dan penilaian kelayakan.
     */
    public function __construct(
        protected SurveyAssessmentService $surveyService
    ) {}

    /**
     * Menampilkan direktori survei lapangan, penilaian kelayakan, dan antrean survei masuk.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('surveys.conduct') && ! $user->can('assessments.evaluate') && ! $user->can('applications.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul survei dan penilaian kelayakan.');
        }

        return view('admin.surveys.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan lembar rincian hasil survei lapangan dan dokumentasi foto.
     */
    public function show(Request $request, BeneficiarySurvey $survey): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('surveys.conduct') && ! $user->can('assessments.evaluate') && ! $user->can('applications.view') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian survei lapangan.');
        }

        $survey->load([
            'application.beneficiary.families',
            'application.assistanceType',
            'application.organization',
            'surveyor',
        ]);

        // Anti-IDOR: Jika bukan Super Admin, pastikan survei milik organisasi yang sama
        if (! $user->isSuperAdmin() && (int) $survey->application?->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data survei lapangan tidak ditemukan pada organisasi Anda.');
        }

        return view('admin.surveys.show', [
            'survey' => $survey,
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Mencatat hasil survei lapangan faktual petugas sosial via form web.
     */
    public function storeSurvey(RecordSurveyRequest $request, AssistanceApplication $application): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('surveys.conduct') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat hasil survei lapangan.');
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengajuan bantuan sosial tidak ditemukan.');
        }

        $photos = $request->file('photos', []);
        $this->surveyService->recordSurvey(
            $application,
            $user,
            $request->validated(),
            is_array($photos) ? $photos : [$photos]
        );

        return redirect()->route('admin.applications.show', $application)
            ->with('success', 'Hasil survei lapangan faktual berhasil dicatat dan status diperbarui menjadi surveyed.');
    }

    /**
     * Mencatat keputusan penilaian kelayakan formal (Assessor) via form web.
     */
    public function storeAssessment(RecordAssessmentRequest $request, AssistanceApplication $application): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('assessments.evaluate') && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat keputusan penilaian kelayakan.');
        }

        // Anti-IDOR Check
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengajuan bantuan sosial tidak ditemukan.');
        }

        $this->surveyService->recordAssessment(
            $application,
            $user,
            $request->validated()
        );

        return redirect()->route('admin.applications.show', $application)
            ->with('success', 'Penilaian kelayakan formal berhasil dicatat dan status permohonan berhasil diperbarui.');
    }
}

