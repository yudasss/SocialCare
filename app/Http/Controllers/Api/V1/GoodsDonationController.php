<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateGoodsDonationRequest;
use App\Http\Requests\Donation\UpdateDeliveryInfoRequest;
use App\Http\Resources\GoodsDonationResource;
use App\Services\GoodsDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GoodsDonationController extends Controller
{
    public function __construct(
        protected GoodsDonationService $goodsDonationService
    ) {}

    /**
     * Inisiasi transaksi donasi barang baru (tamu / donatur terdaftar).
     */
    public function store(CreateGoodsDonationRequest $request): JsonResponse
    {
        $user = auth('sanctum')->user();
        $donation = $this->goodsDonationService->initiateGoodsDonation($request->validated(), $user);

        return $this->successResponse(
            new GoodsDonationResource($donation),
            'Instruksi penyerahan donasi barang berhasil dibuat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Menampilkan status transaksi donasi barang publik via kode donasi.
     */
    public function show(Request $request, string $code): JsonResponse
    {
        $donation = \App\Models\Donation::withoutGlobalScopes()
            ->with(['program:id,title,slug', 'organization:id,name,slug,address,city', 'items.category'])
            ->where('donation_code', $code)
            ->firstOrFail();

        return $this->successResponse(
            new GoodsDonationResource($donation),
            'Detail donasi barang berhasil diambil.'
        );
    }

    /**
     * Memperbarui informasi nomor resi / kurir pengiriman donasi barang.
     */
    public function updateDelivery(UpdateDeliveryInfoRequest $request, string $code): JsonResponse
    {
        $donation = $this->goodsDonationService->updateDeliveryInfo($code, $request->validated());

        return $this->successResponse(
            new GoodsDonationResource($donation),
            'Informasi resi pengiriman donasi barang berhasil diperbarui.'
        );
    }
}

