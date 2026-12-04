@extends('layouts.app')

@php
    $pageTitle = 'Laporan Survei Faktual: ' . ($survey->application?->application_code ?? 'Survei #' . $survey->id);
    $pageSubtitle = 'Rincian verifikasi fisik tempat tinggal, analisis ekonomi faktual, dan rekomendasi kelayakan mustahik.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => route('admin.surveys.index')],
        ['label' => 'Survei & Penilaian', 'url' => route('admin.surveys.index')],
        ['label' => 'Laporan Survei #' . $survey->id, 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <!-- Header Aksi & Tombol Navigasi -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.surveys.index') }}"
           class="inline-flex items-center space-x-2 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Direktori Survei & Penilaian</span>
        </a>

        <div class="flex items-center space-x-2">
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 transition-colors shadow-xs">
                <x-icon name="printer" class="w-4 h-4 text-slate-500" />
                <span>Cetak Lembar Survei</span>
            </button>
        </div>
    </div>

    <!-- Banner Header Laporan Survei -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center space-x-4">
            <div class="w-16 h-16 rounded-2xl bg-brand-600 text-white font-black text-2xl flex items-center justify-center shrink-0 shadow-md shadow-brand-500/20">
                <x-icon name="map-pin" class="w-8 h-8" />
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-slate-400 uppercase tracking-wider">
                        {{ $survey->application?->application_code ?? '-' }}
                    </span>

                    @if ($survey->recommendation === 'highly_recommended')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Sangat Layak Direkomendasikan
                        </span>
                    @elseif ($survey->recommendation === 'recommended')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-teal-100 text-teal-800 border border-teal-200">
                            Layak Direkomendasikan
                        </span>
                    @elseif ($survey->recommendation === 'consideration')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-100 text-amber-800 border border-amber-200">
                            Perlu Pertimbangan Khusus
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-rose-100 text-rose-800 border border-rose-200">
                            Tidak Direkomendasikan
                        </span>
                    @endif
                </div>

                <h2 class="text-xl font-black text-slate-900 mt-1">
                    {{ $survey->application?->beneficiary?->full_name ?? 'Mustahik' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Disurvei oleh <span class="font-bold text-slate-800">{{ $survey->surveyor?->name ?? 'Petugas Sosial' }}</span>
                    &bull; Tanggal: {{ $survey->survey_date ? $survey->survey_date->translatedFormat('d F Y') : '-' }}
                </p>
            </div>
        </div>

        <!-- 3 Kartu Skor Faktual Ringkas -->
        <div class="grid grid-cols-3 gap-3 shrink-0 text-center">
            <div class="bg-indigo-50/70 border border-indigo-200/60 p-3.5 rounded-2xl min-w-[100px]">
                <p class="text-[10px] font-bold text-indigo-800 uppercase tracking-wider">Skor Fisik</p>
                <p class="text-lg font-black text-indigo-700 mt-0.5">
                    {{ number_format((float) $survey->housing_score, 1) }}
                </p>
            </div>

            <div class="bg-teal-50/70 border border-teal-200/60 p-3.5 rounded-2xl min-w-[100px]">
                <p class="text-[10px] font-bold text-teal-800 uppercase tracking-wider">Skor Ekonomi</p>
                <p class="text-lg font-black text-teal-700 mt-0.5">
                    {{ number_format((float) $survey->economic_score, 1) }}
                </p>
            </div>

            <div class="bg-brand-50/70 border border-brand-200/60 p-3.5 rounded-2xl min-w-[100px]">
                <p class="text-[10px] font-bold text-brand-800 uppercase tracking-wider">Total Skor</p>
                <p class="text-lg font-black text-brand-700 mt-0.5">
                    {{ number_format((float) $survey->total_score, 1) }}
                </p>
            </div>
        </div>
    </div>

    <!-- Layout Grid 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Temuan Lapangan & Mustahik (2 Bagian) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 1. Catatan Temuan Faktual -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <x-icon name="file-text" class="w-4 h-4 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Catatan & Temuan Faktual Lapangan</h3>
                </div>

                <div class="p-4 bg-amber-50/60 border border-amber-200/70 rounded-2xl">
                    <p class="text-xs text-slate-800 leading-relaxed whitespace-pre-line">
                        {{ $survey->field_findings }}
                    </p>
                </div>
            </div>

            <!-- 2. Alamat & Titik Lokasi -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <x-icon name="map-pin" class="w-4 h-4 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Lokasi Tempat Tinggal yang Disurvei</h3>
                </div>

                <p class="text-xs font-semibold text-slate-800 leading-relaxed">
                    {{ $survey->location_address }}
                </p>
            </div>

            <!-- 3. Profil Mustahik & Anggota Keluarga -->
            @if ($survey->application?->beneficiary)
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center space-x-2">
                            <x-icon name="user-check" class="w-4 h-4 text-brand-600" />
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Identitas Mustahik</h3>
                        </div>
                        <a href="{{ route('admin.beneficiaries.show', $survey->application->beneficiary) }}"
                           class="text-xs font-bold text-brand-600 hover:underline">
                            Lihat Profil Penuh &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nama Lengkap</span>
                            <span class="font-bold text-slate-800">{{ $survey->application->beneficiary->full_name }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">NIK</span>
                            <span class="font-mono font-bold text-slate-800">{{ $survey->application->beneficiary->nik }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Pekerjaan</span>
                            <span class="text-slate-700 font-semibold">{{ $survey->application->beneficiary->occupation ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Penghasilan Bulanan</span>
                            <span class="text-slate-700 font-semibold">Rp {{ number_format((float) $survey->application->beneficiary->monthly_income, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Galeri Foto & Pengajuan Terkait (1 Bagian) -->
        <div class="space-y-6">
            <!-- 4. Berkas Pengajuan Terkait -->
            @if ($survey->application)
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="clipboard" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Berkas Pengajuan Terkait</h3>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Kode Permohonan</span>
                            <a href="{{ route('admin.applications.show', $survey->application) }}" class="font-mono font-bold text-brand-600 hover:underline">
                                {{ $survey->application->application_code }}
                            </a>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Jenis Bantuan</span>
                            <span class="font-bold text-slate-800">{{ $survey->application->assistanceType?->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nominal Usulan</span>
                            <span class="font-bold text-slate-800">Rp {{ number_format((float) $survey->application->requested_amount, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Status Saat Ini</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800">
                                {{ ucfirst($survey->application->status) }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <a href="{{ route('admin.applications.show', $survey->application) }}"
                           class="w-full inline-flex items-center justify-center space-x-1.5 py-2 px-3 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all">
                            <span>Buka Berkas Pengajuan</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            @endif

            <!-- 5. Dokumentasi Foto Lapangan -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <x-icon name="camera" class="w-4 h-4 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Foto Dokumentasi Survei</h3>
                </div>

                @if (!empty($survey->survey_photo_urls))
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($survey->survey_photo_urls as $photoUrl)
                            <a href="{{ $photoUrl }}" target="_blank" class="block aspect-video rounded-2xl overflow-hidden border border-slate-200 hover:opacity-85 transition-opacity shadow-xs">
                                <img src="{{ $photoUrl }}" alt="Foto Dokumentasi Survei" class="w-full h-full object-cover">
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="py-6 text-center text-slate-400 text-xs">
                        <x-icon name="image" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                        <p>Tidak ada foto yang dilampirkan pada laporan survei ini.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

