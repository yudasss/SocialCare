<?php

namespace App\Http\Controllers\Web;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Complaint;
use App\Models\DistributionFund;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard terautentikasi sesuai tanggung jawab 10 peran pengguna.
     * Mengambil metrik, antrean tugas, dan data riil langsung dari MySQL dengan isolasi tenant.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $roleName = $user->getRoleNames()->first() ?? 'Member';
        $orgId = $user->organization_id;
        $isSuperAdmin = $user->isSuperAdmin() || $user->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        // 1. Data Umum & Tren Bulanan (Chart.js 6 Bulan)
        $monthlyTrends = ['labels' => [], 'donations' => [], 'distributions' => []];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $monthlyTrends['labels'][] = $monthDate->format('M Y');

            $donationsMonth = (float) DonationPayment::whereHas('donation', fn ($q) =>
                $q->where('status', 'verified')->when($orgId && ! $isSuperAdmin, fn ($q2) => $q2->where('organization_id', $orgId))
            )->whereYear('created_at', $monthDate->year)
             ->whereMonth('created_at', $monthDate->month)
             ->sum('total_amount');

            if ($donationsMonth == 0) {
                $donationsMonth = (float) FundTransaction::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('type', 'credit_donation')
                    ->whereYear('transaction_date', $monthDate->year)
                    ->whereMonth('transaction_date', $monthDate->month)
                    ->sum('amount');
            }
            $monthlyTrends['donations'][] = $donationsMonth;

            $distribMonth = (float) DistributionFund::whereHas('distribution', fn ($q) =>
                $q->where('status', 'completed')->when($orgId && ! $isSuperAdmin, fn ($q2) => $q2->where('organization_id', $orgId))
            )->whereYear('created_at', $monthDate->year)
             ->whereMonth('created_at', $monthDate->month)
             ->sum('amount');

            if ($distribMonth == 0) {
                $distribMonth = (float) FundTransaction::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->whereIn('type', ['debit_distribution', 'debit_expense'])
                    ->whereYear('transaction_date', $monthDate->year)
                    ->whereMonth('transaction_date', $monthDate->month)
                    ->sum('amount');
            }
            $monthlyTrends['distributions'][] = $distribMonth;
        }

        // 2. Sebaran Kategori Bantuan (Doughnut Chart)
        $categoryDistribution = ['labels' => [], 'counts' => []];
        $categories = DonationCategory::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
            ->withCount(['programs' => fn ($q) => $q->when($orgId && ! $isSuperAdmin, fn ($q2) => $q2->where('organization_id', $orgId))])
            ->get();

        foreach ($categories as $cat) {
            if ($cat->programs_count > 0) {
                $categoryDistribution['labels'][] = $cat->name;
                $categoryDistribution['counts'][] = $cat->programs_count;
            }
        }

        if (empty($categoryDistribution['labels'])) {
            $types = AssistanceType::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                ->withCount('applications')
                ->get();
            foreach ($types as $type) {
                $categoryDistribution['labels'][] = $type->name;
                $categoryDistribution['counts'][] = $type->applications_count;
            }
        }

        // 3. Dataset Khusus Peran
        $roleData = [];

        // Role: Super Admin Platform
        if ($isSuperAdmin) {
            $roleData['super_admin'] = [
                'total_organizations' => Organization::count(),
                'verified_organizations' => Organization::where('status', 'verified')->count(),
                'pending_organizations' => Organization::where('status', 'pending')->count(),
                'total_platform_donations' => (float) DonationPayment::whereHas('donation', fn ($q) => $q->where('status', 'verified'))->sum('total_amount'),
                'total_donors' => User::role(RoleEnum::DONATUR->value)->count(),
                'total_beneficiaries' => Beneficiary::count(),
                'total_programs' => DonationProgram::count(),
                'total_complaints' => Complaint::count(),
                'pending_complaints' => Complaint::where('status', 'submitted')->count(),
                'pending_orgs_list' => Organization::where('status', 'pending')->latest()->take(5)->get(),
                'escalated_complaints' => Complaint::where('priority', 'high')->where('status', 'submitted')->latest()->take(5)->get(),
                'global_activities' => ActivityLog::with('user:id,name,email')->latest()->take(6)->get(),
            ];
        }

        // Role: Finance / Bendahara
        if ($user->hasRole(RoleEnum::FINANCE->value) || $isSuperAdmin) {
            $income = (float) FundTransaction::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                ->where('type', 'credit_donation')->sum('amount');
            $expense = (float) FundTransaction::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                ->whereIn('type', ['debit_distribution', 'debit_expense'])->sum('amount');

            $roleData['finance'] = [
                'total_income' => $income,
                'total_expense' => $expense,
                'running_balance' => max(0, $income - $expense),
                'pending_disbursements_count' => Expense::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'pending')->count(),
                'pending_expenses_list' => Expense::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('status', 'pending')->with(['category', 'creator:id,name'])->latest()->take(5)->get(),
                'recent_transactions' => FundTransaction::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->with('creator:id,name')->latest()->take(6)->get(),
            ];
        }

        // Role: Verifikator Donasi
        if ($user->hasRole(RoleEnum::VERIFIKATOR_DONASI->value) || $isSuperAdmin) {
            $roleData['verifikator'] = [
                'pending_manual_money_count' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('type', 'money')->where('status', 'pending')
                    ->whereHas('payment', fn ($q) => $q->where('payment_method', 'manual_bank_transfer'))->count(),
                'pending_goods_count' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('type', 'goods')->where('status', 'pending')->count(),
                'verified_today_count' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('status', 'verified')->whereDate('verified_at', today())->count(),
                'pending_manual_list' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('type', 'money')->where('status', 'pending')
                    ->whereHas('payment', fn ($q) => $q->where('payment_method', 'manual_bank_transfer'))
                    ->with(['payment', 'program:id,title'])->latest()->take(5)->get(),
                'pending_goods_list' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('type', 'goods')->where('status', 'pending')
                    ->with(['items', 'program:id,title'])->latest()->take(5)->get(),
            ];
        }

        // Role: Manajer Program
        if ($user->hasRole(RoleEnum::MANAJER_PROGRAM->value) || $isSuperAdmin) {
            $targetSum = (float) DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->sum('target_amount');
            $collectedSum = (float) DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->sum('collected_amount');

            $roleData['manajer_program'] = [
                'active_programs_count' => DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'active')->count(),
                'total_target' => $targetSum,
                'total_collected' => $collectedSum,
                'overall_percentage' => $targetSum > 0 ? min(100, round(($collectedSum / $targetSum) * 100, 1)) : 0,
                'programs_list' => DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->with('category')
                    ->where('status', 'active')->latest()->take(5)->get(),
            ];
        }

        // Role: Petugas Sosial
        if ($user->hasRole(RoleEnum::PETUGAS_SOSIAL->value) || $isSuperAdmin) {
            $roleData['petugas_sosial'] = [
                'my_surveys_pending_count' => Beneficiary::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('assigned_to', $user->id)->whereIn('status', ['pending', 'survey_scheduled'])->count(),
                'my_surveys_completed_count' => Beneficiary::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->where('assigned_to', $user->id)->where('status', 'verified')->count(),
                'assigned_tasks_list' => AssistanceApplication::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->whereIn('status', ['submitted', 'in_review'])
                    ->with(['beneficiary:id,full_name,city,address', 'assistanceType:id,name'])->latest()->take(5)->get(),
            ];
        }

        // Role: Auditor Independen (Read-Only)
        if ($user->hasRole(RoleEnum::AUDITOR->value) || $isSuperAdmin) {
            $roleData['auditor'] = [
                'audit_donations_count' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count(),
                'audit_expenses_count' => Expense::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count(),
                'audit_distributions_count' => AssistanceDistribution::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'completed')->count(),
                'audit_logs_count' => ActivityLog::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count(),
                'recent_audit_trail' => ActivityLog::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
                    ->with('user:id,name,email')->latest()->take(8)->get(),
            ];
        }

        // Role: Relawan Lapangan
        if ($user->hasRole(RoleEnum::RELAWAN->value) || $isSuperAdmin) {
            $roleData['relawan'] = [
                'my_active_tasks_count' => AssistanceDistribution::where('officer_id', $user->id)
                    ->whereIn('status', ['planned', 'in_transit'])->count(),
                'my_completed_tasks_count' => AssistanceDistribution::where('officer_id', $user->id)
                    ->where('status', 'completed')->count(),
                'tasks_list' => AssistanceDistribution::where('officer_id', $user->id)
                    ->whereIn('status', ['planned', 'in_transit'])
                    ->with(['application.beneficiary:id,full_name,city,address', 'funds', 'items'])->latest()->take(5)->get(),
            ];
        }

        // Role: Donatur Publik (100% Data Riil MySQL tanpa angka placeholder)
        if ($user->hasRole(RoleEnum::DONATUR->value)) {
            $myDonationsVerified = (float) DonationPayment::whereHas('donation', fn ($q) =>
                $q->where('user_id', $user->id)->where('status', 'verified')
            )->sum('total_amount');

            $thisMonthDonated = (float) DonationPayment::whereHas('donation', fn ($q) =>
                $q->where('user_id', $user->id)->where('status', 'verified')
            )->whereMonth('created_at', now()->month)
             ->whereYear('created_at', now()->year)
             ->sum('total_amount');

            // Target & capaian program yang didukung donatur (atau program aktif publik jika belum berdonasi)
            $userProgramIds = Donation::where('user_id', $user->id)->pluck('donation_program_id')->filter()->unique();
            $hasSupportedPrograms = $userProgramIds->isNotEmpty();
            $programsQuery = $hasSupportedPrograms
                ? DonationProgram::whereIn('id', $userProgramIds)
                : DonationProgram::published();
            $targetSum = (float) (clone $programsQuery)->sum('target_amount');
            $collectedSum = (float) (clone $programsQuery)->sum('collected_amount');
            $goalPercentage = $targetSum > 0 ? min(100, round(($collectedSum / $targetSum) * 100)) : 0;

            $totalDistributionsCompleted = AssistanceDistribution::where('status', 'completed')->count();

            // Hitung riwayat donasi terverifikasi & pending dalam 5 bulan terakhir dari MySQL
            $rawMonths = [];
            $maxMonthAmount = 0;
            for ($m = 4; $m >= 0; $m--) {
                $cDate = now()->subMonths($m);
                $verifiedMonth = (float) DonationPayment::whereHas('donation', fn ($q) =>
                    $q->where('user_id', $user->id)->where('status', 'verified')
                )->whereMonth('created_at', $cDate->month)
                 ->whereYear('created_at', $cDate->year)
                 ->sum('total_amount');

                $pendingMonth = (float) DonationPayment::whereHas('donation', fn ($q) =>
                    $q->where('user_id', $user->id)->where('status', 'pending')
                )->whereMonth('created_at', $cDate->month)
                 ->whereYear('created_at', $cDate->year)
                 ->sum('total_amount');

                $maxMonthAmount = max($maxMonthAmount, $verifiedMonth, $pendingMonth);
                $rawMonths[] = [
                    'label' => $cDate->translatedFormat('M'),
                    'full_label' => $cDate->translatedFormat('M Y'),
                    'verified_amount' => $verifiedMonth,
                    'pending_amount' => $pendingMonth,
                ];
            }

            $peakAmount = collect($rawMonths)->max('verified_amount');
            $chartScale = $maxMonthAmount > 0 ? $maxMonthAmount : 1;
            $chartMonths = array_map(function (array $row) use ($chartScale, $peakAmount, $maxMonthAmount) {
                $vAmt = $row['verified_amount'];
                $pAmt = $row['pending_amount'];

                return [
                    'label' => $row['label'],
                    'full_label' => $row['full_label'],
                    'verified_amount' => $vAmt,
                    'pending_amount' => $pAmt,
                    'verified_px' => $vAmt > 0 ? max(18, (int) round(($vAmt / $chartScale) * 136)) : 6,
                    'pending_px' => $pAmt > 0 ? max(18, (int) round(($pAmt / $chartScale) * 136)) : 6,
                    'is_peak' => $maxMonthAmount > 0 && $vAmt > 0 && $vAmt === $peakAmount,
                    'peak_amount' => 'Rp ' . number_format($vAmt, 0, ',', '.'),
                ];
            }, $rawMonths);

            $featuredOpenPrograms = DonationProgram::with(['category', 'organization'])
                ->published()
                ->latest()
                ->take(3)
                ->get();

            $roleData['donatur'] = [
                'total_donated' => $myDonationsVerified,
                'this_month_donated' => $thisMonthDonated,
                'total_transactions' => Donation::where('user_id', $user->id)->count(),
                'verified_donations_count' => Donation::where('user_id', $user->id)->where('status', 'verified')->count(),
                'pending_donations_count' => Donation::where('user_id', $user->id)->where('status', 'pending')->count(),
                'supported_programs_count' => $userProgramIds->count(),
                'has_supported_programs' => $hasSupportedPrograms,
                'goal_percentage' => $goalPercentage,
                'goal_collected' => $collectedSum,
                'goal_target' => $targetSum,
                'platform_distributions_count' => $totalDistributionsCompleted,
                'chart_max_amount' => $maxMonthAmount,
                'chart_months' => $chartMonths,
                'featured_programs' => $featuredOpenPrograms,
                'recent_donations_list' => Donation::where('user_id', $user->id)
                    ->with(['program:id,title,slug', 'payment'])->latest()->take(5)->get(),
            ];
        }

        // Role: Penerima Bantuan (Mustahik)
        if ($user->hasRole(RoleEnum::PENERIMA_BANTUAN->value)) {
            $myBeneficiary = Beneficiary::where('user_id', $user->id)->first();
            $benId = $myBeneficiary?->id;

            $roleData['mustahik'] = [
                'beneficiary' => $myBeneficiary,
                'total_applications' => $benId ? AssistanceApplication::where('beneficiary_id', $benId)->count() : 0,
                'active_applications_count' => $benId ? AssistanceApplication::where('beneficiary_id', $benId)->whereNotIn('status', ['completed', 'cancelled', 'rejected'])->count() : 0,
                'completed_applications_count' => $benId ? AssistanceApplication::where('beneficiary_id', $benId)->where('status', 'completed')->count() : 0,
                'latest_application' => $benId ? AssistanceApplication::where('beneficiary_id', $benId)->with(['assistanceType', 'donationProgram'])->latest()->first() : null,
                'applications_list' => $benId ? AssistanceApplication::where('beneficiary_id', $benId)->with(['assistanceType', 'donationProgram'])->latest()->take(5)->get() : collect(),
            ];
        }

        // Role: Admin Organisasi (Default / Multi-Tenant General)
        $verifiedMoneyTotal = (float) DonationPayment::whereHas('donation', fn ($q) =>
            $q->where('status', 'verified')->when($orgId && ! $isSuperAdmin, fn ($q2) => $q2->where('organization_id', $orgId))
        )->sum('total_amount');

        $metrics = [
            'total_programs' => DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count(),
            'active_programs' => DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'active')->count(),
            'total_donations_verified' => $verifiedMoneyTotal,
            'total_goods_verified' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('type', 'goods')->where('status', 'verified')->count(),
            'total_beneficiaries' => Beneficiary::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count(),
            'pending_verifications' => Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'pending')->count(),
            'pending_applications' => AssistanceApplication::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->whereIn('status', ['submitted', 'in_review'])->count(),
            'completed_distributions' => AssistanceDistribution::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'completed')->count(),
        ];

        $pendingDonationsList = Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
            ->where('status', 'pending')->with(['program:id,title', 'payment'])->latest()->take(5)->get();

        $pendingApplicationsList = AssistanceApplication::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
            ->whereIn('status', ['submitted', 'in_review'])
            ->with(['beneficiary:id,full_name,city', 'assistanceType:id,name'])->latest()->take(5)->get();

        $recentActivities = ActivityLog::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))
            ->with('user:id,name')->latest()->take(6)->get();

        return view('dashboard.index', compact(
            'user',
            'roleName',
            'isSuperAdmin',
            'metrics',
            'monthlyTrends',
            'categoryDistribution',
            'recentActivities',
            'pendingDonationsList',
            'pendingApplicationsList',
            'roleData'
        ));
    }
}
