<!-- DASHBOARD PENERIMA BANTUAN (MUSTAHIK) -->
@php
    $mus = $roleData['mustahik'] ?? [];
    $latestApp = $mus['latest_application'] ?? null;
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Beneficiary Hero (Aksi unik: Ajukan Bantuan Baru; Profil ada di Header Dropdown) -->
    <x-dashboard-hero
        eyebrow="Portal Penerima Bantuan"
        context="Layanan Mustahik"
        title="Selamat Datang di"
        accent="Portal Mustahik"
        subtitle="Pantau tahapan verifikasi berkas permohonan, jadwal survei petugas sosial, dan konfirmasi penerimaan bantuan sosial secara transparan.">
        <x-slot:actions>
            <a href="/beneficiary/apply"
               class="inline-flex items-center space-x-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                <x-icon name="plus-circle" class="w-4 h-4" aria-hidden="true" />
                <span>Ajukan Bantuan Baru</span>
            </a>
        </x-slot:actions>
    </x-dashboard-hero>

    <!-- 2. Grid 3 Kartu Metrik Mustahik -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-stat-card title="Pengajuan Aktif"
                     :value="$mus['active_applications_count'] ?? 0"
                     subtext="Dalam Proses Verifikasi"
                     :isHero="true"
                     icon="clock" />

        <x-stat-card title="Bantuan Diterima"
                     :value="$mus['completed_applications_count'] ?? 0"
                     subtext="Tersalurkan Selesai"
                     color="emerald"
                     icon="check-circle" />

        <x-stat-card title="Total Pengajuan"
                     :value="$mus['total_applications'] ?? 0"
                     subtext="Riwayat Permohonan"
                     icon="layers" />
    </div>

    <!-- 3. Pelacakan Status Pengajuan Terakhir (Live Tracking Stepper) -->
    @if ($latestApp)
        @php
            $isApprovedStage = in_array($latestApp->status, ['approved', 'allocation_scheduled', 'in_distribution', 'distributed', 'completed'], true);
            $isSurveyDone = ! in_array($latestApp->status, ['submitted'], true);
            $isCompleted = $latestApp->status === 'completed';
            $statusVariant = in_array($latestApp->status, ['approved', 'completed'], true)
                ? 'success'
                : (in_array($latestApp->status, ['rejected', 'cancelled'], true) ? 'danger' : 'warning');
        @endphp
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
                <div>
                    <h2 class="text-sm font-bold text-[#0f172a]">Pelacakan Status Pengajuan Terbaru</h2>
                    <p class="text-xs text-[#57534e] mt-0.5">
                        {{ $latestApp->assistanceType->name ?? 'Permohonan Bantuan Sosial' }} &bull;
                        <span class="font-mono font-bold text-[#0f172a]">{{ $latestApp->application_code }}</span>
                    </p>
                </div>
                <x-badge :variant="$statusVariant" size="md" class="capitalize">
                    Status: {{ str_replace('_', ' ', $latestApp->status) }}
                </x-badge>
            </div>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e5dfd4] text-center">
                    <div class="w-8 h-8 mx-auto rounded-full bg-[#ecfdf5] text-[#047857] border border-[#a7f3d0] flex items-center justify-center mb-2" aria-hidden="true">
                        <x-icon name="check" class="w-4 h-4" />
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">1. Pengajuan</p>
                    <p class="text-[11px] text-[#57534e] mt-0.5">Berkas Diterima</p>
                </div>

                <div class="p-4 rounded-2xl border text-center {{ $isSurveyDone ? 'bg-[#fdfbf7] border-[#e5dfd4]' : 'bg-[#fef3c7]/50 border-[#fde68a]' }}">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold mb-2 {{ $isSurveyDone ? 'bg-[#ecfdf5] text-[#047857] border border-[#a7f3d0]' : 'bg-[#cf3e09] text-white' }}">
                        @if ($isSurveyDone)
                            <x-icon name="check" class="w-4 h-4" aria-hidden="true" />
                        @else
                            2
                        @endif
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">2. Verifikasi &amp; Survei</p>
                    <p class="text-[11px] text-[#57534e] mt-0.5">Asesmen Kelayakan</p>
                </div>

                <div class="p-4 rounded-2xl border text-center {{ $isApprovedStage ? 'bg-[#ecfdf5]/50 border-[#a7f3d0]' : 'bg-[#fdfbf7] border-[#e5dfd4]' }}">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold mb-2 {{ $isApprovedStage ? 'bg-[#ecfdf5] text-[#047857] border border-[#a7f3d0]' : 'bg-[#efe6d6] text-[#57534e]' }}">
                        @if ($isApprovedStage)
                            <x-icon name="check" class="w-4 h-4" aria-hidden="true" />
                        @else
                            3
                        @endif
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">3. Persetujuan</p>
                    <p class="text-[11px] text-[#57534e] mt-0.5">Keputusan Komite</p>
                </div>

                <div class="p-4 rounded-2xl border text-center {{ $isCompleted ? 'bg-[#ecfdf5]/50 border-[#a7f3d0]' : 'bg-[#fdfbf7] border-[#e5dfd4]' }}">
                    <div class="w-8 h-8 mx-auto rounded-full flex items-center justify-center text-xs font-bold mb-2 {{ $isCompleted ? 'bg-[#ecfdf5] text-[#047857] border border-[#a7f3d0]' : 'bg-[#efe6d6] text-[#57534e]' }}">
                        @if ($isCompleted)
                            <x-icon name="check" class="w-4 h-4" aria-hidden="true" />
                        @else
                            4
                        @endif
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">4. Penyaluran (BAST)</p>
                    <p class="text-[11px] text-[#57534e] mt-0.5">Bantuan Diterima</p>
                </div>
            </div>

            @if ($latestApp->officer_notes)
                <div class="mt-4 p-3.5 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] text-xs text-[#57534e]">
                    <span class="font-bold text-[#0f172a]">Catatan Petugas:</span> {{ $latestApp->officer_notes }}
                </div>
            @endif
        </div>
    @endif

    <!-- 4. Riwayat Permohonan Bantuan Saya -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                <x-icon name="list" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Riwayat Seluruh Permohonan Bantuan Saya</span>
            </h2>
            <span class="text-xs font-semibold text-[#57534e]">{{ count($mus['applications_list'] ?? []) }} Terbaru</span>
        </div>

        <div class="mt-3 divide-y divide-[#ebe4d9]">
            @forelse ($mus['applications_list'] ?? [] as $app)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-[#0f172a] text-sm">{{ $app->assistanceType->name ?? 'Bantuan Sosial' }}</span>
                            <x-badge size="sm" class="capitalize">{{ str_replace('_', ' ', $app->status) }}</x-badge>
                        </div>
                        <p class="text-[#57534e] mt-0.5">
                            Kode: <span class="font-mono text-[#0f172a] font-semibold">{{ $app->application_code }}</span> &bull;
                            Diajukan: {{ $app->created_at->format('d M Y') }}
                        </p>
                    </div>

                    <div class="flex items-center space-x-2 shrink-0">
                        @if ($app->approved_amount)
                            <span class="font-bold text-[#047857] text-xs tabular-nums">
                                Disetujui: Rp {{ number_format($app->approved_amount, 0, ',', '.') }}
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6">
                    <x-empty-state
                        icon="clipboard"
                        title="Anda Belum Mengajukan Permohonan Bantuan"
                        description="Klik tombol Ajukan Bantuan Baru di bagian atas untuk membuat permohonan pertama Anda." />
                </div>
            @endforelse
        </div>
    </div>
</div>
