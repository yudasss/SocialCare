<div class="space-y-6">
    <!-- Stat Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pengajuan</span>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <x-icon name="file-text" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ $totalApplications }}</div>
                <p class="text-xs text-slate-400 mt-0.5">Permohonan bantuan tercatat</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Menunggu Review</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="clock" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ $totalPending }}</div>
                <p class="text-xs text-amber-600 font-semibold mt-0.5">Pemeriksaan berkas pemohon</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tahap Survei & Penilaian</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <x-icon name="map-pin" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ $totalSurvey }}</div>
                <p class="text-xs text-blue-600 font-semibold mt-0.5">Verifikasi lapangan / scoring</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Disetujui / Disalurkan</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="check-circle" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ $totalApproved }}</div>
                <p class="text-xs text-emerald-600 font-semibold mt-0.5">Bantuan siap / sudah disalurkan</p>
            </div>
        </div>
    </div>

    <!-- Table Container Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Filter & Search Bar -->
        <div class="p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-1 flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <!-- Search -->
                <div class="relative flex-1 max-w-md">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari kode pengajuan atau jenis bantuan..."
                           class="w-full pl-10 pr-4 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <!-- Status Filter -->
                <select wire:model.live="statusFilter"
                        class="px-3 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Status Pengajuan</option>
                    @foreach ($statusLabels ?? [] as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- CTA Ajukan Bantuan Baru -->
            <a href="/beneficiary/apply"
               class="inline-flex items-center space-x-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 shadow-sm transition-colors shrink-0">
                <x-icon name="plus-circle" class="w-4 h-4" />
                <span>Ajukan Bantuan Baru</span>
            </a>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">Kode Permohonan</th>
                        <th class="py-3.5 px-4">Jenis Bantuan</th>
                        <th class="py-3.5 px-4">Tingkat Urgensi</th>
                        <th class="py-3.5 px-4">Jumlah Diminta</th>
                        <th class="py-3.5 px-4">Status & Progres</th>
                        <th class="py-3.5 px-4">Tanggal Pengajuan</th>
                        <th class="py-3.5 px-4 text-right">Lacak Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $app)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-bold text-slate-900">{{ $app->application_code }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="max-w-xs">
                                    <p class="font-bold text-slate-800">{{ $app->assistanceType->name ?? 'Bantuan Sosial' }}</p>
                                    <p class="text-[11px] text-slate-400 truncate">{{ $app->reason_of_need }}</p>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $urgencyBadge = match($app->urgency_level) {
                                        'critical' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'high' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'medium' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                                    };
                                    $urgencyText = match($app->urgency_level) {
                                        'critical' => 'Darurat / Kritis',
                                        'high' => 'Mendesak / Tinggi',
                                        'medium' => 'Sedang',
                                        default => 'Rendah / Normal',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $urgencyBadge }}">
                                    {{ $urgencyText }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($app->requested_amount > 0)
                                    <span class="font-bold text-slate-900">Rp {{ number_format($app->requested_amount, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-slate-400 text-xs">Paket / Logistik</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $badge = $app->status_badge;
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['border'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-xs whitespace-nowrap">
                                {{ $app->submission_date ? $app->submission_date->format('d M Y') : $app->created_at->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <button type="button"
                                        wire:click="openDetail({{ $app->id }})"
                                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-brand-600 bg-brand-50 hover:bg-brand-100 transition-colors cursor-pointer">
                                    <x-icon name="search" class="w-3.5 h-3.5" />
                                    <span>Detail Status</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <x-icon name="file-question" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                                <p class="text-sm font-semibold text-slate-600">Belum Ada Permohonan Bantuan</p>
                                <p class="text-xs text-slate-400 mt-1">Anda belum pernah mengajukan bantuan sosial pada sistem ini.</p>
                                <a href="/beneficiary/apply" class="inline-block mt-3 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 transition-colors">
                                    Ajukan Permohonan Bantuan
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($applications->hasPages())
            <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-xs text-slate-500">
                    Menampilkan {{ $applications->firstItem() }} - {{ $applications->lastItem() }} dari {{ $applications->total() }} pengajuan
                </div>
                <div>
                    {{ $applications->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Detail & Tracker Status -->
    @if ($showDetailModal && $selectedApplication)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto" @click.away="$wire.set('showDetailModal', false)">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <div class="flex items-center space-x-2">
                            <h3 class="text-lg font-bold text-slate-900">Detail Status Permohonan</h3>
                            @php $modalBadge = $selectedApplication->status_badge; @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $modalBadge['bg'] }} {{ $modalBadge['text'] }} {{ $modalBadge['border'] }}">
                                {{ $modalBadge['label'] }}
                            </span>
                        </div>
                        <p class="font-mono text-xs text-slate-400 mt-0.5">{{ $selectedApplication->application_code }}</p>
                    </div>
                    <button type="button" wire:click="$set('showDetailModal', false)" class="text-slate-400 hover:text-slate-700">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="mt-5 space-y-4 text-xs">
                    <!-- Progress Stepper (5 Tahap Siklus Permohonan) -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block mb-3">Jejak Alur Permohonan</span>
                        <div class="space-y-3 relative pl-6 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                            <!-- Step 1: Diajukan -->
                            <div class="relative">
                                <span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-emerald-500 text-white flex items-center justify-center ring-4 ring-white text-[9px] font-bold">✓</span>
                                <p class="font-bold text-slate-900">1. Permohonan Dikirim (DRAFT / SUBMITTED)</p>
                                <p class="text-[11px] text-slate-400">{{ $selectedApplication->submission_date ? $selectedApplication->submission_date->format('d M Y') : '-' }}</p>
                            </div>

                            <!-- Step 2: Pemeriksaan Berkas -->
                            <div class="relative">
                                @php
                                    $isPassedReview = in_array($selectedApplication->status, ['under_review', 'verification', 'survey_scheduled', 'survey_completed', 'assessment', 'approved', 'waiting_allocation', 'scheduled', 'distributed', 'completed'], true);
                                    $isCurrentReview = in_array($selectedApplication->status, ['under_review', 'verification', 'need_revision'], true);
                                @endphp
                                <span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full {{ $isPassedReview ? 'bg-emerald-500 text-white' : ($isCurrentReview ? 'bg-amber-500 text-white animate-pulse' : 'bg-slate-300') }} flex items-center justify-center ring-4 ring-white text-[9px] font-bold">
                                    {{ $isPassedReview ? '✓' : '2' }}
                                </span>
                                <p class="font-bold {{ $isPassedReview || $isCurrentReview ? 'text-slate-900' : 'text-slate-400' }}">2. Verifikasi Dokumen & Administrasi</p>
                                @if ($selectedApplication->reviewed_at)
                                    <p class="text-[11px] text-slate-400">Diverifikasi oleh {{ $selectedApplication->reviewer->name ?? 'Petugas' }} ({{ $selectedApplication->reviewed_at->format('d M Y') }})</p>
                                @endif
                                @if ($selectedApplication->status === 'need_revision')
                                    <p class="text-[11px] text-orange-600 font-semibold mt-0.5">⚠️ Catatan: Mohon perbaiki dokumen persyaratan sesuai arahan petugas.</p>
                                @endif
                            </div>

                            <!-- Step 3: Survei Lapangan & Asesmen -->
                            <div class="relative">
                                @php
                                    $isPassedSurvey = in_array($selectedApplication->status, ['survey_completed', 'assessment', 'approved', 'waiting_allocation', 'scheduled', 'distributed', 'completed'], true);
                                    $isCurrentSurvey = in_array($selectedApplication->status, ['survey_scheduled', 'survey_completed', 'assessment'], true);
                                @endphp
                                <span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full {{ $isPassedSurvey ? 'bg-emerald-500 text-white' : ($isCurrentSurvey ? 'bg-blue-500 text-white animate-pulse' : 'bg-slate-300') }} flex items-center justify-center ring-4 ring-white text-[9px] font-bold">
                                    {{ $isPassedSurvey ? '✓' : '3' }}
                                </span>
                                <p class="font-bold {{ $isPassedSurvey || $isCurrentSurvey ? 'text-slate-900' : 'text-slate-400' }}">3. Survei Lapangan & Penilaian Kelayakan</p>
                                @if ($selectedApplication->surveys->isNotEmpty())
                                    <p class="text-[11px] text-slate-400">Kunjungan survei oleh {{ $selectedApplication->surveys->first()->surveyor->name ?? 'Petugas Lapangan' }}</p>
                                @endif
                            </div>

                            <!-- Step 4: Keputusan & Alokasi -->
                            <div class="relative">
                                @php
                                    $isPassedApproval = in_array($selectedApplication->status, ['approved', 'waiting_allocation', 'scheduled', 'distributed', 'completed'], true);
                                    $isRejected = $selectedApplication->status === 'rejected';
                                    $isWithdrawn = $selectedApplication->status === 'withdrawn';
                                @endphp
                                <span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full {{ $isPassedApproval ? 'bg-emerald-500 text-white' : ($isRejected || $isWithdrawn ? 'bg-rose-500 text-white' : 'bg-slate-300') }} flex items-center justify-center ring-4 ring-white text-[9px] font-bold">
                                    {{ $isPassedApproval ? '✓' : ($isRejected || $isWithdrawn ? '✕' : '4') }}
                                </span>
                                <p class="font-bold {{ $isPassedApproval ? 'text-emerald-700' : ($isRejected ? 'text-rose-700' : ($isWithdrawn ? 'text-slate-500' : 'text-slate-400')) }}">
                                    {{ $isPassedApproval ? '4. Pengajuan Disetujui (Approved)' : ($isRejected ? 'Pengajuan Tidak Disetujui' : ($isWithdrawn ? 'Permohonan Dibatalkan' : '4. Penetapan Keputusan')) }}
                                </p>
                            </div>

                            <!-- Step 5: Penyaluran Bantuan & BAST -->
                            <div class="relative">
                                @php
                                    $isCompleted = in_array($selectedApplication->status, ['distributed', 'completed'], true);
                                @endphp
                                <span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full {{ $isCompleted ? 'bg-emerald-500 text-white' : 'bg-slate-300' }} flex items-center justify-center ring-4 ring-white text-[9px] font-bold">
                                    {{ $isCompleted ? '✓' : '5' }}
                                </span>
                                <p class="font-bold {{ $isCompleted ? 'text-emerald-700' : 'text-slate-400' }}">
                                    5. Penyaluran Bantuan & BAST Sah
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Rincian -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Jenis Bantuan</span>
                            <span class="font-bold text-slate-800">{{ $selectedApplication->assistanceType->name ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Organisasi Penyalur</span>
                            <span class="font-semibold text-slate-800">{{ $selectedApplication->organization->name ?? 'SocialCare' }}</span>
                        </div>
                        <div class="py-1.5 border-b border-slate-100">
                            <span class="text-slate-500 block mb-1">Alasan Permohonan</span>
                            <p class="text-slate-800 bg-slate-50 p-2.5 rounded-xl leading-relaxed">{{ $selectedApplication->reason_of_need }}</p>
                        </div>
                        @if ($selectedApplication->officer_notes)
                            <div class="py-1.5 border-b border-slate-100">
                                <span class="text-slate-500 block mb-1">Catatan Petugas</span>
                                <p class="text-slate-800 bg-amber-50/70 p-2.5 rounded-xl border border-amber-200 leading-relaxed">{{ $selectedApplication->officer_notes }}</p>
                            </div>
                        @endif
                        @if ($selectedApplication->rejection_reason)
                            <div class="py-1.5 border-b border-slate-100">
                                <span class="text-rose-600 font-bold block mb-1">Alasan Penolakan</span>
                                <p class="text-rose-800 bg-rose-50 p-2.5 rounded-xl border border-rose-200 leading-relaxed">{{ $selectedApplication->rejection_reason }}</p>
                            </div>
                        @endif
                    </div>

                    <!-- Informasi Survei Lapangan (jika ada) -->
                    @if ($selectedApplication->surveys->isNotEmpty())
                        @php $survey = $selectedApplication->surveys->first(); @endphp
                        <div class="p-3.5 rounded-2xl bg-blue-50/60 border border-blue-200 space-y-1.5">
                            <div class="flex items-center space-x-1.5 text-blue-900 font-bold">
                                <x-icon name="map-pin" class="w-4 h-4 text-blue-600" />
                                <span>Informasi Survei Lapangan</span>
                            </div>
                            <div class="text-[11px] text-blue-800 space-y-1">
                                <p><span class="font-semibold">Petugas Surveyor:</span> {{ $survey->surveyor->name ?? 'Petugas Sosial Lapangan' }}</p>
                                <p><span class="font-semibold">Tanggal Survei:</span> {{ $survey->survey_date ? $survey->survey_date->format('d F Y') : '-' }}</p>
                                @if ($survey->field_findings)
                                    <p><span class="font-semibold">Catatan Kunjungan:</span> {{ $survey->field_findings }}</p>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Informasi Penyaluran & BAST (jika ada) -->
                    @if ($selectedApplication->distributions->isNotEmpty())
                        @php $distrib = $selectedApplication->distributions->first(); @endphp
                        <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                            <div class="flex items-center space-x-1.5 text-emerald-900 font-bold">
                                <x-icon name="package-check" class="w-4 h-4 text-emerald-600" />
                                <span>Informasi Penyaluran & BAST Digital</span>
                            </div>
                            <div class="text-[11px] text-emerald-800 space-y-1">
                                <p><span class="font-semibold">Kode Penyaluran:</span> {{ $distrib->distribution_code }}</p>
                                <p><span class="font-semibold">Tanggal Penyaluran:</span> {{ $distrib->distribution_date ? $distrib->distribution_date->format('d F Y') : '-' }}</p>
                                <p><span class="font-semibold">Metode / Saluran:</span> {{ ucfirst(str_replace('_', ' ', $distrib->channel ?? 'Serah Terima Langsung')) }}</p>
                                <p><span class="font-semibold">Petugas Penyalur:</span> {{ $distrib->officer->name ?? 'Petugas Lapangan' }}</p>
                                @if ($distrib->handover_proof_url)
                                    <div class="mt-2">
                                        <a href="{{ $distrib->handover_proof_url }}" target="_blank" class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-500 transition-colors">
                                            <x-icon name="image" class="w-3.5 h-3.5" />
                                            <span>Lihat Bukti Foto Serah Terima (BAST)</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Kotak Pengaduan & Aspirasi Layanan -->
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-slate-600">
                            <x-icon name="help-circle" class="w-4 h-4 text-brand-600 shrink-0" />
                            <span>Ada kendala atau bantuan belum diterima?</span>
                        </div>
                        <a href="/complaints" class="text-brand-600 hover:text-brand-700 font-bold underline">
                            Kirim Pengaduan
                        </a>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end">
                    <button type="button"
                            wire:click="$set('showDetailModal', false)"
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

