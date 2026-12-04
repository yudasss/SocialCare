<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\ReceiveGoodsDonationRequest;
use App\Http\Requests\Donation\RejectGoodsDonationRequest;
use App\Http\Resources\GoodsDonationResource;
use App\Models\Donation;
use App\Services\GoodsDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminGoodsDonationController extends Controller
{
    public function __construct(
        protected GoodsDonationService $goodsDonationService
    ) {}

    /**
     * Memeriksa otorisasi tenant untuk model donasi barang.
     */
    protected function authorizeTenantAccess(Donation $donation, Request $request): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && (int) $donation->organization_id !== (int) $user->organization_id) {
            abort(404, 'Transaksi donasi barang tidak ditemukan pada organisasi Anda.');
        }
    }

    /**
     * Menampilkan daftar donasi barang masuk.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $paginated = $this->goodsDonationService->listGoodsDonations($request->all(), $organizationId);

        return response()->json([
            'success' => true,
            'message' => 'Daftar donasi barang masuk berhasil diambil.',
            'data' => GoodsDonationResource::collection($paginated->items()),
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
     * Menampilkan rincian transaksi donasi barang spesifik.
     */
    public function show(Request $request, Donation $donation): JsonResponse
    {
        $this->authorizeTenantAccess($donation, $request);

        $donation->load(['program', 'organization', 'items.category', 'verifiedByUser']);

        return $this->successResponse(
            new GoodsDonationResource($donation),
            'Detail transaksi donasi barang berhasil diambil.'
        );
    }

    /**
     * Mengonfirmasi penerimaan fisik barang donasi dan menentukan rak/lokasi gudang.
     */
    public function receiveAndVerify(ReceiveGoodsDonationRequest $request, Donation $donation): JsonResponse
    {
        $this->authorizeTenantAccess($donation, $request);

        $verifiedDonation = $this->goodsDonationService->receiveAndVerifyDonation(
            $donation,
            $request->user(),
            $request->input('items', [])
        );

        return $this->successResponse(
            new GoodsDonationResource($verifiedDonation),
            'Penerimaan barang donasi berhasil dikonfirmasi dan dicatat ke inventaris gudang.'
        );
    }

    /**
     * Menolak donasi barang (misal barang rusak tidak layak atau dilarang).
     */
    public function reject(RejectGoodsDonationRequest $request, Donation $donation): JsonResponse
    {
        $this->authorizeTenantAccess($donation, $request);

        $rejectedDonation = $this->goodsDonationService->rejectGoodsDonation(
            $donation,
            $request->user(),
            $request->input('reason')
        );

        return $this->successResponse(
            new GoodsDonationResource($rejectedDonation),
            'Donasi barang berhasil ditolak.'
        );
    }

    /**
     * Menampilkan daftar stok inventaris barang di gudang yang siap disalurkan.
     */
    public function inventory(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->isSuperAdmin()
            ? ($request->query('organization_id') ? (int) $request->query('organization_id') : null)
            : $user->organization_id;

        $paginated = $this->goodsDonationService->listInventory($request->all(), $organizationId);

        return response()->json([
            'success' => true,
            'message' => 'Daftar stok inventaris barang di gudang berhasil dimuat.',
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'has_more_pages' => $paginated->hasMorePages(),
            ],
        ]);
    }
}

