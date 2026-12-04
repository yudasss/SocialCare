@php
    $isHome = request()->is('/');
@endphp

<header class="sticky top-0 z-40 transition-colors duration-200 border-b"
        x-data="{ mobileMenuOpen: false, scrolled: false }"
        x-init="scrolled = window.scrollY > 20"
        @scroll.window="scrolled = window.scrollY > 20"
        :class="scrolled || mobileMenuOpen || !{{ $isHome ? 'true' : 'false' }}
            ? 'bg-[#fdfbf7]/95 backdrop-blur-md border-[#ece4d8]'
            : 'bg-transparent border-transparent'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-[72px]">

            {{-- Left Group: Brand Wordmark + Desktop Navigation Links (Matches Reference Spacing) --}}
            <div class="flex items-center space-x-10 lg:space-x-12">
                <a href="/" class="inline-flex items-center shrink-0 min-h-[44px] rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]">
                    @if (! $isHome)
                        <x-brand-mark class="w-8 h-8 mr-2 shrink-0" aria-hidden="true" />
                    @endif
                    <span class="text-2xl font-black text-[#18181b] tracking-tight">SocialCare<span class="text-[#f95716]">.</span></span>
                </a>

                {{-- Desktop Navigation Links --}}
                <nav class="hidden md:flex items-center space-x-7 text-[13px] font-semibold text-[#44403c]" aria-label="Navigasi Utama">
                    <div class="relative py-2">
                        <a href="/"
                           class="inline-flex items-center min-h-[44px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-md {{ $isHome ? 'text-[#18181b] font-bold' : 'hover:text-[#18181b]' }}">
                            Beranda
                        </a>
                        @if ($isHome)
                            <div class="w-4 h-[3px] bg-[#f95716] rounded-full mx-auto -mt-2" aria-hidden="true"></div>
                        @endif
                    </div>

                    <a href="/programs"
                       class="inline-flex items-center min-h-[44px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-md {{ request()->is('programs*') ? 'text-[#18181b] font-bold' : 'hover:text-[#18181b]' }}">
                        Program Donasi
                    </a>

                    <a href="/#alur-kerja"
                       class="inline-flex items-center min-h-[44px] transition-colors hover:text-[#18181b] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-md">
                        Alur Kerja
                    </a>

                    <a href="/#penyaluran"
                       class="inline-flex items-center min-h-[44px] transition-colors hover:text-[#18181b] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-md">
                        Penyaluran
                    </a>

                    <a href="/complaints"
                       class="inline-flex items-center min-h-[44px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-md {{ request()->is('complaints*') ? 'text-[#18181b] font-bold' : 'hover:text-[#18181b]' }}">
                        Pengaduan
                    </a>
                </nav>
            </div>

            {{-- Desktop Auth & Primary Pill CTA --}}
            <div class="hidden md:flex items-center space-x-3">
                @auth
                    <a href="/dashboard"
                       class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full bg-white/95 border border-[#e5dfd4] text-[#18181b] hover:bg-[#f5efe6] font-semibold text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a href="/login"
                       class="inline-flex items-center min-h-[40px] px-4 py-2 text-xs font-bold text-[#18181b] bg-[#fdfbf7]/90 backdrop-blur-xs border border-[#ebe4d9] hover:bg-white rounded-full shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]">
                        Masuk
                    </a>
                @endauth

                <a href="/programs"
                   class="inline-flex items-center space-x-1.5 min-h-[44px] px-5 py-2.5 rounded-full bg-[#d44009] hover:bg-[#b83606] active:scale-[0.98] text-white font-bold text-xs shadow-sm transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#18181b]">
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    <span>Donasi Sekarang</span>
                </a>
            </div>

            {{-- Mobile Hamburger Toggle --}}
            <button @click="mobileMenuOpen = !mobileMenuOpen"
                    type="button"
                    class="md:hidden min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-[#18181b] hover:bg-[#f3ede4] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d44009]"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Buka menu navigasi">
                <svg x-show="!mobileMenuOpen" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                <svg x-show="mobileMenuOpen" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;" aria-hidden="true"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div x-show="mobileMenuOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         @keydown.escape.window="mobileMenuOpen = false"
         class="md:hidden border-b border-[#ece4d8] bg-[#fdfbf7] px-5 pt-2 pb-5 space-y-1 shadow-lg"
         style="display: none;">
        <a href="/" @click="mobileMenuOpen = false" class="flex items-center min-h-[44px] text-sm font-bold {{ $isHome ? 'text-[#c83b07]' : 'text-[#44403c]' }}">Beranda</a>
        <a href="/programs" @click="mobileMenuOpen = false" class="flex items-center min-h-[44px] text-sm font-semibold text-[#44403c] hover:text-[#18181b]">Program Donasi</a>
        <a href="/#alur-kerja" @click="mobileMenuOpen = false" class="flex items-center min-h-[44px] text-sm font-semibold text-[#44403c] hover:text-[#18181b]">Alur Kerja</a>
        <a href="/#penyaluran" @click="mobileMenuOpen = false" class="flex items-center min-h-[44px] text-sm font-semibold text-[#44403c] hover:text-[#18181b]">Penyaluran</a>
        <a href="/complaints" @click="mobileMenuOpen = false" class="flex items-center min-h-[44px] text-sm font-semibold text-[#44403c] hover:text-[#18181b]">Pengaduan</a>

        <div class="pt-3 border-t border-[#e5dfd4] flex items-center justify-between gap-3">
            @auth
                <a href="/dashboard" class="inline-flex items-center min-h-[44px] px-4 rounded-full border border-[#e5dfd4] bg-white text-xs font-bold text-[#18181b]">Dashboard</a>
            @else
                <a href="/login" class="inline-flex items-center min-h-[44px] px-4 rounded-full border border-[#e5dfd4] bg-white text-xs font-bold text-[#44403c]">Masuk Akun</a>
            @endauth
            <a href="/programs" class="inline-flex items-center justify-center space-x-1.5 min-h-[44px] px-5 rounded-full bg-[#d44009] text-white text-xs font-bold">
                <span>Donasi Sekarang</span>
            </a>
        </div>
    </div>
</header>
