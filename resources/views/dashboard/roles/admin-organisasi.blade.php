<!-- DASHBOARD ADMIN ORGANISASI (INTERNAL YAYASAN) -->
<div class="space-y-6">
    <!-- 1. Editorial Organization Tenant Hero (Aksi unik: Buat Program Baru, tanpa duplikat Portal Publik/Laporan Sidebar) -->
    <x-dashboard-hero
        :eyebrow="$roleName"
        :context="$user->organization->name ?? 'Organisasi Yayasan'"
        title="Sistem Operasional"
        accent="SocialCare"
        subtitle="Semua transaksi donasi uang, logistik barang, verifikasi survei kelayakan, dan distribusi bantuan terhubung langsung dengan basis data multi-tenant.">
        @can('programs.create')
            <x-slot:actions>
                <a href="/admin/programs/create"
                   class="inline-flex items-center space-x-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                    <x-icon name="plus" class="w-4 h-4" aria-hidden="true" />
                    <span>Buat Program Baru</span>
                </a>
            </x-slot:actions>
        @endcan
    </x-dashboard-hero>

    <!-- 2. Grid 6 Kartu Metrik Operasional (KPI bersih tanpa panah duplikat Sidebar) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-stat-card title="Donasi Terverifikasi"
                     :value="'Rp ' . number_format($metrics['total_donations_verified'] ?? 0, 0, ',', '.')"
                     subtext="Dana Masuk Sah"
                     :isHero="true"
                     icon="banknote" />

        <x-stat-card title="Donasi Barang"
                     :value="$metrics['total_goods_verified'] ?? 0"
                     subtext="Paket Diterima"
                     icon="package" />

        <x-stat-card title="Program Aktif"
                     :value="($metrics['active_programs'] ?? 0) . ' / ' . ($metrics['total_programs'] ?? 0)"
                     subtext="Kampanye Buka"
                     icon="layers" />

        <x-stat-card title="Penerima Bantuan"
                     :value="$metrics['total_beneficiaries'] ?? 0"
                     subtext="Mustahik Valid"
                     color="emerald"
                     icon="users" />

        <x-stat-card title="Verifikasi Donasi"
                     :value="$metrics['pending_verifications'] ?? 0"
                     subtext="Menunggu Review"
                     color="amber"
                     icon="clock" />

        <x-stat-card title="Penyaluran Selesai"
                     :value="$metrics['completed_distributions'] ?? 0"
                     subtext="Tersalurkan (BAST)"
                     color="emerald"
                     icon="truck" />
    </div>

    <!-- 3. Visualisasi Chart.js (Tren Pemasukan & Sebaran Kategori) -->
    @php
        $trendLabels = $monthlyTrends['labels'] ?? [];
        $trendDonations = $monthlyTrends['donations'] ?? [];
        $trendDistributions = $monthlyTrends['distributions'] ?? [];
        $totalTrendDonations = array_sum($trendDonations);
        $totalTrendDistributions = array_sum($trendDistributions);
        $peakTrendValue = ! empty($trendDonations) ? max($trendDonations) : 0;
        $peakTrendIndex = $peakTrendValue > 0 ? array_search($peakTrendValue, $trendDonations, true) : false;
        $peakTrendLabel = $peakTrendIndex !== false ? ($trendLabels[$peakTrendIndex] ?? '-') : 'Belum Ada';

        $catLabels = $categoryDistribution['labels'] ?? [];
        $catCounts = $categoryDistribution['counts'] ?? [];
        $catTotal = array_sum($catCounts);
        $catPalette = ['#cf3e09', '#0f172a', '#047857', '#d97706', '#57534e', '#9c2d05'];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-[24px] p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between space-y-5"
             x-data="dashboardTrendChart()">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="trending-up" class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-[#0f172a]">Bagaimana tren pemasukan dan penyaluran 6 bulan terakhir?</h2>
                            <p class="text-[11px] text-[#57534e] mt-0.5">Perbandingan arus dana masuk terverifikasi dan realisasi penyaluran per bulan</p>
                        </div>
                    </div>

                    <div class="inline-flex items-center p-1 rounded-full bg-[#f4efe8] border border-[#e2d8c7] shrink-0" role="group" aria-label="Pilih mode tampilan grafik">
                        <button type="button"
                                @click="setType('bar')"
                                :aria-pressed="(chartType === 'bar').toString()"
                                :class="chartType === 'bar' ? 'bg-[#cf3e09] text-white shadow-xs' : 'text-[#57534e] hover:text-[#0f172a]'"
                                class="min-h-[32px] px-3.5 py-1 rounded-full text-xs font-bold transition-colors">
                            Batang
                        </button>
                        <button type="button"
                                @click="setType('line')"
                                :aria-pressed="(chartType === 'line').toString()"
                                :class="chartType === 'line' ? 'bg-[#cf3e09] text-white shadow-xs' : 'text-[#57534e] hover:text-[#0f172a]'"
                                class="min-h-[32px] px-3.5 py-1 rounded-full text-xs font-bold transition-colors">
                            Kurva
                        </button>
                    </div>
                </div>

                <!-- Summary KPI Strip (100% Data Riil 6 Bulan) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9] px-4 py-3">
                        <div class="flex items-center space-x-2 text-[11px] font-bold text-[#57534e]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#cf3e09] shrink-0" aria-hidden="true"></span>
                            <span>Pemasukan (6 Bln)</span>
                        </div>
                        <p class="text-base sm:text-lg font-black text-[#0f172a] tracking-tight tabular-nums mt-1">
                            Rp {{ number_format($totalTrendDonations, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9] px-4 py-3">
                        <div class="flex items-center space-x-2 text-[11px] font-bold text-[#57534e]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#0f172a] shrink-0" aria-hidden="true"></span>
                            <span>Penyaluran (6 Bln)</span>
                        </div>
                        <p class="text-base sm:text-lg font-black text-[#0f172a] tracking-tight tabular-nums mt-1">
                            Rp {{ number_format($totalTrendDistributions, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9] px-4 py-3">
                        <span class="text-[11px] font-bold text-[#57534e] block">Puncak Pemasukan</span>
                        <div class="flex items-baseline justify-between gap-2 mt-1">
                            <p class="text-base sm:text-lg font-black text-[#c83b07] tracking-tight truncate">
                                {{ $peakTrendLabel }}
                            </p>
                            @if ($peakTrendValue > 0)
                                <span class="text-[11px] font-bold text-[#57534e] tabular-nums shrink-0">
                                    Rp {{ number_format($peakTrendValue / 1000000, 1, ',', '.') }} Jt
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="h-60 sm:h-64 w-full relative">
                <canvas x-ref="trendCanvas" class="w-full h-full" aria-label="Grafik tren pemasukan donasi dan penyaluran bantuan 6 bulan terakhir"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-[24px] p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between"
             x-data="dashboardCategoryChart()">
            <div>
                <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="pie-chart" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Bagaimana sebaran kategori program bantuan?</h2>
                            <p class="text-[11px] text-[#57534e] mt-0.5">Proporsi program aktif per kategori</p>
                        </div>
                    </div>
                </div>

                <div class="mt-5 h-48 sm:h-52 w-full relative flex items-center justify-center">
                    <canvas x-ref="categoryCanvas" class="w-full h-full {{ count($catLabels) === 0 ? 'hidden' : '' }}" aria-label="Diagram donat sebaran kategori program"></canvas>

                    @if (count($catLabels) > 0)
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-3xl font-black text-[#0f172a] leading-none tabular-nums">{{ $catTotal }}</span>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#57534e] mt-1">Program</span>
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center text-center p-4">
                            <x-icon name="folder-open" class="w-10 h-10 text-[#d6c9b4] mb-2" aria-hidden="true" />
                            <p class="text-xs font-bold text-[#0f172a]">Belum Ada Sebaran Kategori</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Tambahkan program donasi aktif untuk melihat proporsi kategori.</p>
                        </div>
                    @endif
                </div>
            </div>

            @if (count($catLabels) > 0)
                <div class="mt-5 pt-4 border-t border-[#ebe4d9] space-y-3">
                    @foreach ($catLabels as $idx => $catLabel)
                        @php
                            $catCount = (int) ($catCounts[$idx] ?? 0);
                            $catPct = $catTotal > 0 ? round(($catCount / $catTotal) * 100) : 0;
                            $sliceColor = $catPalette[$idx % count($catPalette)];
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center space-x-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $sliceColor }}" aria-hidden="true"></span>
                                    <span class="font-bold text-[#0f172a] truncate">{{ $catLabel }}</span>
                                </div>
                                <span class="font-bold text-[#57534e] tabular-nums shrink-0">{{ $catCount }} ({{ $catPct }}%)</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-[#f4efe8] overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500" style="width: {{ $catPct }}%; background-color: {{ $sliceColor }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- 4. Antrean Tugas Prioritas Operasional (Zero Duplicate Row/Header/Footer Buttons) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Antrean 1: Donasi Menunggu Verifikasi -->
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-[#fef3c7] text-[#92400e] border border-[#fde68a] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="clock" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Donasi Menunggu Verifikasi</h2>
                            <p class="text-xs text-[#57534e]">{{ $pendingDonationsList->count() }} bukti transfer perlu diaudit</p>
                        </div>
                    </div>
                    @if ($pendingDonationsList->isNotEmpty())
                        @can('donations.verify')
                            <a href="/admin/donations/money?status=pending"
                               class="inline-flex items-center space-x-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#b83606] hover:bg-[#cf3e09] hover:text-white border border-[#e2d8c7] transition-colors">
                                <span>Filter Pending</span>
                                <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                            </a>
                        @endcan
                    @endif
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($pendingDonationsList as $pendingDonation)
                        <div class="py-3.5 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0f172a] truncate">{{ $pendingDonation->donor_name }}</p>
                                <p class="text-[#57534e] truncate mt-0.5">
                                    {{ $pendingDonation->program->title ?? 'Donasi Umum' }} &bull;
                                    <span class="font-semibold text-[#0f172a]">{{ $pendingDonation->donation_code }}</span>
                                </p>
                                <span class="text-[11px] text-[#57534e]">{{ $pendingDonation->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-[#0f172a] text-sm tabular-nums">
                                    Rp {{ number_format($pendingDonation->payment->total_amount ?? $pendingDonation->payment->nominal_amount ?? 0, 0, ',', '.') }}
                                </div>
                                <x-badge variant="warning" size="sm" class="mt-1">Menunggu</x-badge>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                                <x-icon name="check-check" class="w-5 h-5" />
                            </div>
                            <p class="text-xs font-bold text-[#0f172a]">Semua Donasi Telah Terverifikasi</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Tidak ada antrean bukti transfer yang tertunda.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Antrean 2: Pengajuan Bantuan Masuk (Tautan spesifik per ID permohonan) -->
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="clipboard-check" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Pengajuan Bantuan Masuk</h2>
                            <p class="text-xs text-[#57534e]">Permohonan mustahik menunggu survei / tinjauan</p>
                        </div>
                    </div>
                    <x-badge variant="orange" size="sm">{{ $pendingApplicationsList->count() }} Permohonan</x-badge>
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($pendingApplicationsList as $pendingApp)
                        <div class="py-3.5 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center space-x-2">
                                    <p class="font-bold text-[#0f172a] truncate">{{ $pendingApp->beneficiary->full_name ?? 'Mustahik' }}</p>
                                    @if ($pendingApp->urgency_level === 'emergency')
                                        <x-badge variant="danger" size="sm">Darurat</x-badge>
                                    @endif
                                </div>
                                <p class="text-[#57534e] truncate mt-0.5">
                                    {{ $pendingApp->assistanceType->name ?? 'Bantuan Sosial' }} &bull;
                                    <span>{{ $pendingApp->beneficiary->city ?? '-' }}</span>
                                </p>
                                <span class="text-[11px] text-[#57534e]">Diajukan: {{ $pendingApp->submission_date ? \Carbon\Carbon::parse($pendingApp->submission_date)->diffForHumans() : '-' }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                @can('applications.review')
                                    <a href="/admin/applications/{{ $pendingApp->id }}"
                                       class="inline-flex items-center space-x-1 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#b83606] hover:bg-[#cf3e09] hover:text-white border border-[#e2d8c7] transition-colors">
                                        <span>Tinjau Berkas</span>
                                        <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                                    </a>
                                @else
                                    <x-badge size="sm" class="capitalize">{{ str_replace('_', ' ', $pendingApp->status) }}</x-badge>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <div class="w-11 h-11 rounded-2xl bg-[#efe6d6] text-[#b83606] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                                <x-icon name="inbox" class="w-5 h-5" />
                            </div>
                            <p class="text-xs font-bold text-[#0f172a]">Tidak Ada Pengajuan Tertunda</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Semua permohonan telah ditindaklanjuti atau disurvei.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
