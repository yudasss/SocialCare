<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AssistanceDistribution;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman beranda publik SocialCare dengan data real-time dari MySQL.
     */
    public function index(Request $request): View
    {
        // 1. Statistik Agregasi Real-Time dari Database MySQL
        $totalDonationsAmount = (float) DonationPayment::whereHas('donation', fn ($q) =>
            $q->where('status', 'verified')
        )->sum('total_amount');

        if ($totalDonationsAmount == 0) {
            $totalDonationsAmount = (float) FundTransaction::where('type', 'credit_donation')->sum('amount');
        }

        $stats = [
            'total_donations_amount' => $totalDonationsAmount,
            'verified_donations_count' => Donation::where('status', 'verified')->count(),
            'active_programs_count' => DonationProgram::published()->count(),
            'total_distributions_count' => AssistanceDistribution::where('status', 'completed')->count(),
            'verified_organizations_count' => Organization::whereIn('status', ['active', 'verified'])->count(),
            'beneficiaries_count' => Beneficiary::count(),
        ];

        $partnerOrgs = Organization::whereIn('status', ['active', 'verified'])
            ->take(3)
            ->get(['id', 'name', 'slug']);

        // 2. Kategori Program Donasi
        $categories = DonationCategory::withCount(['programs' => function ($query) {
            $query->published();
        }])->get();

        // 3. Program Donasi Pilihan / Unggulan
        $selectedCategory = $request->query('category');
        $programsQuery = DonationProgram::with(['organization', 'category'])
            ->published()
            ->latest();

        if ($selectedCategory) {
            $programsQuery->whereHas('category', function ($q) use ($selectedCategory) {
                $q->where('slug', $selectedCategory);
            });
        }

        $featuredPrograms = $programsQuery->take(6)->get();

        // 4. Aktivitas Penyaluran Bantuan Terkini (Transparansi Real-Time)
        $recentDistributions = AssistanceDistribution::with([
            'application.beneficiary',
            'application.assistanceType',
            'organization',
        ])
            ->where('status', 'completed')
            ->latest('distribution_date')
            ->take(4)
            ->get()
            ->map(function ($distribution) {
                $beneficiary = $distribution->application?->beneficiary;
                $distribution->masked_beneficiary_name = $beneficiary
                    ? ReportService::maskName($beneficiary->full_name)
                    : 'Penerima Manfaat';

                return $distribution;
            });

        return view('public.home', compact('stats', 'partnerOrgs', 'categories', 'featuredPrograms', 'recentDistributions', 'selectedCategory'));
    }
}

