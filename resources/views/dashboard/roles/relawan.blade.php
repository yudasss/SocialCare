<!-- DASHBOARD RELAWAN LAPANGAN -->
@php
    $rel = $roleData['relawan'] ?? [];
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Volunteer Field Hero (Bersih tanpa pengulangan Daftar Penyaluran dari Sidebar) -->
    <x-dashboard-hero
        eyebrow="Relawan Lapangan"
        context="Distribusi &amp; BAST Digital"
        title="Tugas Penyaluran"
        accent="Bantuan Hari Ini"
        subtitle="Penyaluran langsung paket sembako, dana tunai, atau logistik kepada mustahik terdaftar disertai unggahan dokumentasi serah terima resmi (BAST)." />

    <!-- 2. Grid 2 Kartu Metrik Relawan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-stat-card title="Tugas Penyaluran Aktif"
                     :value="$rel['my_active_tasks_count'] ?? 0"
                     subtext="Perlu Didistribusikan"
                     :isHero="true"
                     icon="clock" />

        <x-stat-card title="Penyaluran Selesai (BAST)"
                     :value="$rel['my_completed_tasks_count'] ?? 0"
                     subtext="Terserahterimakan Sah"
                     color="emerald"
                     icon="check-circle" />
    </div>

    <!-- 3. Daftar Tugas Penyaluran Pribadi (1 tombol unik Unggah BAST per tugas) -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                <x-icon name="package" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Antrean Penyaluran yang Ditugaskan kepada Anda</span>
            </h2>
            <x-badge variant="orange" size="sm">{{ count($rel['tasks_list'] ?? []) }} Tugas</x-badge>
        </div>

        <div class="mt-3 divide-y divide-[#ebe4d9]">
            @forelse ($rel['tasks_list'] ?? [] as $task)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-[#0f172a] text-sm">{{ $task->application->beneficiary->full_name ?? 'Penerima Bantuan' }}</span>
                            <x-badge variant="warning" size="sm" class="capitalize">{{ str_replace('_', ' ', $task->status) }}</x-badge>
                        </div>
                        <p class="text-[#57534e] mt-1">
                            Alamat: <span class="text-[#0f172a] font-medium">{{ $task->application->beneficiary->address ?? '-' }}</span>, {{ $task->application->beneficiary->city ?? '' }}
                        </p>
                        <p class="text-[11px] text-[#57534e] mt-0.5">
                            Kode Distribusi: <span class="font-mono font-semibold text-[#0f172a]">{{ $task->distribution_code }}</span> &bull;
                            Metode: {{ ucfirst(str_replace('_', ' ', $task->channel)) }}
                        </p>
                    </div>

                    <div class="flex items-center space-x-2 shrink-0">
                        <a href="/admin/distributions/{{ $task->id }}/bast"
                           class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-xs">
                            <x-icon name="signature" class="w-4 h-4" aria-hidden="true" />
                            <span>Unggah BAST Digital</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center">
                    <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                        <x-icon name="check-check" class="w-5 h-5" />
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">Semua Tugas Penyaluran Telah Selesai</p>
                    <p class="text-xs text-[#57534e] mt-0.5">Tidak ada antrean distribusi yang menunggu penyerahan.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
