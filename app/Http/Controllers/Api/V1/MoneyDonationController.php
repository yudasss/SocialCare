<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateMoneyDonationRequest;
use App\Http\Requests\Donation\UploadPaymentProofRequest;
use App\Http\Resources\MoneyDonationResource;
use App\Services\MoneyDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MoneyDonationController extends Controller
{
    public function __construct(
        protected MoneyDonationService $moneyDonationService
    ) {}

    /**
     * Inisiasi checkout transaksi donasi uang baru (mendukung donatur terdaftar & publik/tamu).
     */
    public function store(CreateMoneyDonationRequest $request): JsonResponse
    {
        $user = auth('sanctum')->user();
        $donation = $this->moneyDonationService->initiateDonation($request->validated(), $user);

        return $this->successResponse(
            new MoneyDonationResource($donation),
            'Instruksi pembayaran donasi berhasil dibuat.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Cek status dan rincian donasi publik via kode donasi unik.
     */
    public function show(Request $request, string $code): JsonResponse
    {
        $donation = $this->moneyDonationService->getDonationByCode($code);

        return $this->successResponse(
            new MoneyDonationResource($donation),
            'Detail transaksi donasi berhasil diambil.'
        );
    }

    /**
     * Mengunggah berkas bukti transfer pembayaran donasi uang.
     */
    public function uploadProof(UploadPaymentProofRequest $request, string $code): JsonResponse
    {
        $donation = $this->moneyDonationService->uploadPaymentProof($code, $request->file('proof'));

        return $this->successResponse(
            new MoneyDonationResource($donation),
            'Bukti pembayaran donasi berhasil diunggah. Menunggu verifikasi petugas.'
        );
    }
}

