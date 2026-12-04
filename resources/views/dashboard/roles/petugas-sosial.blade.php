<!-- DASHBOARD PETUGAS SOSIAL -->
@php
    $ps = $roleData['petugas_sosial'] ?? [];
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Field Officer Hero (Bersih tanpa pengulangan menu Sidebar) -->
    <x-dashboard-hero
        eyebrow="Petugas Sosial Lapangan"
        context="Verifikasi &amp; Asesmen Kelayakan"
        title="Jadwal Survei &amp;"
        accent="Penilaian Mustahik"
        subtitle="Verifikasi berkas persyaratan, penilaian objektif kondisi ekonomi rumah tangga, dan rekomendasi bantuan sosial agar tepat sasaran." />

    <!-- 2. Grid 2 Kartu Metrik Survei Lapangan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-stat-card title="Survei Menunggu Kunjungan"
                     :value="$ps['my_surveys_pending_count'] ?? 0"
                     subtext="Tugas Lapangan Aktif"
                     :isHero="true"
                     icon="map-pin" />

        <x-stat-card title="Survei Selesai Diverifikasi"
                     :value="$ps['my_surveys_completed_count'] ?? 0"
                     subtext="Mustahik Tervalidasi"
                     color="emerald"
                     icon="check-circle" />
    </div>

    <!-- 3. Daftar Penugasan Lapangan Aktif (Tautan unik ke rincian berkas & asesmen per permohonan) -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                <x-icon name="calendar-clock" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Antrean Asesmen Permohonan Bansos</span>
            </h2>
            <x-badge variant="orange" size="sm">{{ count($ps['assigned_tasks_list'] ?? []) }} Antrean</x-badge>
        </div>

        <div class="mt-3 divide-y divide-[#ebe4d9]">
            @forelse ($ps['assigned_tasks_list'] ?? [] as $app)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-[#0f172a] text-sm">{{ $app->beneficiary->full_name ?? 'Mustahik' }}</span>
                            @if ($app->urgency_level === 'emergency')
                                <x-badge variant="danger" size="sm">Darurat</x-badge>
                            @endif
                        </div>
                        <p class="text-[#0f172a] mt-1 font-medium">
                            {{ $app->assistanceType->name ?? 'Bantuan Sosial' }} &bull;
                            <span class="text-[#57534e] font-normal">Alamat: {{ $app->beneficiary->address ?? '-' }}, {{ $app->beneficiary->city ?? '' }}</span>
                        </p>
                        <span class="text-[11px] text-[#57534e] mt-0.5 block">Kode: <span class="font-mono font-semibold text-[#0f172a]">{{ $app->application_code }}</span> &bull; Diajukan: {{ $app->created_at->diffForHumans() }}</span>
                    </div>

                    <div class="flex items-center space-x-2 shrink-0">
                        <a href="/admin/applications/{{ $app->id }}"
                           class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-xs">
                            <x-icon name="clipboard-pen" class="w-4 h-4" aria-hidden="true" />
                            <span>Tinjau &amp; Survei</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center">
                    <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                        <x-icon name="check-circle" class="w-5 h-5" />
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">Tidak Ada Antrean Asesmen</p>
                    <p class="text-xs text-[#57534e] mt-0.5">Semua permohonan yang ditugaskan telah selesai disurvei.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
