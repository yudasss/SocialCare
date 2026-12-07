@extends('layouts.base')

@section('content')
<div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-gradient-to-br from-brand-50/50 via-slate-50 to-slate-100">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <!-- Logo & Back to home link -->
        <div class="text-center">
            <a href="/" class="inline-flex items-center space-x-2 text-xs font-medium text-slate-500 hover:text-brand-600 transition-colors mb-6 group">
                <x-icon name="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition-transform" />
                <span>Kembali ke Halaman Beranda</span>
            </a>

            <div class="flex justify-center mb-3">
                <a href="/">
                    <img src="{{ asset('icons/icon.svg') }}?v={{ @filemtime(public_path('icons/icon.svg')) ?: '20261129' }}" alt="SocialCare" class="w-14 h-14 rounded-2xl border border-[#e5dfd4] shadow-lg shadow-slate-900/10 hover:scale-105 transition-transform">
                </a>
            </div>

            <h2 class="text-2xl font-black tracking-tight text-slate-900">
                SocialCare<span class="text-[#f95716]">.</span>
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $subtitle ?? 'Masuk ke portal manajemen donasi & bantuan sosial' }}
            </p>
        </div>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-xl shadow-slate-200/60 sm:rounded-2xl sm:px-10 border border-slate-100">
            @if (isset($slot))
                {{ $slot }}
            @else
                @yield('auth-content')
            @endif
        </div>

        <div class="mt-6 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} SocialCare. Sistem Manajemen Berbasis Multi-Tenant & RBAC Dinamis.
        </div>
    </div>
</div>
@endsection

