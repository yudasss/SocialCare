@extends('layouts.public', ['title' => 'Beranda'])

@section('public-content')
@php
    $formattedFundBadge = $stats['total_donations_amount'] >= 1000000
        ? 'Rp ' . number_format($stats['total_donations_amount'] / 1000000, 1, ',', '.') . ' Jt+'
        : 'Rp ' . number_format($stats['total_donations_amount'], 0, ',', '.');

    $avatarColors = ['bg-[#18181b] text-white', 'bg-[#d44009] text-white', 'bg-[#f4efe8] text-[#18181b]'];
    $heroHandsVer = @filemtime(public_path('images/hero-hands-cutout.png')) ?: time();
@endphp

{{-- 1. HERO SECTION --}}
<section class="relative overflow-hidden bg-[#fdfbf7] -mt-[72px] pt-[72px] border-b border-[#ece4d8]">
    {{-- Full-Bleed Desktop Background Shapes & Full-Height Helping Hands Cutout (lg+) --}}
    <div class="hidden lg:block absolute inset-0 pointer-events-none select-none overflow-hidden z-0" aria-hidden="true">
        {{-- Smooth soft radial cream wash across right half (zero hard boundary) --}}
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_59%_44%,#f4ede0_0%,#f8f4eb_38%,rgba(253,251,247,0)_68%)]"></div>

        {{-- Large warm sand backdrop circle behind clasped hands --}}
        <div class="absolute top-[43%] left-[56.5%] xl:left-[57%] -translate-x-1/2 -translate-y-1/2 w-[380px] h-[380px] xl:w-[440px] xl:h-[440px] rounded-full bg-[#efe6d6]"></div>

        {{-- Full-height transparent PNG cutout of angled clasped hands spanning flush top-to-bottom --}}
        <div class="absolute inset-y-0 left-[60%] xl:left-[60.5%] -translate-x-1/2 flex items-stretch justify-center h-full">
            <img src="{{ asset('images/hero-hands-cutout.png') }}?v={{ $heroHandsVer }}"
                 alt="Ilustrasi uluran tangan dewasa membantu tangan anak kecil sebagai simbol solidaritas SocialCare"
                 width="1042"
                 height="1180"
                 fetchpriority="high"
                 class="h-full w-auto max-w-none block">
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-20">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-10 lg:gap-8 lg:min-h-[640px] xl:min-h-[700px] pt-8 pb-12 lg:pt-10 lg:pb-12">

            {{-- LEFT COLUMN: Eyebrow, 3-Line Display H1, Subtitle, CTAs, 3 Program Category Cards --}}
            <div class="w-full lg:w-[54%] xl:w-[51%] space-y-6 relative z-20">
                <div class="flex items-center space-x-3 text-[11px] font-bold tracking-[0.18em] text-[#57534e] uppercase">
                    <span>BERSAMA UNTUK HARI ESOK YANG LEBIH BAIK</span>
                    <span class="w-10 h-px bg-[#a8a29e] inline-block" aria-hidden="true"></span>
                </div>

                <h1 class="text-[42px] sm:text-[54px] xl:text-[64px] font-black text-[#18181b] tracking-tight leading-[1.05]">
                    Uluran Tangan<br>
                    Kita Dapat<br>
                    <span class="text-[#f95716]">Mengubah Hidup</span>
                </h1>

                <p class="text-sm sm:text-base text-[#57534e] max-w-md leading-relaxed font-medium">
                    Salurkan bantuan pendidikan, layanan kesehatan, dan kebutuhan pangan pokok secara transparan melalui platform donasi akuntabel SocialCare.
                </p>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap items-center gap-4 sm:gap-6 pt-1">
                    <a href="/programs"
                       class="inline-flex items-center space-x-2.5 min-h-[48px] px-7 py-3 rounded-full bg-[#d44009] hover:bg-[#b83606] active:scale-[0.98] text-white font-bold text-sm shadow-md shadow-[#d44009]/20 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#18181b]">
                        <span>Donasi Sekarang</span>
                        <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
                    </a>

                    <a href="#alur-kerja"
                       class="inline-flex items-center space-x-3 min-h-[48px] group text-[#18181b] font-bold text-sm hover:text-[#c83b07] transition-colors focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-full pr-2">
                        <span class="w-11 h-11 rounded-full bg-white border border-[#e5dfd4] shadow-xs flex items-center justify-center text-[#18181b] group-hover:scale-105 group-hover:border-[#d44009] group-hover:text-[#d44009] transition-all" aria-hidden="true">
                            <x-icon name="play" class="w-4 h-4 fill-current ml-0.5" />
                        </span>
                        <span>Lihat Alur Kerja</span>
                    </a>
                </div>

                {{-- 3 Bottom Category Cards (Sit cleanly in front at z-20 over the bottom edge of child arm) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-4">
                    <a href="/programs?category=beasiswa-pendidikan-yatim"
                       class="group block rounded-2xl bg-white p-2 pb-3.5 border border-[#ebe4d9] shadow-sm hover:shadow-md transition-shadow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]">
                        <div class="relative aspect-[4/3] rounded-xl overflow-hidden bg-[#f3ede4]">
                            <img src="{{ asset('images/card-education.jpg') }}"
                                 alt="Siswa penerima beasiswa pendidikan SocialCare"
                                 width="400"
                                 height="300"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="relative px-2 pt-5">
                            <div class="absolute -top-4 left-2 w-8 h-8 rounded-full bg-white border border-[#ebe4d9] shadow-xs flex items-center justify-center text-[#d44009]" aria-hidden="true">
                                <x-icon name="book-open" class="w-4 h-4" />
                            </div>
                            <h2 class="text-xs font-extrabold text-[#18181b] leading-snug">Pendidikan</h2>
                            <p class="text-[11px] text-[#57534e] font-medium truncate mt-0.5">Beasiswa yatim &amp; dhuafa</p>
                        </div>
                    </a>

                    <a href="/programs?category=layanan-kesehatan-lansia"
                       class="group block rounded-2xl bg-white p-2 pb-3.5 border border-[#ebe4d9] shadow-sm hover:shadow-md transition-shadow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]">
                        <div class="relative aspect-[4/3] rounded-xl overflow-hidden bg-[#f3ede4]">
                            <img src="{{ asset('images/card-healthcare.jpg') }}"
                                 alt="Layanan kesehatan untuk warga lanjut usia"
                                 width="400"
                                 height="300"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="relative px-2 pt-5">
                            <div class="absolute -top-4 left-2 w-8 h-8 rounded-full bg-white border border-[#ebe4d9] shadow-xs flex items-center justify-center text-[#d44009]" aria-hidden="true">
                                <x-icon name="heart-pulse" class="w-4 h-4" />
                            </div>
                            <h2 class="text-xs font-extrabold text-[#18181b] leading-snug">Kesehatan</h2>
                            <p class="text-[11px] text-[#57534e] font-medium truncate mt-0.5">Subsidi obat &amp; lansia</p>
                        </div>
                    </a>

                    <a href="/programs?category=bantuan-sembako-pangan"
                       class="group block rounded-2xl bg-white p-2 pb-3.5 border border-[#ebe4d9] shadow-sm hover:shadow-md transition-shadow focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]">
                        <div class="relative aspect-[4/3] rounded-xl overflow-hidden bg-[#f3ede4]">
                            <img src="{{ asset('images/card-food.jpg') }}"
                                 alt="Penyaluran paket sembako dan pangan pokok"
                                 width="400"
                                 height="300"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="relative px-2 pt-5">
                            <div class="absolute -top-4 left-2 w-8 h-8 rounded-full bg-white border border-[#ebe4d9] shadow-xs flex items-center justify-center text-[#d44009]" aria-hidden="true">
                                <x-icon name="utensils" class="w-4 h-4" />
                            </div>
                            <h2 class="text-xs font-extrabold text-[#18181b] leading-snug">Pangan &amp; Sembako</h2>
                            <p class="text-[11px] text-[#57534e] font-medium truncate mt-0.5">Bantuan keluarga prasejahtera</p>
                        </div>
                    </a>
                </div>
            </div>

            {{-- MOBILE / TABLET HERO HANDS VISUAL (< lg only) --}}
            <div class="lg:hidden relative flex items-center justify-center h-[390px] sm:h-[460px] w-full overflow-hidden">
                <div class="w-[300px] h-[300px] sm:w-[370px] sm:h-[370px] rounded-full bg-[#efe6d6]" aria-hidden="true"></div>
                <img src="{{ asset('images/hero-hands-cutout.png') }}?v={{ $heroHandsVer }}"
                     alt="Ilustrasi uluran tangan dewasa membantu tangan anak kecil sebagai simbol solidaritas SocialCare"
                     width="1042"
                     height="1180"
                     class="absolute inset-y-0 left-1/2 -translate-x-1/2 h-full w-auto max-w-none block pointer-events-none select-none [mask-image:linear-gradient(to_bottom,transparent_0%,black_12%,black_84%,transparent_100%)]">
            </div>

            {{-- RIGHT EDGE STACK: Handwriting Note, Real DB Impact Pill, 4 Pillar Items (Zero Overlap Flow) --}}
            <div class="w-full lg:w-[250px] xl:w-[265px] shrink-0 flex flex-col space-y-6 lg:self-stretch lg:justify-end lg:pb-2 relative z-30">

                {{-- Handwritten Warm Accent Note (Positioned cleanly in top-right open area) --}}
                <div class="lg:mb-auto lg:pt-8 lg:text-right select-none" aria-hidden="true">
                    <span class="font-['Caveat',cursive] text-[26px] sm:text-[30px] font-bold text-[#786b59] leading-[1.1] inline-block -rotate-6">
                        Kebaikan Kecil,<br>
                        Dampak Besar
                        <span class="text-[#d44009] block text-xl mt-0.5">&#9825;</span>
                    </span>
                </div>

                {{-- Real DB Impact Pill (Partner Initials + Verified Amount) --}}
                <div class="bg-white rounded-full p-1.5 pr-5 border border-[#e5dfd4] shadow-sm inline-flex items-center space-x-3 self-start w-fit">
                    <div class="flex -space-x-2 shrink-0" aria-hidden="true">
                        @forelse ($partnerOrgs->take(3) as $index => $org)
                            @php
                                $words = explode(' ', trim($org->name));
                                $initials = strtoupper(substr($words[0] ?? 'S', 0, 1) . substr($words[1] ?? 'C', 0, 1));
                            @endphp
                            <span class="w-8 h-8 rounded-full border-2 border-white flex items-center justify-center text-[10px] font-black {{ $avatarColors[$index % count($avatarColors)] }}">
                                {{ $initials }}
                            </span>
                        @empty
                            <span class="w-8 h-8 rounded-full border-2 border-white flex items-center justify-center text-[10px] font-black bg-[#18181b] text-white">SC</span>
                        @endforelse
                    </div>
                    <div class="text-left">
                        <span class="text-sm font-black text-[#18181b] block leading-tight">{{ $formattedFundBadge }}</span>
                        <span class="text-[10px] text-[#57534e] font-semibold block leading-tight">{{ number_format($stats['verified_donations_count']) }} Donasi Sah</span>
                    </div>
                </div>

                {{-- 4 Vertically Stacked SocialCare Pillars (Clean Flex Flow, No Overlap) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4 pt-1">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full border border-[#f5d5c3] bg-white text-[#d44009] shadow-2xs flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="book-open" class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#18181b] leading-tight">Pendidikan</h3>
                            <p class="text-[11px] text-[#57534e] font-medium leading-tight mt-0.5">Beasiswa &amp; perlengkapan belajar</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full border border-[#f5d5c3] bg-white text-[#d44009] shadow-2xs flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="heart-pulse" class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#18181b] leading-tight">Kesehatan</h3>
                            <p class="text-[11px] text-[#57534e] font-medium leading-tight mt-0.5">Akses medis &amp; subsidi obat</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full border border-[#f5d5c3] bg-white text-[#d44009] shadow-2xs flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="package" class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#18181b] leading-tight">Pangan Pokok</h3>
                            <p class="text-[11px] text-[#57534e] font-medium leading-tight mt-0.5">Paket sembako bagi dhuafa</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full border border-[#f5d5c3] bg-white text-[#d44009] shadow-2xs flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="shield-check" class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-[#18181b] leading-tight">Akuntabilitas</h3>
                            <p class="text-[11px] text-[#57534e] font-medium leading-tight mt-0.5">Survei kelayakan &amp; audit terbuka</p>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</section>

{{-- 2. REAL-TIME IMPACT METRICS BAR --}}
<section id="statistik" class="py-10 sm:py-12 bg-[#f4efe8] border-b border-[#e5dfd4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8 text-center">
            <div>
                <p class="text-2xl sm:text-3xl font-black text-[#18181b] tracking-tight">
                    Rp {{ number_format($stats['total_donations_amount'], 0, ',', '.') }}
                </p>
                <p class="text-xs text-[#57534e] mt-1 font-semibold">Total Dana Sosial Masuk</p>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-[#c83b07] tracking-tight">
                    {{ number_format($stats['active_programs_count']) }}
                </p>
                <p class="text-xs text-[#57534e] mt-1 font-semibold">Program Donasi Aktif</p>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-[#047857] tracking-tight">
                    {{ number_format($stats['total_distributions_count']) }}
                </p>
                <p class="text-xs text-[#57534e] mt-1 font-semibold">Penyaluran Selesai</p>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-[#18181b] tracking-tight">
                    {{ number_format($stats['verified_organizations_count']) }}
                </p>
                <p class="text-xs text-[#57534e] mt-1 font-semibold">Lembaga Mitra Aktif</p>
            </div>
        </div>
    </div>
</section>

{{-- 3. FEATURED DONATION PROGRAMS --}}
<section id="programs" class="py-14 sm:py-20 bg-[#fdfbf7]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.15em] text-[#c83b07]">Pilihan Kebaikan</span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#18181b] tracking-tight mt-1">
                    Program Bantuan Siap Salur
                </h2>
                <p class="text-sm text-[#57534e] mt-1.5 max-w-xl">
                    Pilih program sosial yang ingin Anda dukung. Target dana, alokasi pengeluaran, dan bukti penyaluran dapat ditinjau secara terbuka.
                </p>
            </div>

            @if ($categories->isNotEmpty())
                <div class="flex items-center space-x-2 overflow-x-auto pb-2 md:pb-0">
                    <a href="/#programs"
                       class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full text-xs font-bold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009] {{ empty($selectedCategory) ? 'bg-[#d44009] text-white' : 'bg-white text-[#44403c] hover:bg-[#f3ede4] border border-[#e5dfd4]' }}">
                        Semua Kategori
                    </a>
                    @foreach ($categories as $cat)
                        <a href="/?category={{ $cat->slug }}#programs"
                           class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full text-xs font-bold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009] {{ $selectedCategory === $cat->slug ? 'bg-[#d44009] text-white' : 'bg-white text-[#44403c] hover:bg-[#f3ede4] border border-[#e5dfd4]' }}">
                            {{ $cat->name }} ({{ $cat->programs_count }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($featuredPrograms->isEmpty())
            <x-empty-state
                icon="layers"
                title="Belum Ada Program pada Kategori Ini"
                description="Belum terdapat program donasi aktif untuk filter yang dipilih. Silakan tampilkan semua kategori atau periksa program lainnya.">
                <a href="/#programs" class="inline-flex items-center px-5 py-2.5 rounded-full bg-[#d44009] text-white text-xs font-bold hover:bg-[#b83606] transition-colors">
                    Tampilkan Semua Program
                </a>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($featuredPrograms as $program)
                    <article class="bg-white rounded-3xl border border-[#ebe4d9] hover:shadow-md transition-shadow overflow-hidden flex flex-col justify-between group">
                        <div>
                            <a href="{{ route('public.programs.show', ['slug' => $program->slug]) }}"
                               class="block relative aspect-[16/10] bg-[#f3ede4] overflow-hidden">
                                <img src="{{ $program->display_image_url }}"
                                     alt="{{ $program->title }}"
                                     width="640"
                                     height="400"
                                     loading="lazy"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">

                                <div class="absolute top-3 left-3 flex items-center flex-wrap gap-1.5">
                                    @if ($program->category)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/95 text-[#18181b] shadow-xs">
                                            {{ $program->category->name }}
                                        </span>
                                    @endif
                                    @if ($program->is_urgent)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#cf3e09] text-white shadow-xs">
                                            Mendesak
                                        </span>
                                    @endif
                                </div>

                                <span class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full text-[11px] font-black bg-[#0f172a]/85 text-white">
                                    {{ number_format(min(100, (float) $program->progress_percentage), 0) }}% Terkumpul
                                </span>
                            </a>

                            <div class="p-5 space-y-3">
                                <div class="flex items-center space-x-1.5 text-xs text-[#57534e] font-medium">
                                    <x-icon name="building-2" class="w-3.5 h-3.5 text-[#c83b07] shrink-0" aria-hidden="true" />
                                    <span class="truncate">{{ $program->organization->name ?? 'Mitra SocialCare' }}</span>
                                </div>

                                <h3 class="text-base font-extrabold text-[#18181b] leading-snug line-clamp-2 group-hover:text-[#c83b07] transition-colors">
                                    <a href="{{ route('public.programs.show', ['slug' => $program->slug]) }}">
                                        {{ $program->title }}
                                    </a>
                                </h3>

                                <p class="text-xs text-[#57534e] leading-relaxed line-clamp-2">
                                    {{ $program->summary ?? strip_tags($program->description) }}
                                </p>

                                <div class="space-y-1.5 pt-1">
                                    <div class="w-full bg-[#f3ede4] rounded-full h-2 overflow-hidden" role="progressbar" aria-valuenow="{{ min(100, (int) $program->progress_percentage) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres dana terkumpul">
                                        <div class="bg-[#d44009] h-2 rounded-full transition-all duration-500" style="width: {{ min(100, $program->progress_percentage) }}%"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-xs">
                                        <div>
                                            <span class="text-[#57534e] block text-[10px] font-semibold">Terkumpul</span>
                                            <span class="font-black text-[#18181b]">Rp {{ number_format($program->collected_amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[#57534e] block text-[10px] font-semibold">Target</span>
                                            <span class="font-bold text-[#44403c]">Rp {{ number_format($program->target_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-[#faf8f4] border-t border-[#ebe4d9] flex items-center justify-between">
                            <span class="text-xs text-[#57534e] font-medium">
                                @if ($program->days_remaining !== null)
                                    <strong class="text-[#18181b]">{{ $program->days_remaining }}</strong> hari lagi
                                @else
                                    <span class="text-[#c83b07] font-bold">Program Terbuka</span>
                                @endif
                            </span>

                            <a href="/programs/{{ $program->slug }}"
                               class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full bg-[#d44009] hover:bg-[#b83606] text-white text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#18181b]">
                                <x-icon name="heart" class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Donasi</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- 4. EDITORIAL ACCOUNTABILITY WORKFLOW (Varied Asymmetric Composition) --}}
<section id="alur-kerja" class="py-16 sm:py-24 bg-white border-y border-[#e5dfd4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
            <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-28">
                <span class="text-xs font-bold uppercase tracking-[0.15em] text-[#c83b07]">Alur Akuntabilitas</span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#18181b] tracking-tight leading-tight">
                    Bagaimana SocialCare Menjaga Amanah Anda?
                </h2>
                <p class="text-sm text-[#57534e] leading-relaxed">
                    Kami menerapkan pemisahan tugas ketat (Separation of Duties) antara pencatat donasi, tim finance, petugas survei kelayakan, hingga auditor independen agar setiap bantuan sampai ke penerima yang berhak.
                </p>
                <div class="pt-2">
                    <a href="/complaints" class="inline-flex items-center space-x-2 min-h-[44px] text-xs font-bold text-[#c83b07] hover:text-[#18181b] transition-colors">
                        <span>Sampaikan Aspirasi atau Aduan</span>
                        <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7 divide-y divide-[#ebe4d9] border-t border-b border-[#ebe4d9]">
                <div class="py-6 flex items-start space-x-5">
                    <span class="text-lg font-black text-[#c83b07] tabular-nums pt-0.5">01</span>
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-[#18181b]">Donasi Uang &amp; Logistik Tercatat</h3>
                        <p class="text-sm text-[#57534e] leading-relaxed">
                            Donatur memilih program terverifikasi, menyelesaikan pembayaran melalui saluran resmi atau mengirimkan logistik beserta resi otomatis.
                        </p>
                    </div>
                </div>

                <div class="py-6 flex items-start space-x-5">
                    <span class="text-lg font-black text-[#c83b07] tabular-nums pt-0.5">02</span>
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-[#18181b]">Validasi Finance &amp; Rekonsiliasi Kas</h3>
                        <p class="text-sm text-[#57534e] leading-relaxed">
                            Tim Finance memeriksa mutasi rekening dan fisik barang gudang sebelum dana dibukukan ke buku besar program masing-masing yayasan.
                        </p>
                    </div>
                </div>

                <div class="py-6 flex items-start space-x-5">
                    <span class="text-lg font-black text-[#c83b07] tabular-nums pt-0.5">03</span>
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-[#18181b]">Survei Kelayakan &amp; Scoring Mustahik</h3>
                        <p class="text-sm text-[#57534e] leading-relaxed">
                            Petugas lapangan melakukan verifikasi langsung kondisi rumah dan ekonomi calon penerima bantuan menggunakan instrumen penilaian objektif.
                        </p>
                    </div>
                </div>

                <div class="py-6 flex items-start space-x-5">
                    <span class="text-lg font-black text-[#c83b07] tabular-nums pt-0.5">04</span>
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-[#18181b]">Serah Terima &amp; Pelaporan Publik</h3>
                        <p class="text-sm text-[#57534e] leading-relaxed">
                            Bantuan diserahkan disertai bukti foto dan tanda tangan penerima yang langsung tercatat di sistem transparansi dan audit log.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 5. RECENT VERIFIED DISTRIBUTIONS --}}
<section id="penyaluran" class="py-14 sm:py-20 bg-[#faf8f4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.15em] text-[#c83b07]">Dampak Langsung</span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#18181b] tracking-tight mt-1">
                    Penyaluran Bantuan Terkini
                </h2>
                <p class="text-sm text-[#57534e] mt-1 max-w-lg">
                    Catatan distribusi bantuan terverifikasi di lapangan. Identitas penerima manfaat disamarkan untuk menjaga privasi.
                </p>
            </div>
            <a href="/programs" class="text-xs font-bold text-[#c83b07] hover:text-[#18181b] inline-flex items-center space-x-1 shrink-0 min-h-[40px] transition-colors">
                <span>Jelajahi Semua Program</span>
                <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
            </a>
        </div>

        @if ($recentDistributions->isEmpty())
            <x-empty-state
                icon="truck"
                title="Belum Ada Riwayat Penyaluran"
                description="Penyaluran bantuan yang telah selesai diserahkan oleh petugas akan tampil secara otomatis di sini." />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($recentDistributions as $dist)
                    <div class="bg-white rounded-2xl p-5 border border-[#ebe4d9] space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-[#57534e] font-medium">
                                {{ $dist->distribution_date ? $dist->distribution_date->format('d M Y') : 'Baru saja' }}
                            </span>
                            <x-badge variant="success" size="sm" dot>Tersalurkan</x-badge>
                        </div>
                        <div>
                            <p class="text-[11px] text-[#57534e] font-medium">Penerima Manfaat</p>
                            <h3 class="text-sm font-extrabold text-[#18181b]">{{ $dist->masked_beneficiary_name }}</h3>
                        </div>
                        <div class="pt-2.5 border-t border-[#f3ede4] flex items-center justify-between gap-2 text-xs">
                            <span class="text-[#57534e] truncate">
                                {{ $dist->application?->assistanceType?->name ?? 'Bantuan Sosial' }}
                            </span>
                            <span class="text-[11px] font-bold text-[#c83b07] bg-[#fef3e2] px-2.5 py-0.5 rounded-md shrink-0 max-w-[130px] truncate">
                                {{ $dist->organization->name ?? 'Mitra Yayasan' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- 6. CALL TO ACTION --}}
<section class="py-16 sm:py-20 bg-[#18181b] text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-5">
        <h2 class="text-2xl sm:text-4xl font-black tracking-tight max-w-2xl mx-auto leading-tight">
            Mulai Kebaikan Nyata Hari Ini Bersama SocialCare
        </h2>
        <p class="text-sm sm:text-base text-slate-300 max-w-lg mx-auto leading-relaxed">
            Salurkan bantuan tepat guna kepada yang membutuhkan dan pantau penyalurannya secara langsung dari akun Anda.
        </p>
        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="/programs"
               class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 min-h-[48px] font-bold px-7 py-3 text-sm rounded-full bg-[#d44009] hover:bg-[#b83606] text-white transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <x-icon name="heart" class="w-4 h-4" aria-hidden="true" />
                <span>Pilih Program Donasi</span>
            </a>
            <a href="/login"
               class="w-full sm:w-auto inline-flex items-center justify-center min-h-[48px] font-bold px-7 py-3 text-sm rounded-full border border-slate-600 text-white hover:bg-white hover:text-[#18181b] transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                Masuk / Portal Yayasan
            </a>
        </div>
    </div>
</section>
@endsection
