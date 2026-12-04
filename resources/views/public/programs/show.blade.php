@extends('layouts.public', [
    'title' => $program->title,
    'description' => $program->summary ?? strip_tags($program->description),
])

@section('public-content')
@php
    $heroPhoto = $program->display_image_url;
    $pct = min(100, (float) $program->progress_percentage);
@endphp

<div class="bg-[#fdfbf7] min-h-screen py-8 sm:py-12 border-b border-[#e5dfd4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        {{-- Top Actions & Breadcrumbs --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center flex-wrap gap-2">
                <a href="/"
                   class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('public.programs') }}"
                   class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] text-[#44403c] text-xs font-bold transition-colors">
                    <span>Semua Program Donasi</span>
                </a>
            </div>

            <nav class="hidden sm:flex items-center text-xs text-[#57534e] space-x-2" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#cf3e09] font-medium">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('public.programs') }}" class="hover:text-[#cf3e09] font-medium">Program Donasi</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#0f172a] font-bold truncate max-w-xs">{{ $program->title }}</span>
            </nav>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Left Column: Media & Story --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-2xs overflow-hidden">
                    <div class="relative h-72 sm:h-96 bg-[#efe6d6] overflow-hidden">
                        <img src="{{ $heroPhoto }}"
                             alt="{{ $program->title }}"
                             width="960"
                             height="540"
                             fetchpriority="high"
                             class="w-full h-full object-cover">

                        <div class="absolute top-4 left-4 flex items-center space-x-2">
                            @if ($program->category)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/95 text-[#0f172a] shadow-xs">
                                    {{ $program->category->name }}
                                </span>
                            @endif
                            @if ($program->is_urgent)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#cf3e09] text-white shadow-xs">
                                    Mendesak
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="p-6 sm:p-8 space-y-6">
                        {{-- Organization Header --}}
                        <div class="flex items-center space-x-3 p-3.5 bg-[#fdfbf7] border border-[#e5dfd4] rounded-2xl">
                            <div class="w-10 h-10 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center font-black shrink-0">
                                <x-icon name="building-2" class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-[#57534e] font-medium">Lembaga Penyelenggara</p>
                                <p class="text-sm font-extrabold text-[#0f172a] truncate">{{ $program->organization->name }}</p>
                            </div>
                            <span class="inline-flex items-center space-x-1 text-[11px] font-bold text-[#047857] bg-[#ecfdf5] px-3 py-1 rounded-full border border-[#a7f3d0]">
                                <x-icon name="check-circle" class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Terverifikasi</span>
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-black text-[#0f172a] leading-tight">
                            {{ $program->title }}
                        </h1>

                        {{-- Story Content --}}
                        <div class="text-sm sm:text-base text-[#44403c] leading-relaxed border-t border-[#efe6d6] pt-6 space-y-4">
                            {!! nl2br(e($program->description)) !!}
                        </div>
                    </div>
                </div>

                {{-- Recent Verified Donors Wall --}}
                <div class="bg-white rounded-[28px] border border-[#e5dfd4] p-6 sm:p-8 space-y-4 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-[#0f172a]">Donasi Terkini</h2>
                        <span class="text-xs font-bold text-[#c83b07]">Transparansi Real-Time</span>
                    </div>

                    @if ($recentDonations->isEmpty())
                        <p class="text-xs text-[#57534e]">Jadilah orang pertama yang berdonasi untuk program kebaikan ini.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($recentDonations as $donation)
                                <div class="flex items-center justify-between p-3.5 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-9 h-9 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center font-bold text-xs shrink-0">
                                            <x-icon name="user" class="w-4 h-4" aria-hidden="true" />
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-[#0f172a]">
                                                {{ $donation->is_anonymous ? 'Hamba Allah' : $donation->donor_name }}
                                            </p>
                                            <p class="text-[11px] text-[#57534e]">
                                                {{ $donation->verified_at ? $donation->verified_at->diffForHumans() : 'Baru saja' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs font-black text-[#0f172a]">
                                            Rp {{ number_format($donation->payment?->nominal_amount ?? 0, 0, ',', '.') }}
                                        </span>
                                        <span class="block text-[10px] font-bold text-[#047857] uppercase">Terverifikasi</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right Column: Donation Sticky Widget --}}
            <div class="lg:col-span-4 lg:sticky lg:top-24 space-y-6">
                <div class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-md p-6 sm:p-8 space-y-6">
                    <div class="space-y-2">
                        <span class="text-[11px] text-[#c83b07] font-bold uppercase tracking-[0.15em]">Dana Terkumpul</span>
                        <div>
                            <span class="text-3xl font-black text-[#cf3e09] tracking-tight">
                                Rp {{ number_format($program->collected_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-[#57534e] pt-1">
                            <span>Target: Rp {{ number_format($program->target_amount, 0, ',', '.') }}</span>
                            <span class="font-extrabold text-[#0f172a]">{{ number_format($program->progress_percentage, 1) }}%</span>
                        </div>
                        <div class="w-full bg-[#f4efe8] rounded-full h-3 overflow-hidden mt-2">
                            <div class="bg-[#f95716] h-3 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>

                    {{-- Meta Information --}}
                    <div class="grid grid-cols-2 gap-3 py-3.5 border-y border-[#ebe4d9] text-xs">
                        <div class="text-center p-3 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                            <span class="text-[#57534e] block text-[10px] font-semibold">Sisa Waktu</span>
                            <strong class="text-[#0f172a] text-sm mt-0.5 block">
                                {{ $program->days_remaining !== null ? $program->days_remaining . ' Hari' : 'Terbuka' }}
                            </strong>
                        </div>
                        <div class="text-center p-3 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                            <span class="text-[#57534e] block text-[10px] font-semibold">Saluran Bayar</span>
                            <strong class="text-[#0f172a] text-sm mt-0.5 block">QRIS &amp; VA</strong>
                        </div>
                    </div>

                    {{-- Primary CTA Pill Button --}}
                    <a href="{{ route('public.donations.checkout', ['slug' => $program->slug]) }}"
                       class="w-full min-h-[50px] inline-flex items-center justify-center space-x-2 py-3.5 px-6 bg-[#cf3e09] hover:bg-[#b83606] active:scale-[0.98] text-white rounded-full text-sm font-extrabold shadow-lg shadow-[#cf3e09]/25 transition-all">
                        <x-icon name="heart" class="w-4 h-4 fill-white" aria-hidden="true" />
                        <span>Donasi Sekarang</span>
                    </a>

                    {{-- Security & Trust Notes --}}
                    <div class="space-y-2.5 pt-1 text-xs text-[#57534e]">
                        <div class="flex items-center space-x-2">
                            <x-icon name="shield-check" class="w-4 h-4 text-[#cf3e09] shrink-0" aria-hidden="true" />
                            <span>Verifikasi &amp; Pembayaran Otomatis</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <x-icon name="file-text" class="w-4 h-4 text-[#cf3e09] shrink-0" aria-hidden="true" />
                            <span>Kwitansi Donasi Resmi Otomatis</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <x-icon name="lock" class="w-4 h-4 text-[#cf3e09] shrink-0" aria-hidden="true" />
                            <span>Tersedia Pilihan Donasi Anonim (Hamba Allah)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
