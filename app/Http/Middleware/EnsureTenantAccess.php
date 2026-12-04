<?php

namespace App\Http\Middleware;

use App\Exceptions\BusinessException;
use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantAccess
{
    /**
     * Handle an incoming request.
     * Memastikan user hanya dapat mengakses data organisasi miliknya sendiri.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Jika belum login, biarkan middleware auth yang menangani
        if (! $user) {
            return $next($request);
        }

        // Super Admin Platform memiliki hak akses lintas seluruh organisasi
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return $next($request);
        }

        // Periksa apakah request menyertakan target organisasi (melalui route parameter)
        $routeOrg = $request->route('organization');
        $targetOrgId = null;

        if ($routeOrg instanceof Organization) {
            $targetOrgId = $routeOrg->id;
        } elseif (is_numeric($routeOrg)) {
            $targetOrgId = (int) $routeOrg;
        } elseif ($request->filled('organization_id')) {
            $targetOrgId = (int) $request->input('organization_id');
        }

        // Jika ada target organisasi spesifik dan tidak sama dengan milik user, tolak!
        if ($targetOrgId !== null && (int) $user->organization_id !== $targetOrgId) {
            throw new BusinessException(
                'Akses ditolak: Anda tidak memiliki wewenang untuk mengakses atau mengelola data organisasi lain (Tenant Isolation Violation).',
                Response::HTTP_FORBIDDEN
            );
        }

        return $next($request);
    }
}

