<footer class="bg-[#f4efe8] text-[#18181b] pt-16 pb-12 border-t border-[#e5dfd4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-[#e5dfd4]">
            {{-- Col 1: Brand & Identity --}}
            <div class="lg:col-span-2 space-y-4">
                <a href="/" class="inline-flex items-center space-x-2.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#d44009] rounded-lg">
                    @if (! request()->is('/'))
                        <x-brand-mark class="w-9 h-9 shrink-0" aria-hidden="true" />
                    @endif
                    <div class="flex flex-col">
                        <span class="text-2xl sm:text-3xl font-black text-[#18181b] tracking-tight">SocialCare<span class="text-[#f95716]">.</span></span>
                        <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#57534e] mt-1">Sistem Manajemen Donasi &amp; Bantuan Sosial</span>
                    </div>
                </a>

                <p class="text-sm text-[#57534e] leading-relaxed max-w-sm">
                    Platform manajemen donasi dan bantuan sosial berbasis data nyata. Memastikan setiap rupiah dan barang yang dititipkan donatur tersalurkan secara akuntabel, tepat sasaran, dan terdokumentasi rapi.
                </p>

                <div class="flex flex-wrap gap-2.5 pt-1">
                    <div class="inline-flex items-center space-x-2 text-xs text-[#18181b] font-semibold bg-white border border-[#e5dfd4] rounded-full px-3.5 py-2 shadow-2xs">
                        <x-icon name="shield-check" class="w-4 h-4 text-[#d44009] shrink-0" aria-hidden="true" />
                        <span>Audit Keuangan &amp; Penyaluran Terbuka</span>
                    </div>
                    <div class="inline-flex items-center space-x-2 text-xs text-[#18181b] font-semibold bg-white border border-[#e5dfd4] rounded-full px-3.5 py-2 shadow-2xs">
                        <x-icon name="database" class="w-4 h-4 text-[#d44009] shrink-0" aria-hidden="true" />
                        <span>MySQL Multi-Tenant Integrity</span>
                    </div>
                </div>
            </div>

            {{-- Col 2: Program Donasi --}}
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#18181b] mb-4">Program Unggulan</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="/programs" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Semua Program</a></li>
                    <li><a href="/programs?category=bantuan-sembako-pangan" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Bantuan Sembako &amp; Pangan</a></li>
                    <li><a href="/programs?category=beasiswa-pendidikan-yatim" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Beasiswa Pendidikan Yatim</a></li>
                    <li><a href="/programs?category=layanan-kesehatan-lansia" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Layanan Kesehatan &amp; Lansia</a></li>
                    <li><a href="/#alur-kerja" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Alur Akuntabilitas</a></li>
                </ul>
            </div>

            {{-- Col 3: Akuntabilitas & Transparansi --}}
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#18181b] mb-4">Transparansi Publik</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="/#statistik" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Ringkasan Dana Sosial</a></li>
                    <li><a href="/#penyaluran" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Riwayat Penyaluran Bantuan</a></li>
                    <li><a href="/complaints" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Layanan Pengaduan &amp; Aspirasi</a></li>
                    <li><a href="/complaints/track" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Lacak Status Aduan</a></li>
                    <li><a href="/login" class="text-[#57534e] hover:text-[#b83606] font-medium transition-colors">Portal Admin &amp; Relawan</a></li>
                </ul>
            </div>

            {{-- Col 4: Kontak & Bantuan Operasional --}}
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#18181b] mb-4">Hubungi Kami</h3>
                <ul class="space-y-3 text-sm text-[#57534e]">
                    <li class="flex items-start space-x-2.5">
                        <x-icon name="map-pin" class="w-4 h-4 text-[#d44009] mt-0.5 shrink-0" aria-hidden="true" />
                        <span class="text-xs leading-relaxed">Gedung Pusat Yayasan Sosial, Jl. Kemanusiaan No. 88, Jakarta, Indonesia</span>
                    </li>
                    <li class="flex items-center space-x-2.5">
                        <x-icon name="mail" class="w-4 h-4 text-[#d44009] shrink-0" aria-hidden="true" />
                        <a href="mailto:bantuan@socialcare.org" class="text-xs hover:text-[#b83606] transition-colors">bantuan@socialcare.org</a>
                    </li>
                    <li class="flex items-center space-x-2.5">
                        <x-icon name="phone" class="w-4 h-4 text-[#d44009] shrink-0" aria-hidden="true" />
                        <span class="text-xs">+62 (021) 7890-1234</span>
                    </li>
                    <li class="flex items-center space-x-2.5">
                        <x-icon name="clock" class="w-4 h-4 text-[#d44009] shrink-0" aria-hidden="true" />
                        <span class="text-xs">Senin - Jumat: 08.00 - 17.00 WIB</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Bottom Copyright & System Status --}}
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between text-xs text-[#57534e] space-y-4 sm:space-y-0">
            <p>&copy; {{ date('Y') }} SocialCare Platform. Hak cipta dilindungi undang-undang.</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <span class="inline-flex items-center space-x-1.5 font-medium text-[#18181b]">
                    <span class="w-2 h-2 rounded-full bg-[#047857]" aria-hidden="true"></span>
                    <span>Database Engine: MySQL Terkoneksi</span>
                </span>
                <span class="text-[#d6cfc3]" aria-hidden="true">|</span>
                <span class="inline-flex items-center space-x-1 font-medium text-[#57534e]">
                    <x-icon name="smartphone" class="w-3.5 h-3.5 text-[#d44009]" aria-hidden="true" />
                    <span>PWA Offline-Ready</span>
                </span>
            </div>
        </div>
    </div>
</footer>
