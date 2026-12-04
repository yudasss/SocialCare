<?php

namespace App\Livewire\Admin\Assistance;

use App\Models\AssistanceApplication;
use App\Models\BeneficiaryAssessment;
use App\Models\BeneficiarySurvey;
use App\Models\Organization;
use App\Models\User;
use App\Services\SurveyAssessmentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class SurveyAssessmentIndex extends Component
{
    use WithFileUploads, WithPagination;

    // Tab Aktif: 'surveys', 'assessments', 'pending_queue'
    public string $activeTab = 'surveys';

    // Filter & Pencarian
    public string $search = '';
    public string $recommendationFilter = '';
    public string $decisionFilter = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Input Survei Lapangan Faktual
    public bool $showSurveyModal = false;
    public ?int $surveyApplicationId = null;
    public ?string $surveyApplicationCode = null;
    public ?string $surveyBeneficiaryName = null;
    public string $surveyDate = '';
    public string $locationAddress = '';
    public float $housingScore = 30.00;
    public float $economicScore = 40.00;
    public string $recommendation = 'recommended';
    public string $fieldFindings = '';
    public array $photos = [];

    // Modal Input Penilaian Kelayakan Formal (Assessment)
    public bool $showAssessmentModal = false;
    public ?int $assessmentApplicationId = null;
    public ?string $assessmentApplicationCode = null;
    public ?string $assessmentBeneficiaryName = null;
    public float $finalScore = 75.00;
    public string $eligibilityDecision = 'eligible';
    public string $assessmentSummary = '';
    public ?float $approvedAmount = null;
    public ?float $requestedAmount = null;

    // Modal Pratinjau Cepat Hasil Survei & Foto
    public bool $showQuickSurveyModal = false;
    public ?int $quickSurveyId = null;
    public ?string $quickAppCode = null;
    public ?string $quickBeneficiaryName = null;
    public ?string $quickSurveyorName = null;
    public ?string $quickSurveyDate = null;
    public ?string $quickLocationAddress = null;
    public ?float $quickHousingScore = null;
    public ?float $quickEconomicScore = null;
    public ?float $quickTotalScore = null;
    public ?string $quickRecommendation = null;
    public ?string $quickFieldFindings = null;
    public array $quickPhotos = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingActiveTab(): void
    {
        $this->resetPage();
    }

    public function updatingRecommendationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDecisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingOrganizationFilter(): void
    {
        $this->resetPage();
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'recommendationFilter',
            'decisionFilter',
            'organizationFilter',
        ]);
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    /**
     * Membuka modal input survei lapangan faktual.
     */
    public function openSurveyModal(?int $applicationId = null): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('surveys.conduct') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat survei lapangan.');
        }

        $this->resetErrorBag();
        $this->surveyDate = now()->toDateString();
        $this->housingScore = 30.00;
        $this->economicScore = 40.00;
        $this->recommendation = 'recommended';
        $this->fieldFindings = '';
        $this->photos = [];

        if ($applicationId) {
            $app = AssistanceApplication::withoutGlobalScopes()
                ->with('beneficiary')
                ->findOrFail($applicationId);

            // Anti-IDOR Check
            if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
                abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
            }

            $this->surveyApplicationId = $app->id;
            $this->surveyApplicationCode = $app->application_code;
            $this->surveyBeneficiaryName = $app->beneficiary?->full_name ?? '-';
            $this->locationAddress = $app->beneficiary?->address ?? '';
        } else {
            $this->surveyApplicationId = null;
            $this->surveyApplicationCode = null;
            $this->surveyBeneficiaryName = null;
            $this->locationAddress = '';
        }

        $this->showSurveyModal = true;
    }

    public function closeSurveyModal(): void
    {
        $this->showSurveyModal = false;
        $this->resetErrorBag();
        $this->reset([
            'surveyApplicationId',
            'surveyApplicationCode',
            'surveyBeneficiaryName',
            'surveyDate',
            'locationAddress',
            'housingScore',
            'economicScore',
            'recommendation',
            'fieldFindings',
            'photos',
        ]);
    }

    /**
     * Reaktif: Saat pengajuan bantuan dipilih dari dropdown modal survei.
     */
    public function updatedSurveyApplicationId(?int $value): void
    {
        if (! $value) {
            $this->surveyApplicationCode = null;
            $this->surveyBeneficiaryName = null;
            $this->locationAddress = '';
            return;
        }

        $app = AssistanceApplication::withoutGlobalScopes()
            ->with('beneficiary')
            ->find($value);

        if (! $app) {
            return;
        }

        $this->surveyApplicationCode = $app->application_code;
        $this->surveyBeneficiaryName = $app->beneficiary?->full_name ?? '-';
        $this->locationAddress = $app->beneficiary?->address ?? '';
    }

    /**
     * Reset pilihan berkas survei agar pengguna dapat memilih permohonan lain.
     */
    public function clearSurveyApp(): void
    {
        $this->surveyApplicationId = null;
        $this->surveyApplicationCode = null;
        $this->surveyBeneficiaryName = null;
        $this->locationAddress = '';
    }

    /**
     * Menyimpan hasil survei lapangan faktual.
     */
    public function submitSurvey(): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('surveys.conduct') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat survei lapangan.');
        }

        $this->validate([
            'surveyApplicationId' => ['required', 'integer', 'exists:assistance_applications,id'],
            'surveyDate' => ['required', 'date', 'before_or_equal:today'],
            'locationAddress' => ['required', 'string', 'max:1000'],
            'housingScore' => ['required', 'numeric', 'min:0', 'max:100'],
            'economicScore' => ['required', 'numeric', 'min:0', 'max:100'],
            'recommendation' => ['required', 'string', 'in:highly_recommended,recommended,consideration,not_recommended'],
            'fieldFindings' => ['required', 'string', 'max:5000'],
            'photos.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ], [
            'surveyApplicationId.required' => 'Nomor berkas pengajuan bantuan wajib ditentukan.',
            'surveyDate.required' => 'Tanggal pelaksanaan survei lapangan wajib diisi.',
            'locationAddress.required' => 'Alamat lokasi survei wajib dicantumkan.',
            'housingScore.required' => 'Skor kondisi tempat tinggal wajib diisi.',
            'economicScore.required' => 'Skor kondisi ekonomi wajib diisi.',
            'recommendation.required' => 'Rekomendasi kelayakan survei wajib dipilih.',
            'fieldFindings.required' => 'Catatan temuan faktual lapangan wajib diuraikan.',
        ]);

        $app = AssistanceApplication::withoutGlobalScopes()->findOrFail($this->surveyApplicationId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        app(SurveyAssessmentService::class)->recordSurvey(
            $app,
            $currentUser,
            [
                'survey_date' => $this->surveyDate,
                'location_address' => $this->locationAddress,
                'housing_score' => $this->housingScore,
                'economic_score' => $this->economicScore,
                'total_score' => $this->housingScore + $this->economicScore,
                'recommendation' => $this->recommendation,
                'field_findings' => $this->fieldFindings,
            ],
            $this->photos
        );

        $this->feedbackType = 'success';
        $this->feedbackMessage = "Survei lapangan untuk pengajuan {$app->application_code} berhasil dicatat dan status diperbarui menjadi 'Telah Disurvei'.";

        $this->closeSurveyModal();
    }

    /**
     * Membuka modal penilaian kelayakan formal (Assessment).
     */
    public function openAssessmentModal(?int $applicationId = null): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('assessments.evaluate') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat penilaian kelayakan.');
        }

        $this->resetErrorBag();
        $this->finalScore = 75.00;
        $this->eligibilityDecision = 'eligible';
        $this->assessmentSummary = '';

        if ($applicationId) {
            $app = AssistanceApplication::withoutGlobalScopes()
                ->with('beneficiary')
                ->findOrFail($applicationId);

            // Anti-IDOR Check
            if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
                abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
            }

            $this->assessmentApplicationId = $app->id;
            $this->assessmentApplicationCode = $app->application_code;
            $this->assessmentBeneficiaryName = $app->beneficiary?->full_name ?? '-';
            $this->requestedAmount = (float) $app->requested_amount;
            $this->approvedAmount = (float) ($app->approved_amount ?? $app->requested_amount);
        } else {
            $this->assessmentApplicationId = null;
            $this->assessmentApplicationCode = null;
            $this->assessmentBeneficiaryName = null;
            $this->requestedAmount = null;
            $this->approvedAmount = null;
        }

        $this->showAssessmentModal = true;
    }

    public function closeAssessmentModal(): void
    {
        $this->showAssessmentModal = false;
        $this->resetErrorBag();
        $this->reset([
            'assessmentApplicationId',
            'assessmentApplicationCode',
            'assessmentBeneficiaryName',
            'finalScore',
            'eligibilityDecision',
            'assessmentSummary',
            'approvedAmount',
            'requestedAmount',
        ]);
    }

    /**
     * Reaktif: Saat pengajuan bantuan dipilih dari dropdown modal asesmen.
     */
    public function updatedAssessmentApplicationId(?int $value): void
    {
        if (! $value) {
            $this->assessmentApplicationCode = null;
            $this->assessmentBeneficiaryName = null;
            $this->requestedAmount = null;
            $this->approvedAmount = null;
            return;
        }

        $app = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType'])
            ->find($value);

        if (! $app) {
            return;
        }

        $this->assessmentApplicationCode = $app->application_code;
        $this->assessmentBeneficiaryName = $app->beneficiary?->full_name ?? '-';
        $this->requestedAmount = $app->requested_amount ? (float) $app->requested_amount : 0.00;
        $this->approvedAmount = (float) ($app->approved_amount ?? $app->requested_amount);
        if ($this->approvedAmount <= 0 && $app->assistanceType?->standard_amount) {
            $this->approvedAmount = (float) $app->assistanceType->standard_amount;
        }
    }

    /**
     * Reset pilihan berkas asesmen agar pengguna dapat memilih permohonan lain.
     */
    public function clearAssessmentApp(): void
    {
        $this->assessmentApplicationId = null;
        $this->assessmentApplicationCode = null;
        $this->assessmentBeneficiaryName = null;
        $this->requestedAmount = null;
        $this->approvedAmount = null;
    }

    /**
     * Menyimpan hasil penilaian kelayakan formal (Assessment).
     */
    public function submitAssessment(): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->can('assessments.evaluate') && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat penilaian kelayakan.');
        }

        $this->validate([
            'assessmentApplicationId' => ['required', 'integer', 'exists:assistance_applications,id'],
            'finalScore' => ['required', 'numeric', 'min:0', 'max:100'],
            'eligibilityDecision' => ['required', 'string', 'in:eligible,ineligible,pending_data'],
            'assessmentSummary' => ['required', 'string', 'max:5000'],
            'approvedAmount' => [$this->eligibilityDecision === 'eligible' ? 'required' : 'nullable', 'numeric', 'min:0'],
        ], [
            'assessmentApplicationId.required' => 'Nomor berkas pengajuan bantuan wajib ditentukan.',
            'finalScore.required' => 'Skor kelayakan akhir wajib diisi.',
            'eligibilityDecision.required' => 'Keputusan formal kelayakan wajib dipilih.',
            'assessmentSummary.required' => 'Ringkasan pertimbangan penilaian wajib diuraikan.',
            'approvedAmount.required' => 'Plafon nominal bantuan yang disetujui wajib ditentukan.',
        ]);

        $app = AssistanceApplication::withoutGlobalScopes()->findOrFail($this->assessmentApplicationId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $app->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data permohonan bantuan sosial tidak ditemukan.');
        }

        app(SurveyAssessmentService::class)->recordAssessment(
            $app,
            $currentUser,
            [
                'final_score' => $this->finalScore,
                'eligibility_decision' => $this->eligibilityDecision,
                'assessment_summary' => $this->assessmentSummary,
                'approved_amount' => $this->approvedAmount,
            ]
        );

        $decisionLabel = match ($this->eligibilityDecision) {
            'eligible' => 'Layak (Disetujui)',
            'ineligible' => 'Tidak Layak (Ditolak)',
            'pending_data' => 'Menunggu Kelengkapan Berkas',
            default => $this->eligibilityDecision,
        };

        $this->feedbackType = 'success';
        $this->feedbackMessage = "Penilaian formal untuk pengajuan {$app->application_code} berhasil dicatat dengan keputusan '{$decisionLabel}'.";

        $this->closeAssessmentModal();
    }

    /**
     * Membuka modal pratinjau cepat hasil survei dan galeri foto.
     */
    public function openQuickSurvey(int $surveyId): void
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $survey = BeneficiarySurvey::with(['application.beneficiary', 'surveyor'])
            ->findOrFail($surveyId);

        // Anti-IDOR Check
        if (! $currentUser->isSuperAdmin() && (int) $survey->application?->organization_id !== (int) $currentUser->organization_id) {
            abort(404, 'Data survei lapangan tidak ditemukan.');
        }

        $this->quickSurveyId = $survey->id;
        $this->quickAppCode = $survey->application?->application_code ?? '-';
        $this->quickBeneficiaryName = $survey->application?->beneficiary?->full_name ?? '-';
        $this->quickSurveyorName = $survey->surveyor?->name ?? '-';
        $this->quickSurveyDate = $survey->survey_date ? $survey->survey_date->translatedFormat('d F Y') : '-';
        $this->quickLocationAddress = $survey->location_address;
        $this->quickHousingScore = (float) $survey->housing_score;
        $this->quickEconomicScore = (float) $survey->economic_score;
        $this->quickTotalScore = (float) $survey->total_score;
        $this->quickRecommendation = $survey->recommendation;
        $this->quickFieldFindings = $survey->field_findings;
        $this->quickPhotos = $survey->survey_photo_urls ?? [];

        $this->showQuickSurveyModal = true;
    }

    public function closeQuickSurvey(): void
    {
        $this->showQuickSurveyModal = false;
        $this->reset([
            'quickSurveyId',
            'quickAppCode',
            'quickBeneficiaryName',
            'quickSurveyorName',
            'quickSurveyDate',
            'quickLocationAddress',
            'quickHousingScore',
            'quickEconomicScore',
            'quickTotalScore',
            'quickRecommendation',
            'quickFieldFindings',
            'quickPhotos',
        ]);
    }

    /**
     * Mengambil daftar data survei lapangan.
     */
    public function getSurveysProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = BeneficiarySurvey::with(['application.beneficiary', 'application.assistanceType', 'surveyor']);

        // Multi-Tenancy Scoping
        if ($currentUser->isSuperAdmin()) {
            if (! empty($this->organizationFilter)) {
                $query->whereHas('application', fn ($q) => $q->where('organization_id', (int) $this->organizationFilter));
            }
        } else {
            $query->whereHas('application', fn ($q) => $q->where('organization_id', (int) $currentUser->organization_id));
        }

        // Filter Rekomendasi
        if (! empty($this->recommendationFilter)) {
            $query->where('recommendation', $this->recommendationFilter);
        }

        // Pencarian Teks
        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('location_address', 'like', "%{$search}%")
                    ->orWhere('field_findings', 'like', "%{$search}%")
                    ->orWhereHas('application', function ($aq) use ($search) {
                        $aq->where('application_code', 'like', "%{$search}%")
                            ->orWhereHas('beneficiary', fn ($bq) => $bq->where('full_name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('surveyor', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        // Pengurutan Dinamis
        if (in_array($this->sortField, ['created_at', 'survey_date', 'total_score', 'recommendation'])) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->latest('id');
        }

        return $query->paginate($this->perPage);
    }

    /**
     * Mengambil daftar data penilaian kelayakan formal (Assessment).
     */
    public function getAssessmentsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = BeneficiaryAssessment::with(['application.beneficiary', 'application.assistanceType', 'assessor']);

        // Multi-Tenancy Scoping
        if ($currentUser->isSuperAdmin()) {
            if (! empty($this->organizationFilter)) {
                $query->whereHas('application', fn ($q) => $q->where('organization_id', (int) $this->organizationFilter));
            }
        } else {
            $query->whereHas('application', fn ($q) => $q->where('organization_id', (int) $currentUser->organization_id));
        }

        // Filter Keputusan Kelayakan
        if (! empty($this->decisionFilter)) {
            $query->where('eligibility_decision', $this->decisionFilter);
        }

        // Pencarian Teks
        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('assessment_summary', 'like', "%{$search}%")
                    ->orWhereHas('application', function ($aq) use ($search) {
                        $aq->where('application_code', 'like', "%{$search}%")
                            ->orWhereHas('beneficiary', fn ($bq) => $bq->where('full_name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('assessor', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        // Pengurutan
        return $query->latest('id')->paginate($this->perPage);
    }

    /**
     * Mengambil antrean pengajuan yang menunggu pelaksanaan survei / asesmen.
     */
    public function getPendingQueueProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType', 'donationProgram'])
            ->whereIn('status', ['submitted', 'in_review'])
            ->whereDoesntHave('surveys');

        if ($currentUser->isSuperAdmin()) {
            if (! empty($this->organizationFilter)) {
                $query->where('organization_id', (int) $this->organizationFilter);
            }
        } else {
            $query->where('organization_id', (int) $currentUser->organization_id);
        }

        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('application_code', 'like', "%{$search}%")
                    ->orWhereHas('beneficiary', function ($bq) use ($search) {
                        $bq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        return $query->orderByRaw("CASE urgency_level WHEN 'emergency' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END")->latest('id')->paginate($this->perPage);
    }

    /**
     * Mengambil ringkasan metrik statistik KPI modul survei dan penilaian.
     */
    public function getStatsProperty(): array
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $surveyQuery = BeneficiarySurvey::query();
        $assessmentQuery = BeneficiaryAssessment::query();
        $pendingQuery = AssistanceApplication::withoutGlobalScopes()
            ->whereIn('status', ['submitted', 'in_review'])
            ->whereDoesntHave('surveys');

        if (! $currentUser->isSuperAdmin()) {
            $surveyQuery->whereHas('application', fn ($q) => $q->where('organization_id', $currentUser->organization_id));
            $assessmentQuery->whereHas('application', fn ($q) => $q->where('organization_id', $currentUser->organization_id));
            $pendingQuery->where('organization_id', $currentUser->organization_id);
        } elseif (! empty($this->organizationFilter)) {
            $surveyQuery->whereHas('application', fn ($q) => $q->where('organization_id', (int) $this->organizationFilter));
            $assessmentQuery->whereHas('application', fn ($q) => $q->where('organization_id', (int) $this->organizationFilter));
            $pendingQuery->where('organization_id', (int) $this->organizationFilter);
        }

        return [
            'total_surveys' => $surveyQuery->count(),
            'recommended_surveys' => (clone $surveyQuery)->whereIn('recommendation', ['highly_recommended', 'recommended'])->count(),
            'total_assessments' => $assessmentQuery->count(),
            'eligible_assessments' => (clone $assessmentQuery)->where('eligibility_decision', 'eligible')->count(),
            'pending_surveys' => $pendingQuery->count(),
        ];
    }

    /**
     * Mengambil daftar permohonan yang dapat dipilih pada modal input survei / asesmen.
     */
    public function getEligibleApplicationsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType'])
            ->whereNotIn('status', ['rejected', 'completed', 'distributed']);

        if (! $currentUser->isSuperAdmin()) {
            $query->where('organization_id', (int) $currentUser->organization_id);
        } elseif (! empty($this->organizationFilter)) {
            $query->where('organization_id', (int) $this->organizationFilter);
        }

        return $query->latest('id')->limit(50)->get();
    }

    /**
     * Mengambil daftar organisasi aktif (khusus Super Admin).
     */
    public function getOrganizationsProperty()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->isSuperAdmin()) {
            return collect();
        }

        return Organization::active()->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        return view('livewire.admin.assistance.survey-assessment-index', [
            'surveys' => $this->activeTab === 'surveys' ? $this->surveys : collect(),
            'assessments' => $this->activeTab === 'assessments' ? $this->assessments : collect(),
            'pendingQueue' => $this->activeTab === 'pending_queue' ? $this->pendingQueue : collect(),
            'stats' => $this->stats,
            'eligibleApplications' => $this->eligibleApplications,
            'organizations' => $this->organizations,
            'isSuperAdmin' => Auth::user()?->isSuperAdmin() ?? false,
        ]);
    }
}

