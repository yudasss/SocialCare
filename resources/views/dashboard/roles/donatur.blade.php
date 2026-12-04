<!-- DASHBOARD DONATUR PUBLIK (BERSIH TANPA DUPLIKASI TOMBOL SIDEBAR/HERO) -->
@php
    $don = $roleData['donatur'] ?? [];
    $chartMonths = $don['chart_months'] ?? [];
    $chartMax = (float) ($don['chart_max_amount'] ?? 0);
    $featuredPrograms = $don['featured_programs'] ?? collect();
    $recentList = $don['recent_donations_list'] ?? collect();

    $yStep4 = $chartMax > 0 ? $chartMax : 0;
    $yStep3 = $chartMax > 0 ? round($chartMax * 0.75) : 0;
    $yStep2 = $chartMax > 0 ? round($chartMax * 0.5) : 0;
    $yStep1 = $chartMax > 0 ? round($chartMax * 0.25) : 0;

    $formatAxis = function (float $val): string {
        if ($val <= 0) {
            return 'Rp 0';
        }
        if ($val >= 1000000) {
            return 'Rp ' . number_format($val / 1000000, 1, ',', '.') . ' Jt';
        }
        if ($val >= 1000) {
            return 'Rp ' . number_format($val / 1000, 0, ',', '.') . ' Rb';
        }
        return 'Rp ' . number_format($val, 0, ',', '.');
    };
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Donor Hero (Menu Program Donasi & Riwayat Donasi sudah tersedia rapi di Sidebar) -->
    <x-dashboard-hero
        eyebrow="Portal Donatur Publik"
        :context="($don['verified_donations_count'] ?? 0) . ' Donasi Terverifikasi'"
        title="Uluran Tangan Anda"
        accent="Mengubah Hidup"
        subtitle="Pantau seluruh kontribusi kebaikan Anda, progres kampanye sosial yang Anda dukung, serta status kuitansi transaksi secara transparan." />

    <!-- 2. Grid 4 Kartu Metrik Donatur (100% Data Riil MySQL, bersih tanpa panah duplikat) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card title="Donasi Bulan Ini"
                     :value="'Rp ' . number_format($don['this_month_donated'] ?? 0, 0, ',', '.')"
                     subtext="Terverifikasi Sah"
                     :isHero="true"
                     icon="wallet" />

        <x-stat-card title="Akumulasi Donasi Anda"
                     :value="'Rp ' . number_format($don['total_donated'] ?? 0, 0, ',', '.')"
                     subtext="{{ $don['total_transactions'] ?? 0 }} Total Transaksi"
                     icon="credit-card" />

        <x-stat-card :title="($don['has_supported_programs'] ?? false) ? 'Capaian Program Didukung' : 'Capaian Kampanye Aktif'"
                     :value="($don['goal_percentage'] ?? 0) . '%'"
                     :subtext="'Rp ' . number_format($don['goal_collected'] ?? 0, 0, ',', '.') . ' terkumpul'"
                     color="emerald"
                     icon="target" />

        <x-stat-card title="Program Didukung"
                     :value="$don['supported_programs_count'] ?? 0"
                     :badge="($don['pending_donations_count'] ?? 0) > 0 ? ($don['pending_donations_count'] . ' Menunggu Bayar') : null"
                     :subtext="($don['platform_distributions_count'] ?? 0) . ' Penyaluran BAST'"
                     color="{{ ($don['pending_donations_count'] ?? 0) > 0 ? 'amber' : 'brand' }}"
                     icon="heart-handshake" />
    </div>

    <!-- 3. Middle Section: Riwayat Donasi 5 Bulan & Program Pilihan Terbuka -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left (7 cols): Riwayat Kontribusi 5 Bulan Terakhir -->
        <div class="lg:col-span-7 rounded-[24px] bg-white p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#efe6d6] text-[#b83606] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="bar-chart-2" class="w-4 h-4" />
                        </div>
                        <h2 class="text-sm font-bold text-[#0f172a]">Bagaimana tren kontribusi Anda 5 bulan terakhir?</h2>
                    </div>
                    <x-badge variant="orange" size="sm">5 Bulan Terakhir</x-badge>
                </div>

                <!-- Summary Sub-metrics (Riil dari DB) -->
                <div class="grid grid-cols-2 gap-4 py-4">
                    <div>
                        <p class="text-xs font-medium text-[#57534e]">Total Donasi Terverifikasi</p>
                        <p class="text-xl sm:text-2xl font-black text-[#0f172a] tracking-tight mt-1 tabular-nums">
                            Rp {{ number_format($don['total_donated'] ?? 0, 0, ',', '.') }}
                        </p>
                        <p class="text-[11px] font-semibold text-[#047857] mt-1">
                            {{ $don['verified_donations_count'] ?? 0 }} transaksi selesai diverifikasi
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-[#57534e]">Menunggu Pembayaran / Review</p>
                        <p class="text-xl sm:text-2xl font-black text-[#0f172a] tracking-tight mt-1 tabular-nums">
                            {{ $don['pending_donations_count'] ?? 0 }} Transaksi
                        </p>
                        <p class="text-[11px] font-semibold text-[#57534e] mt-1">
                            @if (($don['pending_donations_count'] ?? 0) > 0)
                                Segera selesaikan tagihan aktif Anda
                            @else
                                Tidak ada tagihan tertunda
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <!-- Bar Chart (Dynamic Real Scale) -->
            <div class="pt-3" id="statistics">
                <div class="relative w-full">
                    <div class="absolute inset-0 flex flex-col justify-between pointer-events-none pb-7">
                        <div class="border-b border-dashed border-[#ebe4d9] w-full flex items-center"><span class="text-[10px] text-[#57534e] font-mono -translate-y-2.5 bg-white pr-1">{{ $formatAxis($yStep4) }}</span></div>
                        <div class="border-b border-dashed border-[#ebe4d9] w-full flex items-center"><span class="text-[10px] text-[#57534e] font-mono -translate-y-2.5 bg-white pr-1">{{ $formatAxis($yStep3) }}</span></div>
                        <div class="border-b border-dashed border-[#ebe4d9] w-full flex items-center"><span class="text-[10px] text-[#57534e] font-mono -translate-y-2.5 bg-white pr-1">{{ $formatAxis($yStep2) }}</span></div>
                        <div class="border-b border-dashed border-[#ebe4d9] w-full flex items-center"><span class="text-[10px] text-[#57534e] font-mono -translate-y-2.5 bg-white pr-1">{{ $formatAxis($yStep1) }}</span></div>
                        <div class="border-b border-[#e5dfd4] w-full flex items-center"><span class="text-[10px] text-[#57534e] font-mono -translate-y-2.5 bg-white pr-1">Rp 0</span></div>
                    </div>

                    <div class="relative z-10 h-48 flex items-end justify-around pl-16 pr-2 pb-6">
                        @foreach ($chartMonths as $m)
                            <div class="flex flex-col items-center group relative h-full justify-end">
                                @if (! empty($m['is_peak']))
                                    <div class="mb-2 z-30 flex flex-col items-center pointer-events-none">
                                        <div class="bg-[#0f172a] text-white px-2.5 py-1 rounded-xl text-center shadow-md">
                                            <p class="text-[10px] font-black leading-none tabular-nums">{{ $m['peak_amount'] }}</p>
                                            <p class="text-[9px] text-white/80 leading-tight mt-0.5">{{ $m['full_label'] }}</p>
                                        </div>
                                        <div class="w-2 h-2 bg-[#0f172a] rotate-45 -mt-1"></div>
                                    </div>
                                @endif

                                <div class="flex items-end space-x-1.5 sm:space-x-2">
                                    <div class="w-4 sm:w-5 bg-[#cf3e09] rounded-t-xl transition-all duration-300"
                                         style="height: {{ $m['verified_px'] ?? 6 }}px;"
                                         title="Donasi Terverifikasi ({{ $m['full_label'] }}): Rp {{ number_format($m['verified_amount'] ?? 0, 0, ',', '.') }}">
                                    </div>
                                    <div class="w-4 sm:w-5 bg-[#d6c9b4] rounded-t-xl transition-all duration-300"
                                         style="height: {{ $m['pending_px'] ?? 6 }}px;"
                                         title="Menunggu Pembayaran ({{ $m['full_label'] }}): Rp {{ number_format($m['pending_amount'] ?? 0, 0, ',', '.') }}">
                                    </div>
                                </div>

                                <span class="text-xs font-bold text-[#57534e] mt-2">{{ $m['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($chartMax <= 0)
                    <p class="text-xs text-[#57534e] text-center pb-2">
                        Belum ada donasi tercatat dalam 5 bulan terakhir. Grafik akan terisi otomatis setelah transaksi Anda terverifikasi.
                    </p>
                @endif

                <div class="flex items-center justify-center space-x-6 pt-3 border-t border-[#ebe4d9] text-xs">
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded-full bg-[#cf3e09]" aria-hidden="true"></span>
                        <span class="text-[#0f172a] text-xs font-bold">Donasi Terverifikasi</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded-full bg-[#d6c9b4]" aria-hidden="true"></span>
                        <span class="text-[#57534e] text-xs font-semibold">Menunggu Pembayaran</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right (5 cols): Program Bantuan Pilihan (1 tombol Donasi unik per program -> langsung ke checkout) -->
        <div class="lg:col-span-5 rounded-[24px] bg-white p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#efe6d6] text-[#b83606] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="compass" class="w-4 h-4" />
                        </div>
                        <h2 class="text-sm font-bold text-[#0f172a]">Program Siap Salur Saat Ini</h2>
                    </div>
                    <span class="text-[11px] font-bold text-[#57534e]">{{ $featuredPrograms->count() }} Pilihan</span>
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($featuredPrograms as $prog)
                        @php
                            $pct = min(100, (float) $prog->progress_percentage);
                        @endphp
                        <div class="py-3.5 flex items-center gap-3.5">
                            <div class="w-20 aspect-[4/3] rounded-xl overflow-hidden bg-[#efe6d6] border border-[#e2d8c7] shrink-0">
                                <img src="{{ $prog->display_image_url }}"
                                     alt="{{ $prog->title }}"
                                     width="120"
                                     height="90"
                                     loading="lazy"
                                     class="w-full h-full object-cover">
                            </div>

                            <div class="flex-1 min-w-0 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('public.programs.show', ['slug' => $prog->slug]) }}"
                                       class="text-xs font-bold text-[#0f172a] hover:text-[#c83b07] line-clamp-2 leading-snug transition-colors">
                                        {{ $prog->title }}
                                    </a>
                                    <span class="text-[11px] font-black text-[#c83b07] shrink-0 tabular-nums">{{ number_format($pct, 0) }}%</span>
                                </div>

                                <div class="w-full h-1.5 rounded-full bg-[#f4efe8] overflow-hidden">
                                    <div class="h-full rounded-full bg-[#cf3e09]" style="width: {{ $pct }}%"></div>
                                </div>

                                <div class="flex items-center justify-between text-[11px] text-[#57534e]">
                                    <span class="truncate">{{ $prog->organization->name ?? 'Mitra SocialCare' }}</span>
                                    <a href="{{ route('public.donations.checkout', ['slug' => $prog->slug]) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white font-bold shrink-0 ml-2 transition-colors">
                                        Donasi
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6">
                            <x-empty-state
                                icon="layers"
                                title="Belum Ada Program Aktif"
                                description="Program penggalangan dana aktif akan muncul secara otomatis di sini." />
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Bottom Section: Riwayat Transaksi Terakhir -->
    <div class="rounded-[24px] bg-white p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7] flex items-center justify-center shrink-0" aria-hidden="true">
                    <x-icon name="history" class="w-4 h-4" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-[#0f172a]">Riwayat Transaksi Donasi Saya</h2>
                    <p class="text-xs text-[#57534e] mt-0.5">Daftar transaksi donasi terbaru beserta status verifikasi dan tanda terima resmi</p>
                </div>
            </div>
            <span class="text-xs font-semibold text-[#57534e]">{{ $recentList->count() }} Terbaru</span>
        </div>

        <div class="mt-3 divide-y divide-[#ebe4d9]">
            @forelse ($recentList as $item)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-[#0f172a] text-sm truncate">
                                {{ $item->program->title ?? 'Donasi Umum SocialCare' }}
                            </span>
                            @if ($item->status === 'verified')
                                <x-badge variant="success" size="sm">Terverifikasi</x-badge>
                            @elseif ($item->status === 'pending')
                                <x-badge variant="warning" size="sm">Menunggu Pembayaran</x-badge>
                            @else
                                <x-badge size="sm">{{ ucfirst($item->status) }}</x-badge>
                            @endif
                        </div>
                        <p class="text-[#57534e] text-xs mt-1">
                            Kode: <span class="font-mono text-[#0f172a] font-semibold">{{ $item->donation_code }}</span> &bull;
                            Waktu: {{ $item->created_at->format('d M Y H:i') }}
                        </p>
                    </div>

                    <div class="flex items-center space-x-3 shrink-0">
                        <span class="font-black text-[#0f172a] text-base tabular-nums">
                            Rp {{ number_format($item->payment->total_amount ?? $item->payment->nominal_amount ?? 0, 0, ',', '.') }}
                        </span>

                        @if ($item->status === 'pending')
                            <a href="/donations/{{ $item->donation_code }}/pay"
                               class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-xs">
                                Bayar Sekarang
                            </a>
                        @else
                            <a href="/donations/{{ $item->donation_code }}/success"
                               class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full text-xs font-bold bg-[#efe6d6] hover:bg-[#cf3e09] text-[#b83606] hover:text-white border border-[#e2d8c7] transition-colors">
                                Kuitansi
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6">
                    <x-empty-state
                        icon="heart"
                        title="Belum Ada Riwayat Donasi"
                        description="Pilih program aktif di atas atau gunakan menu Program Donasi di sidebar untuk menyalurkan kebaikan pertama Anda." />
                </div>
            @endforelse
        </div>
    </div>
</div>
