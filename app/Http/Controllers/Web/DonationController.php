<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\GoodsDonationService;
use App\Services\MoneyDonationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationController extends Controller
{
    /**
     * Injeksi dependensi layanan donasi uang dan donasi barang.
     */
    public function __construct(
        protected MoneyDonationService $moneyDonationService,
        protected GoodsDonationService $goodsDonationService
    ) {}

    /**
     * Menampilkan daftar transaksi donasi uang masuk dan verifikasi pembayaran multi-tenant.
     */
    public function moneyIndex(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Otorisasi: pengguna harus memiliki hak akses 'donations.view'
        if (! $user->can('donations.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul donasi uang.');
        }

        return view('admin.donations.money', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan daftar donasi barang logistik & pergudangan multi-tenant.
     */
    public function goodsIndex(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Otorisasi: pengguna harus memiliki hak akses 'donations.view'
        if (! $user->can('donations.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul donasi barang.');
        }

        return view('admin.donations.goods', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }
}

