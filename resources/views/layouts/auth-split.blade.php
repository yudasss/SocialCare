@extends('layouts.base', [
    'title' => $title ?? 'Masuk Akun',
    'description' => $description ?? 'Portal donasi dan manajemen bantuan sosial akuntabel SocialCare',
])

@section('content')
<div class="min-h-screen relative overflow-hidden bg-[#f4efe8] flex items-center justify-center p-4 sm:p-6 lg:p-10 font-sans">

    {{-- Outer Warm Sand & Soft Apricot Floating Circles --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-[#efe6d6]"></div>
        <div class="absolute -bottom-32 -left-16 w-[440px] h-[440px] rounded-full bg-[#eae0ce]"></div>
        <div class="absolute top-10 right-10 w-72 h-72 rounded-full bg-[#f95716]/10"></div>
        <div class="absolute -bottom-24 right-16 w-80 h-80 rounded-full bg-[#efe6d6]"></div>
        <div class="hidden md:block absolute top-16 left-[18%] w-10 h-10 rounded-full bg-[#f95716]/15"></div>
        <div class="hidden md:block absolute bottom-16 right-[32%] w-12 h-12 rounded-full bg-[#f95716]/15"></div>
    </div>

    {{-- Main Curved Split Auth Card --}}
    <main class="relative z-10 w-full max-w-[980px] rounded-[28px] sm:rounded-[38px] overflow-hidden shadow-2xl shadow-[#d6c9b4]/60 bg-[#cf3e09] border border-[#e5dfd4] grid grid-cols-1 lg:grid-cols-12 min-h-[620px]">

        {{-- LEFT PANEL: Warm Ivory Canvas + Donation Illustration + Sweeping S-Curve Wave Divider --}}
        <div class="lg:col-span-7 min-w-0 relative bg-[#fdfbf7] flex flex-col justify-between p-6 sm:p-10 lg:pr-24 overflow-hidden min-h-[360px] lg:min-h-[620px]">

            {{-- Sweeping Vertical S-Curve SVG Divider on Desktop --}}
            <svg class="hidden lg:block absolute top-0 right-0 h-full w-32 text-[#cf3e09] pointer-events-none z-20"
                 viewBox="0 0 120 600"
                 preserveAspectRatio="none"
                 aria-hidden="true">
                <path fill="currentColor"
                      d="M42,0 C82,115 24,230 68,350 C102,445 96,530 64,600 L120,600 L120,0 Z" />
            </svg>

            {{-- Top Row: SocialCare. Brand Wordmark + Prominent Back to Landing Page Button --}}
            <div class="relative z-30 flex flex-wrap items-center justify-between gap-3">
                <a href="/" class="inline-flex items-center space-x-2.5 leading-tight group focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#cf3e09] rounded-lg">
                    <x-brand-mark class="w-9 h-9 shrink-0 group-hover:scale-105 transition-transform" aria-hidden="true" />
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-[#0f172a] tracking-tight">SocialCare<span class="text-[#f95716]">.</span></span>
                        <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#475569] mt-0.5">Portal Donasi &amp; Bantuan Sosial</span>
                    </div>
                </a>

                <a href="/"
                   class="inline-flex items-center space-x-2 min-h-[40px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            {{-- Center: Custom Left Illustration Slot (Defaults to Crisp Donation Editorial Vector PNG) --}}
            <div class="relative z-10 flex items-center justify-center my-4 lg:my-0 lg:-ml-4">
                @hasSection('auth-illustration')
                    @yield('auth-illustration')
                @else
                    @php
                        $loginIllusVer = @filemtime(public_path('images/login-donation-illustration.png')) ?: time();
                    @endphp
                    <img src="{{ asset('images/login-donation-illustration.png') }}?v={{ $loginIllusVer }}"
                         alt="Ilustrasi relawan perempuan dan laki-laki SocialCare menyalurkan donasi hati, koin kebaikan, buku pendidikan, dan paket pangan"
                         width="932"
                         height="758"
                         fetchpriority="high"
                         class="w-full max-w-[390px] sm:max-w-[440px] h-auto object-contain select-none">
                @endif
            </div>

            {{-- Bottom Left Platform Info --}}
            <div class="relative z-30 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#475569] font-medium pt-2">
                <div>
                    <p class="text-[#0f172a] font-semibold">&copy; {{ date('Y') }} SocialCare Platform</p>
                    <p>Manajemen Donasi &amp; Bantuan Sosial Terpadu</p>
                </div>
            </div>
        </div>

        {{-- RIGHT PANEL: Vibrant Burnt-Orange Panel --}}
        <div class="lg:col-span-5 min-w-0 relative bg-[#cf3e09] text-white flex flex-col justify-between px-6 py-8 sm:px-10 sm:py-11">

            {{-- Subtle Warm Glow Circles Inside Orange Panel --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute top-12 right-6 w-24 h-24 rounded-full bg-white/10"></div>
                <div class="absolute bottom-20 left-4 w-32 h-32 rounded-full bg-[#9e2e05]/35"></div>
            </div>

            {{-- Main Form Content Slot --}}
            <div class="relative z-10 my-auto space-y-5 w-full max-w-[360px] mx-auto">
                @yield('auth-form')
            </div>

            {{-- Bottom Right Support Footer --}}
            <div class="relative z-10 mt-8 lg:mt-4 text-center lg:text-right text-[11px] text-white/90">
                <p>Mengalami kendala akun? Hubungi kami di</p>
                <a href="mailto:bantuan@socialcare.org" class="text-white hover:underline font-bold">
                    bantuan@socialcare.org
                </a>
            </div>
        </div>

    </main>
</div>
@endsection
