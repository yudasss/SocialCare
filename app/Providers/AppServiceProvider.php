<?php

namespace App\Providers;

use App\Http\View\Composers\NavigationComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 1. Rate Limiter untuk Endpoint Autentikasi Sensitif (Login & Registrasi - 5 req/menit per IP)
        RateLimiter::for('auth-limiter', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // 2. Rate Limiter untuk Transaksi Donasi Masuk Publik (20 req/menit per IP)
        RateLimiter::for('donations-limiter', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        // 3. Rate Limiter Umum API (60 req/menit per User/IP)
        RateLimiter::for('api-limiter', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // 4. Rate Limiter Formulir Pengaduan Publik (5 req/menit per IP)
        RateLimiter::for('complaints-limiter', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // 5. Rate Limiter Callback Webhook Gateway (120 req/menit per IP)
        RateLimiter::for('webhook-limiter', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        // 6. View Composer untuk Navigasi Sidebar Dinamis & Badge Tugas Tertunda
        View::composer(['layouts.partials.sidebar-links', 'layouts.app', 'dashboard.*'], NavigationComposer::class);
    }
}
