@extends('layouts.base')

@section('content')
<div class="min-h-screen flex flex-col justify-between bg-[#fdfbf7]">
    <!-- Public Header & Navigation Bar -->
    <x-public-header />

    <!-- Main Public Content Slot -->
    <main class="flex-1">
        @if (isset($slot))
            {{ $slot }}
        @else
            @yield('public-content')
        @endif
    </main>

    <!-- PWA Install Banner on Mobile -->
    <x-pwa-install-banner />

    <!-- Public Footer & Transparency Statement -->
    <x-public-footer />
</div>
@push('scripts')
<script>
    if (window.self !== window.top) {
        document.querySelectorAll('a[href]').forEach(function (link) {
            try {
                var u = new URL(link.href, window.location.origin);
                if (u.origin === window.location.origin && /^\/(login|register|forgot-password|reset-password|donate|donations|complaints|dashboard)/.test(u.pathname)) {
                    link.setAttribute('target', '_top');
                }
            } catch (e) {}
        });
    }
</script>
@endpush
@endsection
