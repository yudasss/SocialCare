@extends('layouts.public', [
    'title' => 'Katalog Program Donasi',
    'description' => 'Pilih program donasi dan bantuan sosial akuntabel di SocialCare dengan pelaporan real-time.',
])

@section('public-content')

{{-- 1. EDITORIAL WARM IVORY + ORANGE CURVED CATALOG HERO --}}
<section class="relative overflow-hidden bg-[#fdfbf7] pt-8 pb-12 sm:pt-12 sm:pb-16 border-b border-[#e5dfd4]">
    {{-- Soft Warm Decorative Circles --}}
    <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#efe6d6]/70" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-24 left-10 w-64 h-64 rounded-full bg-[#f4efe8]" aria-hidden="true"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-8">
        {{-- Top Utility Bar: Prominent Back to Landing Page Pill + Verified Tag --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="/"
               class="inline-flex items-center space-x-2 min-h-[42px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Kembali ke Beranda</span>
            </a>

            <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#0f172a]">
                <x-icon name="shield-check" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Lembaga Mitra Terverifikasi</span>
            </span>
        </div>

        {{-- Asymmetric Split Header Banner --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            {{-- Left Editorial Intro & Search Pill --}}
            <div class="lg:col-span-7 space-y-5">
                <div class="space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07]">Katalog Kebaikan SocialCare</span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0f172a] tracking-tight leading-[1.08]">
                        Salurkan Kepedulian ke Program <span class="text-[#f95716]">Tepat Sasaran</span>
                    </h1>
                    <p class="text-sm sm:text-base text-[#57534e] max-w-xl leading-relaxed">
                        Setiap rupiah donasi Anda tercatat di buku kas program, diverifikasi oleh bendahara, dan disalurkan langsung disertai bukti serah terima resmi.
                    </p>
                </div>

                {{-- Sleek Pill Search Bar --}}
                <form action="{{ route('public.programs') }}" method="GET" class="max-w-xl">
                    @if ($selectedCategory)
                        <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    @endif
                    <div class="flex items-center bg-white border border-[#e2d8c7] rounded-full p-1.5 shadow-sm focus-within:ring-2 focus-within:ring-[#f95716]/40 focus-within:border-[#f95716] transition-all">
                        <div class="pl-3.5 pr-2 text-[#57534e]" aria-hidden="true">
                            <x-icon name="search" class="w-4 h-4" />
                        </div>
                        <input type="text"
                               name="q"
                               value="{{ $search }}"
                               aria-label="Cari program donasi"
                               placeholder="Cari program sembako, beasiswa, kesehatan..."
                               class="flex-1 bg-transparent border-0 text-sm text-[#0f172a] placeholder-[#78716c] focus:outline-none py-2">
                        <button type="submit"
                                class="min-h-[40px] px-5 py-2 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs font-bold transition-colors shrink-0">
                            Cari Program
                        </button>
                    </div>
                </form>
            </div>

            {{-- Right Highlight Orange Card (Echos Login Split Visual Language) --}}
            <div class="lg:col-span-5">
                <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-8 shadow-xl shadow-[#cf3e09]/20 overflow-hidden">
                    {{-- Soft Floating Decorative Circles --}}
                    <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                    <div class="relative z-10 space-y-5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-[0.15em] text-white/90">Status Katalog Aktif</span>
                            <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center" aria-hidden="true">
                                <x-icon name="heart-handshake" class="w-4 h-4 text-white" />
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4">
                                <span class="text-2xl sm:text-3xl font-black block leading-none">{{ number_format($programs->total()) }}</span>
                                <span class="text-[11px] text-white/90 font-semibold mt-1.5 block">Program Ditemukan</span>
                            </div>
                            <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4">
                                <span class="text-2xl sm:text-3xl font-black block leading-none">{{ number_format($categories->count()) }}</span>
                                <span class="text-[11px] text-white/90 font-semibold mt-1.5 block">Kategori Kebaikan</span>
                            </div>
                        </div>

                        <div class="pt-1 flex flex-wrap items-center justify-between gap-3 text-xs border-t border-white/20">
                            <span class="text-white/90 font-medium">Butuh lapor kendala atau saran?</span>
                            <a href="/complaints" class="inline-flex items-center space-x-1 font-extrabold text-white hover:underline">
                                <span>Layanan Pengaduan</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. CATEGORY PILLS & PROGRAM CATALOG GRID --}}
<section class="py-10 sm:py-14 bg-[#f4efe8] min-h-[55vh]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        {{-- Category Filter Pills Bar --}}
        @if ($categories->isNotEmpty())
            <div class="flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center flex-wrap gap-2">
                    <a href="{{ route('public.programs', array_filter(['q' => $search])) }}"
                       class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full text-xs font-bold transition-colors {{ empty($selectedCategory) ? 'bg-[#cf3e09] text-white shadow-sm' : 'bg-white text-[#44403c] hover:bg-[#efe6d6] border border-[#e2d8c7]' }}">
                        Semua Kategori
                    </a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('public.programs', array_filter(['category' => $cat->slug, 'q' => $search])) }}"
                           class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full text-xs font-bold transition-colors {{ $selectedCategory === $cat->slug ? 'bg-[#cf3e09] text-white shadow-sm' : 'bg-white text-[#44403c] hover:bg-[#efe6d6] border border-[#e2d8c7]' }}">
                            {{ $cat->name }} ({{ $cat->programs_count }})
                        </a>
                    @endforeach
                </div>

                @if ($search || $selectedCategory)
                    <a href="{{ route('public.programs') }}" class="text-xs font-bold text-[#c83b07] hover:text-[#0f172a] underline transition-colors">
                        Reset Filter
                    </a>
                @endif
            </div>
        @endif

        {{-- Programs Grid --}}
        @if ($programs->isEmpty())
            <div class="bg-[#fdfbf7] rounded-[28px] p-10 sm:p-14 text-center max-w-lg mx-auto border border-[#e2d8c7] shadow-sm space-y-4">
                <div class="w-14 h-14 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center mx-auto">
                    <x-icon name="layers" class="w-7 h-7" aria-hidden="true" />
                </div>
                <div class="space-y-1.5">
                    <h2 class="text-lg font-black text-[#0f172a]">Tidak Ada Program Ditemukan</h2>
                    <p class="text-xs sm:text-sm text-[#57534e] leading-relaxed">
                        Belum ada kampanye donasi yang cocok dengan kata kunci atau kategori yang Anda pilih.
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="{{ route('public.programs') }}" class="inline-flex items-center min-h-[42px] px-5 py-2 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs font-bold transition-colors">
                        Lihat Semua Program
                    </a>
                    <a href="/" class="inline-flex items-center space-x-1.5 min-h-[42px] px-5 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold transition-colors">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 {{ $programs->count() >= 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2 max-w-5xl' }} gap-6 sm:gap-8">
                @foreach ($programs as $program)
                    @php
                        $cardPhoto = $program->display_image_url;
                        $pct = min(100, (float) $program->progress_percentage);
                    @endphp
                    <article class="bg-white rounded-[26px] border border-[#e5dfd4] shadow-2xs hover:shadow-lg transition-shadow overflow-hidden flex flex-col justify-between group">
                        <div>
                            {{-- Program Photo Banner --}}
                            <a href="{{ route('public.programs.show', ['slug' => $program->slug]) }}" class="block relative aspect-[16/10] bg-[#efe6d6] overflow-hidden">
                                <img src="{{ $cardPhoto }}"
                                     alt="{{ $program->title }}"
                                     width="640"
                                     height="400"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">

                                <div class="absolute top-3.5 left-3.5 flex items-center flex-wrap gap-1.5">
                                    @if ($program->category)
                                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-white/95 text-[#0f172a] shadow-xs">
                                            {{ $program->category->name }}
                                        </span>
                                    @endif
                                    @if ($program->is_urgent)
                                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-[#cf3e09] text-white shadow-xs">
                                            Mendesak
                                        </span>
                                    @endif
                                </div>

                                <span class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full text-[11px] font-black bg-[#0f172a]/85 text-white">
                                    {{ number_format($pct, 0) }}% Terkumpul
                                </span>
                            </a>

                            {{-- Card Content --}}
                            <div class="p-6 space-y-3.5">
                                <div class="flex items-center space-x-2 text-xs text-[#57534e] font-semibold">
                                    <x-icon name="building-2" class="w-3.5 h-3.5 text-[#cf3e09] shrink-0" aria-hidden="true" />
                                    <span class="truncate">{{ $program->organization->name ?? 'Mitra SocialCare' }}</span>
                                </div>

                                <h2 class="text-lg font-black text-[#0f172a] leading-snug line-clamp-2 group-hover:text-[#cf3e09] transition-colors">
                                    <a href="{{ route('public.programs.show', ['slug' => $program->slug]) }}">
                                        {{ $program->title }}
                                    </a>
                                </h2>

                                <p class="text-xs sm:text-sm text-[#57534e] leading-relaxed line-clamp-2">
                                    {{ $program->summary ?? strip_tags($program->description) }}
                                </p>

                                {{-- Progress Bar --}}
                                <div class="space-y-2 pt-2">
                                    <div class="w-full bg-[#f4efe8] rounded-full h-2.5 overflow-hidden" role="progressbar" aria-valuenow="{{ (int) $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres donasi">
                                        <div class="bg-[#f95716] h-2.5 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-xs">
                                        <div>
                                            <span class="text-[#57534e] block text-[10px] font-semibold">Terkumpul</span>
                                            <span class="font-black text-[#0f172a] text-sm">Rp {{ number_format($program->collected_amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[#57534e] block text-[10px] font-semibold">Target Dana</span>
                                            <span class="font-bold text-[#475569]">Rp {{ number_format($program->target_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Card Footer Actions --}}
                        <div class="px-6 py-4 bg-[#fdfbf7] border-t border-[#e5dfd4] flex items-center justify-between gap-3">
                            <span class="text-xs text-[#57534e] font-medium">
                                @if ($program->days_remaining !== null)
                                    <strong class="text-[#0f172a]">{{ $program->days_remaining }}</strong> hari lagi
                                @else
                                    <span class="text-[#c83b07] font-bold">Program Terbuka</span>
                                @endif
                            </span>

                            <div class="flex items-center space-x-2">
                                <a href="{{ route('public.programs.show', ['slug' => $program->slug]) }}"
                                   class="inline-flex items-center min-h-[38px] px-3.5 py-1.5 rounded-full border border-[#e2d8c7] bg-white hover:bg-[#efe6d6] text-[#0f172a] text-xs font-bold transition-colors">
                                    Rincian
                                </a>
                                <a href="{{ route('public.donations.checkout', ['slug' => $program->slug]) }}"
                                   class="inline-flex items-center space-x-1.5 min-h-[38px] px-4 py-1.5 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs font-bold shadow-xs transition-colors">
                                    <x-icon name="heart" class="w-3.5 h-3.5" aria-hidden="true" />
                                    <span>Donasi Sekarang</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($programs->hasPages())
                <div class="pt-6">
                    {{ $programs->links() }}
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
