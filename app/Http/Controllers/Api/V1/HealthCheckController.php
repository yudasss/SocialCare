<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class HealthCheckController extends Controller
{
    /**
     * Memeriksa status kesehatan API SocialCare.
     */
    public function index(): JsonResponse
    {
        return $this->successResponse([
            'app_name' => config('app.name'),
            'environment' => config('app.env'),
            'status' => 'healthy',
            'api_version' => 'v1',
            'timestamp' => now()->toIso8601String(),
        ], 'SocialCare API berjalan normal.');
    }

    /**
     * Simulasi error standar untuk pengujian response format.
     */
    public function simulateError(): JsonResponse
    {
        return $this->errorResponse(
            'Simulasi kesalahan input atau parameter.',
            Response::HTTP_BAD_REQUEST,
            ['sample_field' => ['Sample error message validation.']]
        );
    }

    /**
     * Simulasi BusinessException untuk pengujian exception handling.
     */
    public function simulateBusinessException(): void
    {
        throw new BusinessException(
            'Simulasi pelanggaran aturan bisnis: Saldo program donasi tidak mencukupi.',
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ['balance' => 'Saldo saat ini Rp 0, dibutuhkan minimal Rp 50.000']
        );
    }
}

