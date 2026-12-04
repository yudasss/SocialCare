<!-- DASHBOARD MANAJER PROGRAM -->
@php
    $mp = $roleData['manajer_program'] ?? [];
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Program Manager Hero (Aksi unik: Buat Kampanye Baru) -->
    <x-dashboard-hero
        eyebrow="Manajer Program Sosial"
        context="Kampanye &amp; Alokasi Bantuan"
        title="Monitoring Dampak &amp;"
        accent="Kampanye Sosial"
        subtitle="Perencanaan program donasi, penggalangan dana terarah sesuai kebutuhan lapangan, dan pemantauan capaian target penerima manfaat.">
        <x-slot:actions>
            <a href="/admin/programs/create"
               class="inline-flex items-center space-x-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                <x-icon name="plus" class="w-4 h-4" aria-hidden="true" />
                <span>Buat Kampanye Baru</span>
            </a>
        </x-slot:actions>
    </x-dashboard-hero>

    <!-- 2. Grid 4 Kartu Metrik Program -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card title="Total Terkumpul"
                     :value="'Rp ' . number_format($mp['total_collected'] ?? 0, 0, ',', '.')"
                     subtext="Donasi Terverifikasi"
                     :isHero="true"
                     icon="banknote" />

        <x-stat-card title="Program Aktif"
                     :value="$mp['active_programs_count'] ?? 0"
                     subtext="Kampanye Terbuka"
                     icon="layers" />

        <x-stat-card title="Total Target Donasi"
                     :value="'Rp ' . number_format($mp['total_target'] ?? 0, 0, ',', '.')"
                     subtext="Target Seluruh Program"
                     icon="target" />

        <x-stat-card title="Capaian Rata-Rata"
                     :value="($mp['overall_percentage'] ?? 0) . '%'"
                     subtext="Persentase Target"
                     color="emerald"
                     icon="pie-chart" />
    </div>

    <!-- 3. Daftar Program Sosial Aktif dengan Foto & Progress Bar (1 tautan unik per kampanye) -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                <x-icon name="activity" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Perkembangan Kampanye Sosial Aktif</span>
            </h2>
            <x-badge variant="orange" size="sm">{{ count($mp['programs_list'] ?? []) }} Kampanye</x-badge>
        </div>

        <div class="mt-3 divide-y divide-[#ebe4d9]">
            @forelse ($mp['programs_list'] ?? [] as $prog)
                @php
                    $target = (float) $prog->target_amount;
                    $collected = (float) $prog->collected_amount;
                    $percent = $target > 0 ? min(100, round(($collected / $target) * 100)) : 0;
                @endphp
                <div class="py-4 flex flex-col sm:flex-row sm:items-center gap-4 text-xs">
                    <div class="w-full sm:w-28 aspect-[16/10] rounded-2xl overflow-hidden bg-[#efe6d6] border border-[#e2d8c7] shrink-0">
                        <img src="{{ $prog->display_image_url }}"
                             alt="{{ $prog->title }}"
                             width="160"
                             height="100"
                             loading="lazy"
                             class="w-full h-full object-cover">
                    </div>

                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-bold text-[#0f172a] text-sm truncate">
                                    {{ $prog->title }}
                                </h3>
                                <p class="text-[#57534e] mt-0.5">
                                    Kategori: <span class="font-semibold text-[#0f172a]">{{ $prog->category->name ?? 'Sosial' }}</span> &bull;
                                    Target: <span class="tabular-nums">Rp {{ number_format($target, 0, ',', '.') }}</span> &bull;
                                    Batas Waktu: {{ $prog->end_date ? \Carbon\Carbon::parse($prog->end_date)->format('d M Y') : 'Program Terbuka' }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-black text-[#0f172a] text-sm tabular-nums">Rp {{ number_format($collected, 0, ',', '.') }}</span>
                                <span class="text-xs font-bold text-[#c83b07] block">{{ $percent }}% tercapai</span>
                            </div>
                        </div>

                        <div class="w-full h-2 bg-[#f4efe8] rounded-full overflow-hidden"
                             role="progressbar"
                             aria-valuenow="{{ (int) $percent }}"
                             aria-valuemin="0"
                             aria-valuemax="100"
                             aria-label="Progres dana {{ $prog->title }}">
                            <div class="h-full bg-[#cf3e09] rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <a href="/admin/programs/{{ $prog->id }}"
                           class="inline-flex items-center space-x-1.5 min-h-[38px] px-4 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#b83606] hover:bg-[#cf3e09] hover:text-white border border-[#e2d8c7] transition-colors">
                            <span>Kelola</span>
                            <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-6">
                    <x-empty-state
                        icon="layers"
                        title="Belum Ada Program Sosial Aktif"
                        description="Klik tombol Buat Kampanye Baru di atas untuk menghimpun donasi masyarakat." />
                </div>
            @endforelse
        </div>
    </div>
</div>
