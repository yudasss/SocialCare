<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AssistanceApplication;
use App\Models\BeneficiaryAssessment;
use App\Models\BeneficiarySurvey;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SurveyAssessmentService extends BaseService
{
    /**
     * Mencatat hasil survei lapangan petugas sosial untuk suatu permohonan bantuan.
     *
     * @param  array<UploadedFile>  $photos
     */
    public function recordSurvey(
        AssistanceApplication $application,
        User $surveyor,
        array $data,
        array $photos = []
    ): BeneficiarySurvey {
        if (in_array($application->status, ['rejected', 'completed', 'distributed'], true)) {
            throw new BusinessException("Tidak dapat melakukan survei untuk pengajuan bantuan yang berstatus '{$application->status}'.");
        }

        $photoPaths = [];
        foreach ($photos as $file) {
            if ($file instanceof UploadedFile) {
                $photoPaths[] = $file->store("survey_photos/{$application->id}", 'public');
            }
        }

        $housingScore = (float) ($data['housing_score'] ?? 0.00);
        $economicScore = (float) ($data['economic_score'] ?? 0.00);
        $totalScore = isset($data['total_score'])
            ? (float) $data['total_score']
            : ($housingScore + $economicScore);

        return DB::transaction(function () use (
            $application,
            $surveyor,
            $data,
            $photoPaths,
            $housingScore,
            $economicScore,
            $totalScore
        ) {
            $survey = BeneficiarySurvey::create([
                'assistance_application_id' => $application->id,
                'surveyor_id' => $surveyor->id,
                'survey_date' => $data['survey_date'] ?? now()->toDateString(),
                'location_address' => $data['location_address'] ?? $application->beneficiary->address,
                'housing_score' => $housingScore,
                'economic_score' => $economicScore,
                'total_score' => $totalScore,
                'recommendation' => $data['recommendation'] ?? 'recommended',
                'field_findings' => $data['field_findings'],
                'survey_photos' => $photoPaths,
            ]);

            // Otomatis memperbarui status pengajuan menjadi surveyed
            $application->update([
                'status' => 'surveyed',
                'reviewed_by' => $surveyor->id,
            ]);

            return $survey->load(['surveyor:id,name,email', 'application.beneficiary']);
        });
    }

    /**
     * Mengambil riwayat seluruh survei lapangan pada suatu pengajuan bantuan.
     */
    public function getSurveys(AssistanceApplication $application): Collection
    {
        return $application->surveys()
            ->with(['surveyor:id,name,email'])
            ->latest('id')
            ->get();
    }

    /**
     * Mencatat keputusan penilaian kelayakan formal (Assessor).
     */
    public function recordAssessment(
        AssistanceApplication $application,
        User $assessor,
        array $data
    ): BeneficiaryAssessment {
        $decision = $data['eligibility_decision'];
        $finalScore = (float) $data['final_score'];

        return DB::transaction(function () use ($application, $assessor, $data, $decision, $finalScore) {
            $assessment = BeneficiaryAssessment::create([
                'assistance_application_id' => $application->id,
                'assessor_id' => $assessor->id,
                'final_score' => $finalScore,
                'eligibility_decision' => $decision,
                'assessment_summary' => $data['assessment_summary'],
                'assessed_at' => now(),
            ]);

            // Transisi status otomatis pada pengajuan bantuan sosial
            $appUpdate = [
                'reviewed_by' => $assessor->id,
                'reviewed_at' => now(),
                'officer_notes' => $data['assessment_summary'],
            ];

            if ($decision === 'eligible') {
                $appUpdate['status'] = 'approved';
                $appUpdate['approved_amount'] = isset($data['approved_amount'])
                    ? (float) $data['approved_amount']
                    : (float) $application->requested_amount;
            } elseif ($decision === 'ineligible') {
                $appUpdate['status'] = 'rejected';
                $appUpdate['rejection_reason'] = $data['assessment_summary'];
            } elseif ($decision === 'pending_data') {
                $appUpdate['status'] = 'in_review';
            }

            $application->update($appUpdate);

            return $assessment->load(['assessor:id,name,email', 'application.beneficiary']);
        });
    }

    /**
     * Mengambil riwayat seluruh penilaian kelayakan formal pada suatu pengajuan bantuan.
     */
    public function getAssessments(AssistanceApplication $application): Collection
    {
        return $application->assessments()
            ->with(['assessor:id,name,email'])
            ->latest('id')
            ->get();
    }
}

