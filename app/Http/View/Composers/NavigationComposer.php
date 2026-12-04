<?php

namespace App\Http\View\Composers;

use App\Models\AssistanceApplication;
use App\Models\Beneficiary;
use App\Models\Donation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NavigationComposer
{
    /**
     * Bind data badges dan preferensi navigasi ke view sidebar.
     */
    public function compose(View $view): void
    {
        $user = Auth::user();

        if (! $user) {
            $view->with('navBadges', [
                'pending_donations' => 0,
                'pending_applications' => 0,
                'donor_pending' => 0,
                'beneficiary_active' => 0,
            ]);
            return;
        }

        $orgId = $user->organization_id;

        // 1. Badge Tugas Internal Organisasi (Verifikator, Finance, Petugas Sosial, Admin, Super Admin)
        $pendingDonations = 0;
        if ($user->can('donations.verify')) {
            $pendingDonations = Donation::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->where('status', 'pending')
                ->count();
        }

        $pendingApplications = 0;
        if ($user->can('applications.review') || $user->can('applications.view')) {
            $pendingApplications = AssistanceApplication::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->whereIn('status', ['submitted', 'in_review'])
                ->count();
        }

        // 2. Badge Pengguna Publik (Donatur & Mustahik)
        $donorPending = 0;
        if ($user->can('donations.view_own')) {
            $donorPending = Donation::where('user_id', $user->id)
                ->where('status', 'pending')
                ->count();
        }

        $beneficiaryActive = 0;
        if ($user->can('applications.view_own')) {
            $beneficiary = Beneficiary::where('user_id', $user->id)->first();
            if ($beneficiary) {
                $beneficiaryActive = AssistanceApplication::where('beneficiary_id', $beneficiary->id)
                    ->whereIn('status', ['submitted', 'in_review', 'surveyed'])
                    ->count();
            }
        }

        $view->with('navBadges', [
            'pending_donations' => $pendingDonations,
            'pending_applications' => $pendingApplications,
            'donor_pending' => $donorPending,
            'beneficiary_active' => $beneficiaryActive,
        ]);
    }
}

