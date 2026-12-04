<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PublicTransparencyController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Menampilkan laporan transparansi publik untuk program donasi tertentu.
     */
    public function program(string $slug): JsonResponse
    {
        $program = DonationProgram::withoutGlobalScopes()
            ->where('slug', $slug)
            ->firstOrFail();

        $version = Cache::get('transparency:version', 1);
        $cacheKey = "transparency:program:v{$version}:{$slug}";

        $data = Cache::remember($cacheKey, 600, function () use ($program) {
            return $this->reportService->getProgramTransparency($program);
        });

        return response()->json([
            'success' => true,
            'message' => 'Laporan transparansi program donasi berhasil dimuat.',
            'data' => $data,
        ]);
    }

    /**
     * Menampilkan ringkasan transparansi publik dan kinerja organisasi.
     */
    public function organization(string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->firstOrFail();

        $version = Cache::get('transparency:version', 1);
        $cacheKey = "transparency:org:v{$version}:{$slug}";

        $data = Cache::remember($cacheKey, 600, function () use ($organization) {
            return $this->reportService->getOrganizationTransparency($organization);
        });

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan transparansi organisasi berhasil dimuat.',
            'data' => $data,
        ]);
    }
}

