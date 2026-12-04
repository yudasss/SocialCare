<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\RejectMoneyDonationRequest;
use App\Http\Resources\MoneyDonationResource;
use App\Models\Donation;
use App\Services\MoneyDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMoneyDonationController extends Controller
{
    public function __construct(
        protected MoneyDonationService $moneyDonationService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk model donasi.
     */
    protected function authorizeTenantAccess(Donation $donation, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $donation->organization_id !== (int) $user->organization_id) {
            abort(404, 'Transaksi donasi tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Menampilkan daftar seluruh transaksi donasi uang masuk.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $paginated = $this->moneyDonationService->listMoneyDonations($request->all(), $organizationId);

        return response()->json([
            'success' => true,
            'message' => 'Daftar transaksi donasi uang berhasil diambil.',
            'data' => MoneyDonationResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'has_more_pages' => $paginated->hasMorePages(),
            ],
        ]);
    }

    /**
     * Menampilkan rincian transaksi donasi uang spesifik bagi admin.
     */
    public function show(Request $request, Donation $donation): JsonResponse
    {
        $this->authorizeTenantAccess($donation, $request);

        $donation->load(['program', 'organization', 'payment', 'verifiedByUser']);

        return $this->successResponse(
            new MoneyDonationResource($donation),
            'Detail transaksi donasi berhasil diambil.'
        );
    }

    /**
     * Memverifikasi transaksi donasi uang masuk.
     */
    public function verify(Request $request, Donation $donation): JsonResponse
    {
        $this->authorizeTenantAccess($donation, $request);

        $verifiedDonation = $this->moneyDonationService->verifyDonation($donation, $request->user());

        return $this->successResponse(
            new MoneyDonationResource($verifiedDonation),
            'Transaksi donasi uang berhasil diverifikasi dan dana program telah diperbarui.'
        );
    }

    /**
     * Menolak transaksi donasi uang masuk.
     */
    public function reject(RejectMoneyDonationRequest $request, Donation $donation): JsonResponse
    {
        $this->authorizeTenantAccess($donation, $request);

        $rejectedDonation = $this->moneyDonationService->rejectDonation(
            $donation,
            $request->user(),
            $request->input('reason')
        );

        return $this->successResponse(
            new MoneyDonationResource($rejectedDonation),
            'Transaksi donasi uang berhasil ditolak.'
        );
    }
}

