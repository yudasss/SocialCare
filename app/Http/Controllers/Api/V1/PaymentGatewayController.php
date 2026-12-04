<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\CreateMoneyDonationRequest;
use App\Http\Resources\MoneyDonationResource;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Services\MoneyDonationService;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentProcessingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PaymentGatewayController extends Controller
{
    public function __construct(
        protected PaymentGatewayManager $gatewayManager,
        protected PaymentProcessingService $processingService,
        protected MoneyDonationService $moneyDonationService
    ) {}

    /**
     * Memulai transaksi donasi baru dan mendapatkan rincian pembayaran realtime.
     */
    public function checkout(CreateMoneyDonationRequest $request): JsonResponse
    {
        $user = auth('sanctum')->user();
        $donation = $this->moneyDonationService->initiateDonation($request->validated(), $user);

        return $this->successResponse(
            new MoneyDonationResource($donation),
            'Tagihan pembayaran donasi realtime berhasil diterbitkan.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Memeriksa status transaksi pembayaran secara realtime.
     */
    public function status(Request $request, string $reference): JsonResponse
    {
        // Cari payment berdasarkan gateway_reference atau donation_code
        $payment = DonationPayment::with(['donation.program', 'donation.organization'])
            ->where('gateway_reference', $reference)
            ->orWhereHas('donation', fn ($q) => $q->where('donation_code', $reference))
            ->first();

        if (! $payment) {
            return $this->errorResponse('Transaksi pembayaran tidak ditemukan.', Response::HTTP_NOT_FOUND);
        }

        // Jika status masih pending, periksa status terkini ke gateway provider
        if ($payment->payment_status === 'pending') {
            try {
                $gatewayStatus = $this->gatewayManager->checkStatus($payment->gateway_reference ?: $reference);
                if (($gatewayStatus['status'] ?? '') === 'paid') {
                    $payment = $this->processingService->processSuccess($payment->gateway_reference, now(), $gatewayStatus);
                } elseif (($gatewayStatus['status'] ?? '') === 'expired') {
                    $payment = $this->processingService->processExpired($payment->gateway_reference);
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal polling status gateway: " . $e->getMessage());
            }
        }

        $donation = $payment->donation;

        return $this->successResponse([
            'reference' => $payment->gateway_reference,
            'donation_code' => $donation?->donation_code,
            'payment_status' => $payment->payment_status,
            'donation_status' => $donation?->status,
            'total_amount' => (float) $payment->total_amount,
            'payment_method' => $payment->payment_method,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'expired_at' => $payment->expired_at?->toIso8601String(),
            'is_settled' => $payment->payment_status === 'paid' && $donation?->status === 'verified',
        ], 'Status pembayaran berhasil diambil.');
    }

    /**
     * Endpoint webhook realtime dari payment gateway provider.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();
        $signature = $request->header('X-Callback-Signature')
            ?? $request->header('X-Signature')
            ?? $payload['signature_key']
            ?? $payload['signature']
            ?? '';

        $driver = $this->gatewayManager->driver();
        $isSimulator = config('payment.default') === 'simulator';

        // Pada gateway live (Midtrans/Xendit/Tripay), signature wajib ada dan valid untuk mencegah spoofing/pembajakan transaksi
        if (! $isSimulator) {
            if (empty($signature)) {
                Log::warning('Webhook Payment Gateway ditolak: Signature wajib disertakan.', [
                    'ip' => $request->ip(),
                ]);
                return $this->errorResponse('Signature webhook wajib disertakan.', Response::HTTP_UNAUTHORIZED);
            }

            if (! $driver->verifyWebhookSignature($payload, $signature)) {
                Log::warning('Webhook Payment Gateway signature tidak valid.', [
                    'ip' => $request->ip(),
                    'payload' => $payload,
                    'signature' => $signature,
                ]);
                return $this->errorResponse('Signature webhook tidak valid.', Response::HTTP_UNAUTHORIZED);
            }
        } elseif (! empty($signature) && ! $driver->verifyWebhookSignature($payload, $signature)) {
            return $this->errorResponse('Signature webhook tidak valid.', Response::HTTP_UNAUTHORIZED);
        }

        // Urai payload webhook
        $parsed = $driver->handleWebhook($payload);
        $reference = $parsed['reference'] ?? null;
        $status = $parsed['status'] ?? 'pending';

        if (! $reference) {
            return $this->errorResponse('Referensi transaksi tidak ditemukan dalam payload.', Response::HTTP_BAD_REQUEST);
        }

        try {
            if ($status === 'paid') {
                $this->processingService->processSuccess($reference, $parsed['paid_at'] ?? now(), $payload);
            } elseif ($status === 'expired') {
                $this->processingService->processExpired($reference);
            } elseif ($status === 'failed') {
                $this->processingService->processFailed($reference, 'Ditolak oleh gateway provider');
            }

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi webhook pembayaran berhasil diproses.',
                'reference' => $reference,
                'status' => $status,
            ]);
        } catch (BusinessException $e) {
            Log::error("Business error saat memproses webhook [{$reference}]: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $e) {
            Log::error("Fatal error saat memproses webhook [{$reference}]: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat memproses webhook.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Endpoint simulasi pembayaran instan (Khusus Sandbox / Dev Mode).
     */
    public function simulatePay(Request $request, string $reference): JsonResponse
    {
        if (app()->isProduction() && ! config('payment.simulator.enabled', false)) {
            return $this->errorResponse('Fitur simulasi dinonaktifkan di lingkungan produksi.', Response::HTTP_FORBIDDEN);
        }

        $payment = DonationPayment::with('donation')
            ->where('gateway_reference', $reference)
            ->orWhereHas('donation', fn ($q) => $q->where('donation_code', $reference))
            ->first();

        if (! $payment) {
            return $this->errorResponse('Data tagihan pembayaran tidak ditemukan.', Response::HTTP_NOT_FOUND);
        }

        $processed = $this->processingService->processSuccess(
            $payment->gateway_reference,
            now(),
            ['simulated' => true, 'simulated_at' => now()->toIso8601String()]
        );

        return $this->successResponse([
            'donation_code' => $processed->donation?->donation_code,
            'payment_status' => $processed->payment_status,
            'paid_at' => $processed->paid_at?->toIso8601String(),
            'total_amount' => (float) $processed->total_amount,
            'receipt_url' => url("/donations/{$processed->donation?->donation_code}/success"),
        ], 'Simulasi pembayaran donasi berhasil. Dana telah sah masuk ke sistem.');
    }
}

