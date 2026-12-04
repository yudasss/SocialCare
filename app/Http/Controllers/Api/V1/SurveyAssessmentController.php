<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistance\RecordAssessmentRequest;
use App\Http\Requests\Assistance\RecordSurveyRequest;
use App\Http\Resources\BeneficiaryAssessmentResource;
use App\Http\Resources\BeneficiarySurveyResource;
use App\Models\AssistanceApplication;
use App\Services\SurveyAssessmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SurveyAssessmentController extends Controller
{
    public function __construct(
        protected SurveyAssessmentService $surveyService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk pengajuan bantuan sosial.
     */
    protected function authorizeTenant(AssistanceApplication $application, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $application->organization_id !== (int) $user->organization_id) {
            abort(404, 'Data pengajuan bantuan sosial tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Mencatat hasil survei lapangan petugas sosial.
     */
    public function storeSurvey(RecordSurveyRequest $request, AssistanceApplication $application): JsonResponse
    {
        $this->authorizeTenant($application, $request);

        $photos = $request->file('photos', []);
        $survey = $this->surveyService->recordSurvey(
            $application,
            $request->user(),
            $request->validated(),
            is_array($photos) ? $photos : [$photos]
        );

        return $this->successResponse(
            new BeneficiarySurveyResource($survey),
            'Hasil survei lapangan berhasil dicatat dan status pengajuan diperbarui menjadi surveyed.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan daftar survei lapangan pada pengajuan bantuan sosial ini.
     */
    public function listSurveys(Request $request, AssistanceApplication $application): JsonResponse
    {
        $this->authorizeTenant($application, $request);

        $surveys = $this->surveyService->getSurveys($application);

        return $this->successResponse(
            BeneficiarySurveyResource::collection($surveys),
            'Riwayat survei lapangan berhasil diambil.'
        );
    }

    /**
     * Mencatat keputusan penilaian kelayakan formal (Assessor).
     */
    public function storeAssessment(RecordAssessmentRequest $request, AssistanceApplication $application): JsonResponse
    {
        $this->authorizeTenant($application, $request);

        $assessment = $this->surveyService->recordAssessment(
            $application,
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            new BeneficiaryAssessmentResource($assessment),
            'Penilaian kelayakan formal berhasil dicatat dan status pengajuan diperbarui.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan daftar penilaian kelayakan formal pada pengajuan bantuan sosial ini.
     */
    public function listAssessments(Request $request, AssistanceApplication $application): JsonResponse
    {
        $this->authorizeTenant($application, $request);

        $assessments = $this->surveyService->getAssessments($application);

        return $this->successResponse(
            BeneficiaryAssessmentResource::collection($assessments),
            'Riwayat penilaian kelayakan formal berhasil diambil.'
        );
    }
}

