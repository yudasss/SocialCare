<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#fdfbf7] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="auth-user" content="{{ json_encode([
            'userId' => auth()->id(),
            'organizationId' => auth()->user()->organization_id,
            'isSuperAdmin' => auth()->user()->isSuperAdmin(),
            'roles' => auth()->user()->getRoleNames(),
        ]) }}">
    @endauth
    <meta name="theme-color" content="#f95716">
    <meta name="description" content="{{ $description ?? 'SocialCare: Platform Manajemen Donasi dan Bantuan Sosial Berdaya Dampak Nyata' }}">

    @php
        $iconVer = @filemtime(public_path('icons/icon.svg')) ?: '20261129';
        $icoVer = @filemtime(public_path('favicon.ico')) ?: $iconVer;
    @endphp
    <!-- PWA & Mobile Web Capabilities -->
    <link rel="manifest" href="{{ asset('manifest.json') }}?v={{ $iconVer }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $icoVer }}" sizes="48x48">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}?v={{ $iconVer }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}?v={{ $iconVer }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SocialCare">

    <title>{{ isset($title) ? $title . ' | ' . config('app.name', 'SocialCare') : config('app.name', 'SocialCare') . ' | Sistem Manajemen Donasi & Bantuan Sosial' }}</title>

    <!-- Typography (Google Fonts: Plus Jakarta Sans & Caveat for Brand Accents) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Styles & Client Bundler -->
    <script>
        (function () {
            try {
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                var nav = window.performance && performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
                var navType = nav ? nav.type : (window.performance && window.performance.navigation && window.performance.navigation.type === 1 ? 'reload' : 'navigate');
                var sameOriginRef = document.referrer && document.referrer.indexOf(window.location.origin) === 0;
                if (navType === 'reload' || (navType === 'navigate' && !sameOriginRef)) {
                    document.documentElement.classList.add('sc-intro-active');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        html.sc-intro-active { overflow: hidden; }
        #sc-page-intro { display: none; position: fixed; inset: 0; z-index: 99999; background: transparent; }
        html.sc-intro-active #sc-page-intro { display: block; }
        html.sc-intro-active #sc-page-intro .sc-intro-main { position: fixed; inset: 0; background: #18181b; }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $styles ?? '' }}
</head>
<body class="min-h-full flex flex-col font-sans text-[#0f172a] bg-[#fdfbf7] selection:bg-[#cf3e09] selection:text-white"
      x-data="{ isOffline: !navigator.onLine }"
      @online.window="isOffline = false"
      @offline.window="isOffline = true">

    <x-page-intro />

    <!-- Real-time Offline Warning Banner -->
    <div x-show="isOffline"
         x-cloak
         class="bg-amber-600 text-white px-4 py-2 text-xs font-bold flex items-center justify-center space-x-2 fixed top-0 inset-x-0 z-50 shadow-md">
        <span class="w-2 h-2 rounded-full bg-white"></span>
        <span>Koneksi internet terputus. Mode offline PWA aktif, sistem menyajikan data dari cache lokal.</span>
    </div>

    <!-- Flash Messages Container -->
    <x-flash-messages />

    <!-- Main Content Area -->
    @if (isset($slot))
        {{ $slot }}
    @else
        @yield('content')
    @endif

    <!-- PWA Mobile Install Banner -->
    <x-pwa-install-banner />

    <!-- Livewire & Extension Scripts -->
    @livewireScripts
    {{ $scripts ?? '' }}
    @stack('scripts')

    <!-- Service Worker Registration for PWA Capabilities -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').then(function(reg) {
                    console.log('SocialCare PWA Service Worker aktif:', reg.scope);
                }).catch(function(err) {
                    console.warn('SocialCare PWA Service Worker gagal dimuat:', err);
                });
            });
        }
    </script>
</body>
</html>

