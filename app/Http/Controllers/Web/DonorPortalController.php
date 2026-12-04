<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonorPortalController extends Controller
{
    /**
     * Menampilkan riwayat donasi pengguna donatur saat ini.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return view('donor.donations.index', [
            'user' => $user,
        ]);
    }
}

