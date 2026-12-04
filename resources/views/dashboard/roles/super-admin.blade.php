<!-- DASHBOARD SUPER ADMIN PLATFORM -->
@php
    $sa = $roleData['super_admin'] ?? [];
    $paymentDriver = strtoupper((string) config('payment.default', 'midtrans'));
    $isProd = (bool) config('payment.midtrans.is_production', false);
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Platform Control Hero (Aksi unik: Daftarkan Yayasan Baru) -->
    <x-dashboard-hero
        eyebrow="Super Admin Platform"
        context="Multi-Tenant Master Control"
        title="Pusat Kendali Platform"
        accent="SocialCare"
        subtitle="Pemantauan agregat seluruh yayasan terdaftar, inspeksi legalitas lembaga baru, eskalasi pengaduan masyarakat, serta jejak audit global.">
        <x-slot:actions>
            <a href="/admin/organizations/create"
               class="inline-flex items-center space-x-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs font-bold text-white bg-[#cf3e09] hover:bg-[#b83606] shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                <x-icon name="plus" class="w-4 h-4" aria-hidden="true" />
                <span>Daftarkan Yayasan</span>
            </a>
        </x-slot:actions>
    </x-dashboard-hero>

    <!-- 2. Grid 6 Kartu Metrik Platform Global (KPI Bersih tanpa panah duplikat Sidebar) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-stat-card title="Total Donasi Platform"
                     :value="'Rp ' . number_format($sa['total_platform_donations'] ?? 0, 0, ',', '.')"
                     subtext="Agregat Seluruh Yayasan"
                     :isHero="true"
                     icon="banknote" />

        <x-stat-card title="Total Yayasan"
                     :value="$sa['total_organizations'] ?? 0"
                     subtext="Organisasi Terdaftar"
                     icon="building-2" />

        <x-stat-card title="Yayasan Aktif"
                     :value="$sa['verified_organizations'] ?? 0"
                     subtext="Terverifikasi Sah"
                     color="emerald"
                     icon="check-circle" />

        <x-stat-card title="Menunggu Verifikasi"
                     :value="$sa['pending_organizations'] ?? 0"
                     subtext="Antrean Review"
                     color="amber"
                     icon="clock" />

        <x-stat-card title="Total Donatur"
                     :value="$sa['total_donors'] ?? 0"
                     subtext="Pengguna Publik"
                     icon="users" />

        <x-stat-card title="Pusat Pengaduan"
                     :value="$sa['pending_complaints'] ?? 0"
                     subtext="Tiket Terbuka"
                     color="rose"
                     icon="alert-circle" />
    </div>

    <!-- 3. Antrean Verifikasi Yayasan & Eskalasi Aduan Prioritas -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Antrean 1: Yayasan Baru Menunggu Verifikasi -->
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-[#fef3c7] text-[#92400e] border border-[#fde68a] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="building" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Pendaftaran Yayasan Menunggu Verifikasi</h2>
                            <p class="text-xs text-[#57534e]">Pemeriksaan legalitas lembaga sosial baru</p>
                        </div>
                    </div>
                    <x-badge variant="warning" size="sm">{{ count($sa['pending_orgs_list'] ?? []) }} Antrean</x-badge>
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($sa['pending_orgs_list'] ?? [] as $pendingOrg)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#0f172a] truncate">{{ $pendingOrg->name }}</p>
                                <p class="text-[11px] text-[#57534e] truncate mt-0.5">
                                    {{ $pendingOrg->email ?? '-' }} &bull; {{ $pendingOrg->city ?? 'Indonesia' }}
                                </p>
                                <span class="text-[11px] text-[#57534e]">Didaftarkan: {{ $pendingOrg->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <a href="/admin/organizations/{{ $pendingOrg->id }}"
                                   class="inline-flex items-center space-x-1 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#b83606] hover:bg-[#cf3e09] hover:text-white border border-[#e2d8c7] transition-colors">
                                    <span>Tinjau Legalitas</span>
                                    <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                                <x-icon name="check-check" class="w-5 h-5" />
                            </div>
                            <p class="text-xs font-bold text-[#0f172a]">Semua Yayasan Terverifikasi</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Tidak ada permohonan registrasi yayasan yang tertunda.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Antrean 2: Eskalasi Pengaduan Lintas Organisasi -->
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="alert-octagon" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Eskalasi Pengaduan Prioritas Tinggi</h2>
                            <p class="text-xs text-[#57534e]">Pusat penyelesaian sengketa &amp; transparansi publik</p>
                        </div>
                    </div>
                    <x-badge variant="danger" size="sm">{{ count($sa['escalated_complaints'] ?? []) }} Tiket</x-badge>
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($sa['escalated_complaints'] ?? [] as $complaint)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center space-x-2">
                                    <span class="font-bold text-xs text-[#0f172a]">{{ $complaint->ticket_code }}</span>
                                    <x-badge variant="danger" size="sm">Mendesak</x-badge>
                                </div>
                                <p class="text-xs text-[#0f172a] truncate mt-1 font-medium">{{ $complaint->subject }}</p>
                                <span class="text-[11px] text-[#57534e]">{{ $complaint->reporter_name }} &bull; {{ $complaint->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <a href="/admin/complaints/{{ $complaint->id }}"
                                   class="inline-flex items-center space-x-1 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#fef2f2] text-[#b91c1c] hover:bg-[#b91c1c] hover:text-white border border-[#fecaca] transition-colors">
                                    <span>Investigasi</span>
                                    <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                                <x-icon name="shield-check" class="w-5 h-5" />
                            </div>
                            <p class="text-xs font-bold text-[#0f172a]">Tidak Ada Eskalasi Kritis</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Seluruh aduan masyarakat ditangani sesuai SLA.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Status Kesehatan Integrasi Sistem & Audit Feed -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-[#0f172a] pb-3 border-b border-[#ebe4d9] flex items-center space-x-2">
                <x-icon name="server" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Status Konfigurasi Layanan</span>
            </h2>

            <div class="space-y-2.5">
                <div class="flex items-center justify-between p-3 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#059669]" aria-hidden="true"></span>
                        <span class="text-xs font-bold text-[#0f172a]">Koneksi Basis Data</span>
                    </div>
                    <span class="text-[11px] font-bold text-[#047857]">{{ strtoupper((string) config('database.default')) }} Aktif</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#059669]" aria-hidden="true"></span>
                        <span class="text-xs font-bold text-[#0f172a]">Payment Gateway ({{ $paymentDriver }})</span>
                    </div>
                    <span class="text-[11px] font-bold text-[#047857]">{{ $isProd ? 'Produksi' : 'Sandbox' }}</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#059669]" aria-hidden="true"></span>
                        <span class="text-xs font-bold text-[#0f172a]">Broadcast Driver</span>
                    </div>
                    <span class="text-[11px] font-bold text-[#57534e]">{{ strtoupper((string) config('broadcasting.default', 'log')) }}</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-2xl bg-[#fdfbf7] border border-[#ebe4d9]">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#059669]" aria-hidden="true"></span>
                        <span class="text-xs font-bold text-[#0f172a]">Queue Connection</span>
                    </div>
                    <span class="text-[11px] font-bold text-[#57534e]">{{ strtoupper((string) config('queue.default', 'sync')) }}</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
            <div class="flex items-center justify-between pb-3 border-b border-[#ebe4d9]">
                <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                    <x-icon name="shield" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                    <span>Jejak Audit Trail Global (Append-Only)</span>
                </h2>
                <x-badge variant="orange" size="sm">Realtime</x-badge>
            </div>

            <div class="mt-3 divide-y divide-[#ebe4d9]">
                @forelse ($sa['global_activities'] ?? [] as $activity)
                    <div class="py-3 flex items-start justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <p class="font-semibold text-[#0f172a]">{{ $activity->description }}</p>
                            <span class="text-[11px] text-[#57534e] mt-0.5 block">
                                {{ $activity->user->name ?? 'Sistem' }} &bull; IP: {{ $activity->ip_address ?? '-' }} &bull; {{ $activity->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <x-badge size="sm" class="capitalize shrink-0">{{ $activity->action }}</x-badge>
                    </div>
                @empty
                    <div class="py-8 text-center text-[#57534e] text-xs">
                        Belum ada catatan aktivitas sistem.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
