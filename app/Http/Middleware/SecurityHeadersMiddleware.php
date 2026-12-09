<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Origin website portofolio yang diizinkan meng-embed halaman publik showcase
     * socialcare.my.id di dalam <iframe>.
     *
     * @var array<int, string>
     */
    protected array $allowedPortfolioOrigins = [
        'https://jurukode.vercel.app',
    ];

    /**
     * Handle an incoming request and attach HTTP security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Hilangkan identitas server PHP dari header respons (Anti-Reconnaissance)
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        $response = $next($request);

        if ($this->isEmbeddableShowcaseRequest($request)) {
            $ancestors = $this->resolveFrameAncestors();

            $response->headers->remove('X-Frame-Options');
            $response->headers->set('Content-Security-Policy', 'frame-ancestors ' . $ancestors . ';');
        } else {
            // Header Anti-Clickjacking ketat untuk API, Login, Dashboard, Admin, dan Pembayaran
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self';");
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // Pastikan X-Powered-By terhapus dari header bag
        $response->headers->remove('X-Powered-By');

        // HTTP Strict Transport Security (HSTS) aktif otomatis di HTTPS atau Production
        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }

    /**
     * Susun daftar frame-ancestors yang valid untuk Content-Security-Policy.
     */
    protected function resolveFrameAncestors(): string
    {
        $configured = trim((string) config('security.showcase_frame_ancestors', ''));

        if ($configured !== '' && $configured !== "'self' https:") {
            return $configured;
        }

        $origins = array_filter(array_map(
            static fn (string $origin): string => rtrim(trim($origin), '/'),
            $this->allowedPortfolioOrigins
        ));

        if (! app()->environment('production')) {
            $origins[] = 'http://localhost:*';
            $origins[] = 'http://127.0.0.1:*';
        }

        return implode(' ', array_unique(array_merge(["'self'"], $origins)));
    }

    /**
     * Tentukan apakah request merupakan halaman showcase publik read-only yang aman di-embed.
     */
    protected function isEmbeddableShowcaseRequest(Request $request): bool
    {
        if (! $request->isMethodSafe() || $request->is('api/*') || $request->expectsJson() || $request->user() !== null) {
            return false;
        }

        if ($request->is(
            'login',
            'login/*',
            'register',
            'register/*',
            'logout',
            'password/*',
            'dashboard',
            'dashboard/*',
            'admin',
            'admin/*',
            'payment/*',
            'payments/*',
            'checkout/*'
        )) {
            return false;
        }

        return $request->is('/', 'programs', 'programs/*');
    }
}