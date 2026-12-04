<div class="space-y-6">
    <!-- 1. FEEDBACK ALERT MESSAGE -->
    @if ($feedbackMessage)
        <div class="p-4 rounded-2xl flex items-center justify-between border {{ $feedbackType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
            <div class="flex items-center space-x-3">
                <x-icon name="{{ $feedbackType === 'success' ? 'check-circle' : 'alert-circle' }}" class="w-5 h-5 shrink-0" />
                <span class="text-sm font-semibold">{{ $feedbackMessage }}</span>
            </div>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="text-slate-400 hover:text-slate-600 transition-colors">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- 2. SUMMARY KPI STATS -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <!-- Total Survei Selesai -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Survei Selesai</p>
                <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <x-icon name="clipboard-check" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-slate-900 mt-2">{{ number_format($stats['total_surveys']) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Verifikasi faktual lapangan</p>
        </div>

        <!-- Survei Direkomendasikan -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Rekomendasi Layak</p>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="check-circle" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-emerald-600 mt-2">{{ number_format($stats['recommended_surveys']) }}</p>
            <p class="text-[11px] text-emerald-700/70 mt-1">Hasil survei positif</p>
        </div>

        <!-- Antrean Menunggu Survei -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Menunggu Survei</p>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="clock" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-2">{{ number_format($stats['pending_surveys']) }}</p>
            <p class="text-[11px] text-amber-700/70 mt-1">Perlu dijadwalkan lapangan</p>
        </div>

        <!-- Total Penilaian Formal -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Asesmen Formal</p>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="award" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-indigo-600 mt-2">{{ number_format($stats['total_assessments']) }}</p>
            <p class="text-[11px] text-indigo-700/70 mt-1">Skoring kelayakan formal</p>
        </div>

        <!-- Keputusan Eligible -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-teal-600 uppercase tracking-wider">Eligible Disetujui</p>
                <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <x-icon name="thumbs-up" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-teal-600 mt-2">{{ number_format($stats['eligible_assessments']) }}</p>
            <p class="text-[11px] text-teal-700/70 mt-1">Siap dialokasikan bantuan</p>
        </div>
    </div>

    <!-- 3. HEADER NAVIGASI TAB & AKSI CEPAT -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <!-- TAB SELECTOR -->
        <div class="flex items-center p-1.5 bg-slate-100 rounded-2xl w-fit">
            <button type="button"
                    wire:click="setActiveTab('surveys')"
                    class="flex items-center space-x-2 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $activeTab === 'surveys' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <x-icon name="map-pin" class="w-4 h-4 {{ $activeTab === 'surveys' ? 'text-brand-600' : 'text-slate-400' }}" />
                <span>Hasil Survei Lapangan</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'surveys' ? 'bg-brand-50 text-brand-700 font-black' : 'bg-slate-200 text-slate-600' }}">
                    {{ $stats['total_surveys'] }}
                </span>
            </button>

            <button type="button"
                    wire:click="setActiveTab('assessments')"
                    class="flex items-center space-x-2 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $activeTab === 'assessments' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <x-icon name="award" class="w-4 h-4 {{ $activeTab === 'assessments' ? 'text-brand-600' : 'text-slate-400' }}" />
                <span>Penilaian Formal (Assessment)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'assessments' ? 'bg-brand-50 text-brand-700 font-black' : 'bg-slate-200 text-slate-600' }}">
                    {{ $stats['total_assessments'] }}
                </span>
            </button>

            <button type="button"
                    wire:click="setActiveTab('pending_queue')"
                    class="flex items-center space-x-2 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $activeTab === 'pending_queue' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <x-icon name="clock" class="w-4 h-4 {{ $activeTab === 'pending_queue' ? 'text-brand-600' : 'text-slate-400' }}" />
                <span>Antrean Menunggu Survei</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'pending_queue' ? 'bg-amber-100 text-amber-800 font-black' : 'bg-slate-200 text-slate-600' }}">
                    {{ $stats['pending_surveys'] }}
                </span>
            </button>
        </div>

        <!-- TOMBOL AKSI INPUT BARU -->
        <div class="flex items-center space-x-2">
            @if (auth()->check() && (auth()->user()->can('surveys.conduct') || auth()->user()->isSuperAdmin()))
                <button type="button"
                        wire:click="openSurveyModal()"
                        class="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Catat Survei Lapangan</span>
                </button>
            @endif

            @if (auth()->check() && (auth()->user()->can('assessments.evaluate') || auth()->user()->isSuperAdmin()))
                <button type="button"
                        wire:click="openAssessmentModal()"
                        class="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 shadow-xs transition-all">
                    <x-icon name="award" class="w-4 h-4" />
                    <span>Input Asesmen Formal</span>
                </button>
            @endif
        </div>
    </div>

    <!-- 4. TOOLBAR PENCARIAN & FILTER -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Search Input -->
            <div class="lg:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari kode pengajuan, nama mustahik, alamat, surveyor, temuan..."
                       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                @if ($search)
                    <button type="button" wire:click="$set('search', '')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <x-icon name="x" class="w-3.5 h-3.5" />
                    </button>
                @endif
            </div>

            <!-- Filter Khusus Tab Survei -->
            @if ($activeTab === 'surveys')
                <div>
                    <select wire:model.live="recommendationFilter"
                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all">
                        <option value="">Semua Rekomendasi Survei</option>
                        <option value="highly_recommended">Sangat Direkomendasikan</option>
                        <option value="recommended">Layak Direkomendasikan</option>
                        <option value="consideration">Perlu Pertimbangan Khusus</option>
                        <option value="not_recommended">Tidak Direkomendasikan</option>
                    </select>
                </div>
            @endif

            <!-- Filter Khusus Tab Penilaian Asesmen -->
            @if ($activeTab === 'assessments')
                <div>
                    <select wire:model.live="decisionFilter"
                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all">
                        <option value="">Semua Keputusan Kelayakan</option>
                        <option value="eligible">Layak (Eligible / Disetujui)</option>
                        <option value="ineligible">Tidak Layak (Ineligible / Ditolak)</option>
                        <option value="pending_data">Menunggu Kelengkapan Berkas</option>
                    </select>
                </div>
            @endif

            <!-- Filter Organisasi (Super Admin) -->
            @if ($isSuperAdmin && $organizations->isNotEmpty())
                <div>
                    <select wire:model.live="organizationFilter"
                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all">
                        <option value="">Semua Lembaga Yayasan</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        @if ($search || $recommendationFilter || $decisionFilter || $organizationFilter)
            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <button type="button"
                        wire:click="resetFilters"
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </button>
            </div>
        @endif
    </div>

    <!-- 5. KONTEN TABEL BERDASARKAN TAB AKTIF -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- ============================== TAB 1: HASIL SURVEI LAPANGAN ============================== -->
        @if ($activeTab === 'surveys')
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 border-b border-slate-200 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('survey_date')">
                                <div class="flex items-center space-x-1">
                                    <span>Tgl & Surveyor</span>
                                    @if ($sortField === 'survey_date')
                                        <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                    @endif
                                </div>
                            </th>
                            <th class="py-3.5 px-4">Pengajuan & Mustahik</th>
                            <th class="py-3.5 px-4">Lokasi Survei Lapangan</th>
                            <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('total_score')">
                                <div class="flex items-center space-x-1">
                                    <span>Skor Faktual</span>
                                    @if ($sortField === 'total_score')
                                        <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                    @endif
                                </div>
                            </th>
                            <th class="py-3.5 px-4">Rekomendasi</th>
                            <th class="py-3.5 px-4">Dokumentasi</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($surveys as $survey)
                            <tr class="hover:bg-slate-50/70 transition-colors group">
                                <!-- Tgl & Surveyor -->
                                <td class="py-3.5 px-4 align-top">
                                    <p class="font-bold text-slate-800">
                                        {{ $survey->survey_date ? $survey->survey_date->translatedFormat('d M Y') : '-' }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $survey->surveyor?->name ?? 'Petugas Lapangan' }}
                                    </p>
                                </td>

                                <!-- Pengajuan & Mustahik -->
                                <td class="py-3.5 px-4 align-top">
                                    @if ($survey->application)
                                        <a href="{{ route('admin.applications.show', $survey->application) }}" class="font-mono font-bold text-brand-600 hover:underline">
                                            {{ $survey->application->application_code }}
                                        </a>
                                        <p class="font-semibold text-slate-800 mt-0.5">
                                            {{ $survey->application->beneficiary?->full_name ?? '-' }}
                                        </p>
                                        <p class="text-[10px] text-slate-400">
                                            {{ $survey->application->assistanceType?->name ?? 'Bansos' }}
                                        </p>
                                    @else
                                        <span class="text-slate-400 italic">Pengajuan terhapus</span>
                                    @endif
                                </td>

                                <!-- Lokasi Survei -->
                                <td class="py-3.5 px-4 align-top max-w-[220px]">
                                    <p class="text-slate-700 font-medium truncate" title="{{ $survey->location_address }}">
                                        {{ $survey->location_address }}
                                    </p>
                                    @if ($survey->field_findings)
                                        <p class="text-[10px] text-slate-400 truncate mt-0.5" title="{{ $survey->field_findings }}">
                                            "{{ $survey->field_findings }}"
                                        </p>
                                    @endif
                                </td>

                                <!-- Skor Faktual -->
                                <td class="py-3.5 px-4 align-top">
                                    <span class="font-black text-slate-900 text-sm">
                                        {{ number_format((float) $survey->total_score, 1) }}
                                    </span>
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        Fisik: {{ number_format((float) $survey->housing_score, 0) }} &bull; Eko: {{ number_format((float) $survey->economic_score, 0) }}
                                    </p>
                                </td>

                                <!-- Rekomendasi -->
                                <td class="py-3.5 px-4 align-top">
                                    @if ($survey->recommendation === 'highly_recommended')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            Sangat Layak
                                        </span>
                                    @elseif ($survey->recommendation === 'recommended')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800 border border-teal-200">
                                            Layak
                                        </span>
                                    @elseif ($survey->recommendation === 'consideration')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-amber-100 text-amber-800 border border-amber-200">
                                            Pertimbangan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-100 text-rose-800 border border-rose-200">
                                            Tidak Layak
                                        </span>
                                    @endif
                                </td>

                                <!-- Dokumentasi Foto -->
                                <td class="py-3.5 px-4 align-top">
                                    @php
                                        $photoCount = count($survey->survey_photo_urls ?? []);
                                    @endphp
                                    @if ($photoCount > 0)
                                        <button type="button"
                                                wire:click="openQuickSurvey({{ $survey->id }})"
                                                class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-[10px]">
                                            <x-icon name="image" class="w-3.5 h-3.5 text-slate-500" />
                                            <span>{{ $photoCount }} Foto</span>
                                        </button>
                                    @else
                                        <span class="text-slate-400 text-[11px] italic">Tanpa foto</span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 align-top text-right space-x-1 whitespace-nowrap">
                                    <button type="button"
                                            wire:click="openQuickSurvey({{ $survey->id }})"
                                            title="Lihat Rincian Survei"
                                            class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </button>

                                    @if ($survey->application)
                                        <a href="{{ route('admin.applications.show', $survey->application) }}"
                                           title="Buka Berkas Pengajuan"
                                           class="inline-flex items-center p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors">
                                            <x-icon name="arrow-right" class="w-4 h-4" />
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <x-icon name="clipboard" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                                    <p class="text-xs">Belum ada rekaman survei lapangan faktual yang cocok.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $surveys->links() }}
            </div>
        @endif

        <!-- ============================== TAB 2: PENILAIAN FORMAL (ASSESSMENT) ============================== -->
        @if ($activeTab === 'assessments')
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 border-b border-slate-200 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">Tgl & Asesor</th>
                            <th class="py-3.5 px-4">Pengajuan & Mustahik</th>
                            <th class="py-3.5 px-4">Skor Kelayakan</th>
                            <th class="py-3.5 px-4">Keputusan Formal</th>
                            <th class="py-3.5 px-4">Ringkasan Pertimbangan</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($assessments as $item)
                            <tr class="hover:bg-slate-50/70 transition-colors group">
                                <td class="py-3.5 px-4 align-top">
                                    <p class="font-bold text-slate-800">
                                        {{ $item->assessed_at ? $item->assessed_at->translatedFormat('d M Y, H:i') : '-' }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $item->assessor?->name ?? 'Tim Asesor' }}
                                    </p>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    @if ($item->application)
                                        <a href="{{ route('admin.applications.show', $item->application) }}" class="font-mono font-bold text-brand-600 hover:underline">
                                            {{ $item->application->application_code }}
                                        </a>
                                        <p class="font-semibold text-slate-800 mt-0.5">
                                            {{ $item->application->beneficiary?->full_name ?? '-' }}
                                        </p>
                                    @else
                                        <span class="text-slate-400 italic">Pengajuan terhapus</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <span class="font-black text-slate-900 text-sm">
                                        {{ number_format((float) $item->final_score, 1) }}
                                    </span>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Skala 0-100</p>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    @if ($item->eligibility_decision === 'eligible')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            Layak (Disetujui)
                                        </span>
                                    @elseif ($item->eligibility_decision === 'ineligible')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                            Tidak Layak (Ditolak)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-amber-100 text-amber-800 border border-amber-200">
                                            Pending Berkas
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top max-w-[280px]">
                                    <p class="text-slate-700 truncate" title="{{ $item->assessment_summary }}">
                                        {{ $item->assessment_summary }}
                                    </p>
                                </td>

                                <td class="py-3.5 px-4 align-top text-right">
                                    @if ($item->application)
                                        <a href="{{ route('admin.applications.show', $item->application) }}"
                                           class="inline-flex items-center p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors"
                                           title="Buka Berkas Pengajuan">
                                            <x-icon name="arrow-right" class="w-4 h-4" />
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <x-icon name="award" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                                    <p class="text-xs">Belum ada data penilaian kelayakan formal.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $assessments->links() }}
            </div>
        @endif

        <!-- ============================== TAB 3: ANTREAN MENUNGGU SURVEI ============================== -->
        @if ($activeTab === 'pending_queue')
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 border-b border-slate-200 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">Kode & Tanggal</th>
                            <th class="py-3.5 px-4">Mustahik & Alamat Domisili</th>
                            <th class="py-3.5 px-4">Jenis Bantuan</th>
                            <th class="py-3.5 px-4">Urgensi</th>
                            <th class="py-3.5 px-4">Usulan Dana</th>
                            <th class="py-3.5 px-4 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pendingQueue as $app)
                            <tr class="hover:bg-slate-50/70 transition-colors group">
                                <td class="py-3.5 px-4 align-top">
                                    <a href="{{ route('admin.applications.show', $app) }}" class="font-mono font-bold text-brand-600 hover:underline">
                                        {{ $app->application_code }}
                                    </a>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $app->submission_date ? $app->submission_date->translatedFormat('d M Y') : '-' }}
                                    </p>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <p class="font-bold text-slate-800">{{ $app->beneficiary?->full_name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500 truncate max-w-[200px] mt-0.5">
                                        {{ $app->beneficiary?->address ?? '-' }}
                                    </p>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <p class="font-semibold text-slate-800">{{ $app->assistanceType?->name ?? 'Umum' }}</p>
                                    <p class="text-[10px] text-slate-400 capitalize">{{ $app->assistanceType?->category ?? 'cash' }}</p>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    @if ($app->urgency_level === 'emergency')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">
                                            Darurat
                                        </span>
                                    @elseif ($app->urgency_level === 'high')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            Tinggi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            {{ ucfirst($app->urgency_level) }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top font-bold text-slate-800">
                                    Rp {{ number_format((float) $app->requested_amount, 0, ',', '.') }}
                                </td>

                                <td class="py-3.5 px-4 align-top text-right space-x-1 whitespace-nowrap">
                                    @if (auth()->check() && (auth()->user()->can('surveys.conduct') || auth()->user()->isSuperAdmin()))
                                        <button type="button"
                                                wire:click="openSurveyModal({{ $app->id }})"
                                                class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-xs transition-all">
                                            <x-icon name="map-pin" class="w-3.5 h-3.5" />
                                            <span>Lakukan Survei</span>
                                        </button>
                                    @endif

                                    @if (auth()->check() && (auth()->user()->can('assessments.evaluate') || auth()->user()->isSuperAdmin()))
                                        <button type="button"
                                                wire:click="openAssessmentModal({{ $app->id }})"
                                                class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 shadow-xs transition-all">
                                            <x-icon name="award" class="w-3.5 h-3.5" />
                                            <span>Asesmen</span>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <x-icon name="check-circle" class="w-8 h-8 mx-auto text-emerald-400 mb-1" />
                                    <p class="text-xs font-bold text-slate-700">Tidak ada antrean survei!</p>
                                    <p class="text-[11px] text-slate-500">Semua permohonan bantuan saat ini telah disurvei.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $pendingQueue->links() }}
            </div>
        @endif
    </div>

    <!-- 6. MODAL INPUT SURVEI LAPANGAN FAKTUAL -->
    @if ($showSurveyModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="survey-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeSurveyModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                    <form wire:submit="submitSurvey">
                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">Formulir Lapangan Faktual</span>
                                <h3 class="text-base font-black text-slate-900">Catat Hasil Survei Lapangan</h3>
                            </div>
                            <button type="button" wire:click="closeSurveyModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                            <!-- Pilihan Pengajuan Bantuan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Pengajuan Bantuan Sosial <span class="text-rose-500">*</span>
                                </label>
                                @if ($surveyApplicationId && $surveyApplicationCode)
                                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                                        <div>
                                            <span class="font-mono font-bold text-brand-600 text-xs">{{ $surveyApplicationCode }}</span>
                                            <p class="font-bold text-slate-900 text-xs mt-0.5">{{ $surveyBeneficiaryName }}</p>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-brand-100 text-brand-800">Terpilih</span>
                                            <button type="button"
                                                    wire:click="clearSurveyApp"
                                                    class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold text-rose-600 hover:text-rose-800 hover:bg-rose-50 transition-colors">
                                                Ganti Pilihan
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <select wire:model.live="surveyApplicationId"
                                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="">-- Pilih Berkas Pengajuan Bantuan --</option>
                                        @foreach ($eligibleApplications as $appItem)
                                            <option value="{{ $appItem->id }}">
                                                {{ $appItem->application_code }} - {{ $appItem->beneficiary?->full_name }} ({{ $appItem->assistanceType?->name }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                                @error('surveyApplicationId') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Tanggal Survei -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Tanggal Survei <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date"
                                           wire:model="surveyDate"
                                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                    @error('surveyDate') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <!-- Rekomendasi Kelayakan -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Rekomendasi Petugas <span class="text-rose-500">*</span>
                                    </label>
                                    <select wire:model="recommendation"
                                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="highly_recommended">Sangat Direkomendasikan</option>
                                        <option value="recommended">Layak Direkomendasikan</option>
                                        <option value="consideration">Perlu Pertimbangan</option>
                                        <option value="not_recommended">Tidak Direkomendasikan</option>
                                    </select>
                                    @error('recommendation') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <!-- Alamat Lokasi Survei -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Alamat Titik Lokasi Faktual <span class="text-rose-500">*</span>
                                </label>
                                <textarea wire:model="locationAddress"
                                          rows="2"
                                          placeholder="Alamat lengkap tempat tinggal pemohon yang disurvei..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                                @error('locationAddress') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Skoring Faktual (Kondisi Fisik & Kondisi Ekonomi) -->
                            <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 space-y-3">
                                <p class="text-xs font-bold text-indigo-900 uppercase tracking-wider">Penilaian Skor Lapangan (Skala 0 - 100)</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Skor Kondisi Tempat Tinggal (0-100)</label>
                                        <input type="number"
                                               step="1"
                                               min="0"
                                               max="100"
                                               wire:model.live="housingScore"
                                               class="w-full px-3 py-2 bg-white border border-indigo-300 rounded-xl text-xs font-bold text-slate-900">
                                        @error('housingScore') <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Skor Kondisi Ekonomi (0-100)</label>
                                        <input type="number"
                                               step="1"
                                               min="0"
                                               max="100"
                                               wire:model.live="economicScore"
                                               class="w-full px-3 py-2 bg-white border border-indigo-300 rounded-xl text-xs font-bold text-slate-900">
                                        @error('economicScore') <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-indigo-200/60 text-xs">
                                    <span class="font-bold text-indigo-900">Total Akumulasi Skor Faktual:</span>
                                    <span class="font-black text-indigo-700 text-sm">{{ number_format($housingScore + $economicScore, 1) }} / 200</span>
                                </div>
                            </div>

                            <!-- Catatan Temuan Lapangan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Catatan & Temuan Faktual Lapangan <span class="text-rose-500">*</span>
                                </label>
                                <textarea wire:model="fieldFindings"
                                          rows="3"
                                          placeholder="Uraikan kondisi riil rumah (dinding, atap, lantai, sanitasi), pekerjaan, aset, dan riwayat kesehatan anggota keluarga..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                                @error('fieldFindings') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Unggah Foto Dokumentasi Lapangan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Foto Dokumentasi Survei (Opsional)
                                </label>
                                <input type="file"
                                       wire:model="photos"
                                       multiple
                                       accept="image/*"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                                <p class="text-[10px] text-slate-400 mt-1">Dapat memilih lebih dari 1 foto (Kondisi depan rumah, ruang utama, sanitasi, dapur). Maks 4MB/foto.</p>
                                @error('photos.*') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" wire:click="closeSurveyModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all disabled:opacity-50">
                                <span wire:loading.remove>Simpan Laporan Survei</span>
                                <span wire:loading class="flex items-center space-x-1.5">
                                    <x-icon name="loader" class="w-3.5 h-3.5 animate-spin" />
                                    <span>Menyimpan...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- 7. MODAL INPUT PENILAIAN FORMAL (ASSESSMENT) -->
    @if ($showAssessmentModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="assessment-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeAssessmentModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200">
                    <form wire:submit="submitAssessment">
                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-mono font-bold text-indigo-600 uppercase tracking-wider">Formal Assessment</span>
                                <h3 class="text-base font-black text-slate-900">Penilaian Kelayakan Formal (Assessor)</h3>
                            </div>
                            <button type="button" wire:click="closeAssessmentModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            <!-- Pilihan Pengajuan Bantuan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Pengajuan Bantuan Sosial <span class="text-rose-500">*</span>
                                </label>
                                @if ($assessmentApplicationId && $assessmentApplicationCode)
                                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                                        <div>
                                            <span class="font-mono font-bold text-indigo-600 text-xs">{{ $assessmentApplicationCode }}</span>
                                            <p class="font-bold text-slate-900 text-xs mt-0.5">{{ $assessmentBeneficiaryName }}</p>
                                            @if ($requestedAmount)
                                                <p class="text-[11px] text-slate-500 font-medium">Permohonan Awal: <span class="font-bold text-slate-800">Rp {{ number_format($requestedAmount, 0, ',', '.') }}</span></p>
                                            @endif
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-indigo-100 text-indigo-800">Terpilih</span>
                                            <button type="button"
                                                    wire:click="clearAssessmentApp"
                                                    class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold text-rose-600 hover:text-rose-800 hover:bg-rose-50 transition-colors">
                                                Ganti Pilihan
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <select wire:model.live="assessmentApplicationId"
                                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="">-- Pilih Berkas Pengajuan Bantuan --</option>
                                        @foreach ($eligibleApplications as $appItem)
                                            <option value="{{ $appItem->id }}">
                                                {{ $appItem->application_code }} - {{ $appItem->beneficiary?->full_name }} (Rp {{ number_format((float) $appItem->requested_amount, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                                @error('assessmentApplicationId') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Skor Kelayakan Akhir & Keputusan -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Skor Akhir (0 - 100) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number"
                                           step="0.5"
                                           min="0"
                                           max="100"
                                           wire:model="finalScore"
                                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                    @error('finalScore') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Keputusan Kelayakan <span class="text-rose-500">*</span>
                                    </label>
                                    <select wire:model.live="eligibilityDecision"
                                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="eligible">Layak Menerima Bansos (Eligible)</option>
                                        <option value="ineligible">Tidak Layak (Ineligible)</option>
                                        <option value="pending_data">Menunggu Kelengkapan Berkas</option>
                                    </select>
                                    @error('eligibilityDecision') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <!-- Input Plafon Disetujui (jika eligible) -->
                            @if ($eligibilityDecision === 'eligible')
                                <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                                    <label class="block text-xs font-bold text-emerald-900 uppercase tracking-wider">
                                        Plafon Bantuan yang Disetujui (Rp) <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-emerald-700">Rp</span>
                                        <input type="number"
                                               step="1000"
                                               wire:model="approvedAmount"
                                               class="w-full pl-10 pr-4 py-2 bg-white border border-emerald-300 rounded-xl text-xs font-bold text-slate-900">
                                    </div>
                                    @error('approvedAmount') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <!-- Ringkasan Pertimbangan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Ringkasan Evaluasi Asesmen <span class="text-rose-500">*</span>
                                </label>
                                <textarea wire:model="assessmentSummary"
                                          rows="3"
                                          placeholder="Uraikan dasar pertimbangan kelayakan, kesesuaian dokumen, dan disposisi program..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                                @error('assessmentSummary') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" wire:click="closeAssessmentModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-all disabled:opacity-50">
                                <span wire:loading.remove>Simpan Keputusan Asesmen</span>
                                <span wire:loading class="flex items-center space-x-1.5">
                                    <x-icon name="loader" class="w-3.5 h-3.5 animate-spin" />
                                    <span>Menyimpan...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- 8. MODAL QUICK VIEW SURVEI & GALERI FOTO -->
    @if ($showQuickSurveyModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="quick-survey-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeQuickSurvey"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">{{ $quickAppCode }}</span>
                            <h3 class="text-base font-black text-slate-900">Rincian Survei Lapangan Faktual</h3>
                        </div>
                        <button type="button" wire:click="closeQuickSurvey" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                        <!-- Profil Mustahik & Surveyor -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pemohon / Mustahik</p>
                                <p class="text-sm font-black text-slate-900">{{ $quickBeneficiaryName }}</p>
                                <p class="text-slate-500 mt-0.5">Lokasi: {{ $quickLocationAddress }}</p>
                            </div>
                            <div class="sm:text-right sm:border-l sm:border-slate-200 sm:pl-4 shrink-0">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Surveyor Lapangan</p>
                                <p class="font-bold text-slate-800">{{ $quickSurveyorName }}</p>
                                <p class="text-slate-400 text-[10px] mt-0.5">{{ $quickSurveyDate }}</p>
                            </div>
                        </div>

                        <!-- Skor & Rekomendasi -->
                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="p-3 rounded-2xl bg-indigo-50 border border-indigo-200">
                                <p class="text-[10px] font-bold text-indigo-800 uppercase tracking-wider">Skor Fisik</p>
                                <p class="text-lg font-black text-indigo-700 mt-0.5">{{ number_format($quickHousingScore, 1) }}</p>
                            </div>
                            <div class="p-3 rounded-2xl bg-teal-50 border border-teal-200">
                                <p class="text-[10px] font-bold text-teal-800 uppercase tracking-wider">Skor Ekonomi</p>
                                <p class="text-lg font-black text-teal-700 mt-0.5">{{ number_format($quickEconomicScore, 1) }}</p>
                            </div>
                            <div class="p-3 rounded-2xl bg-brand-50 border border-brand-200">
                                <p class="text-[10px] font-bold text-brand-800 uppercase tracking-wider">Total Skor</p>
                                <p class="text-lg font-black text-brand-700 mt-0.5">{{ number_format($quickTotalScore, 1) }}</p>
                            </div>
                        </div>

                        <!-- Temuan Lapangan -->
                        <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200">
                            <p class="text-[10px] font-bold text-amber-900 uppercase tracking-wider mb-1">Catatan Temuan Faktual</p>
                            <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $quickFieldFindings }}</p>
                        </div>

                        <!-- Galeri Foto Dokumentasi -->
                        @if (!empty($quickPhotos))
                            <div>
                                <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Dokumentasi Foto Lapangan ({{ count($quickPhotos) }})</p>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    @foreach ($quickPhotos as $photoUrl)
                                        <a href="{{ $photoUrl }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 hover:opacity-80 transition-opacity">
                                            <img src="{{ $photoUrl }}" alt="Foto Survei" class="w-full h-full object-cover">
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                        <button type="button" wire:click="closeQuickSurvey" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

