@extends('layouts.app')

@php
    $pageTitle = 'Detail Pengajuan Bantuan: ' . $application->application_code;
    $pageSubtitle = 'Rincian berkas permohonan, verifikasi kelayakan mustahik, data survei lapangan, dan status keputusan approval.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => route('admin.applications.index')],
        ['label' => 'Pengajuan Bantuan', 'url' => route('admin.applications.index')],
        ['label' => $application->application_code, 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <!-- Header Aksi & Tombol Navigasi -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.applications.index') }}"
           class="inline-flex items-center space-x-2 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Pengajuan Bantuan</span>
        </a>

        <div class="flex items-center space-x-2">
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 transition-colors shadow-xs">
                <x-icon name="printer" class="w-4 h-4 text-slate-500" />
                <span>Cetak Lembar Disposisi</span>
            </button>
        </div>
    </div>

    <!-- Banner Header Pengajuan Bantuan -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center space-x-4">
            <div class="w-16 h-16 rounded-2xl bg-brand-600 text-white font-black text-2xl flex items-center justify-center shrink-0 shadow-md shadow-brand-500/20">
                <x-icon name="file-text" class="w-8 h-8" />
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-slate-400 uppercase tracking-wider">{{ $application->application_code }}</span>

                    <!-- Status Alur Badge -->
                    @if ($application->status === 'submitted')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            Menunggu Peninjauan
                        </span>
                    @elseif ($application->status === 'in_review')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                            Sedang Ditinjau
                        </span>
                    @elseif ($application->status === 'surveyed')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                            Telah Disurvei Lapangan
                        </span>
                    @elseif ($application->status === 'approved')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Disetujui (Approved)
                        </span>
                    @elseif ($application->status === 'rejected')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                            Ditolak (Rejected)
                        </span>
                    @elseif ($application->status === 'distributed')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-teal-100 text-teal-800 border border-teal-200">
                            Tersalurkan (Distributed)
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                            {{ ucfirst($application->status) }}
                        </span>
                    @endif

                    <!-- Tingkat Urgensi Badge -->
                    @if ($application->urgency_level === 'emergency')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse mr-1.5"></span>
                            Darurat / Emergency
                        </span>
                    @elseif ($application->urgency_level === 'high')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            Urgensi Tinggi
                        </span>
                    @elseif ($application->urgency_level === 'medium')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-800 border border-blue-200">
                            Urgensi Sedang
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-800 border border-slate-200">
                            Urgensi Rendah
                        </span>
                    @endif
                </div>

                <h2 class="text-xl font-black text-slate-900 mt-1">
                    {{ $application->assistanceType?->name ?? 'Permohonan Bantuan Sosial' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Diajukan oleh <a href="{{ route('admin.beneficiaries.show', $application->beneficiary_id) }}" class="font-bold text-slate-800 hover:text-brand-600 hover:underline">{{ $application->beneficiary?->full_name }}</a>
                    &bull; Tanggal: {{ $application->submission_date ? $application->submission_date->translatedFormat('d F Y') : '-' }}
                </p>
            </div>
        </div>

        <!-- 3 Kartu Metrik Ringkas -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 shrink-0">
            <div class="bg-indigo-50/70 border border-indigo-200/60 p-3.5 rounded-2xl text-center min-w-[120px]">
                <p class="text-[10px] font-bold text-indigo-800 uppercase tracking-wider">Usulan Dana</p>
                <p class="text-sm font-black text-indigo-700 mt-0.5 truncate" title="Rp {{ number_format((float) $application->requested_amount, 0, ',', '.') }}">
                    Rp {{ number_format((float) $application->requested_amount, 0, ',', '.') }}
                </p>
            </div>

            <div class="bg-emerald-50/70 border border-emerald-200/60 p-3.5 rounded-2xl text-center min-w-[120px]">
                <p class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">Plafon Disetujui</p>
                <p class="text-sm font-black text-emerald-700 mt-0.5 truncate">
                    @if ($application->approved_amount !== null)
                        Rp {{ number_format((float) $application->approved_amount, 0, ',', '.') }}
                    @else
                        <span class="text-xs text-slate-400 font-semibold italic">Belum Ada</span>
                    @endif
                </p>
            </div>

            <div class="bg-amber-50/70 border border-amber-200/60 p-3.5 rounded-2xl text-center min-w-[120px]">
                <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Survei Faktual</p>
                <p class="text-sm font-black text-amber-700 mt-0.5">
                    {{ $application->surveys->count() }} Kali
                </p>
            </div>
        </div>
    </div>

    <!-- Layout Grid Konten Detail (2 Kolom) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- KOLOM KIRI (2 Bagian): Mustahik, Berkas, Survei & Penilaian -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 1. IDENTITAS PENERIMA MANFAAT (MUSTAHIK) -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="user-check" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Identitas & Kondisi Pemohon (Mustahik)</h3>
                    </div>
                    @if ($application->beneficiary)
                        <a href="{{ route('admin.beneficiaries.show', $application->beneficiary) }}"
                           class="text-xs font-bold text-brand-600 hover:text-brand-700 hover:underline inline-flex items-center space-x-1">
                            <span>Buka Profil Lengkap</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    @endif
                </div>

                @if ($application->beneficiary)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nama Lengkap</span>
                            <span class="font-bold text-slate-800 text-sm">{{ $application->beneficiary->full_name }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Induk Kependudukan (NIK)</span>
                            <span class="font-mono font-bold text-slate-800">{{ $application->beneficiary->nik }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Kartu Keluarga (KK)</span>
                            <span class="font-mono font-bold text-slate-800">{{ $application->beneficiary->family_card_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Telepon / WhatsApp</span>
                            <span class="font-bold text-slate-800">{{ $application->beneficiary->phone_number ?? '-' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-slate-400 block text-[11px]">Alamat Domisili</span>
                            <span class="font-medium text-slate-700">
                                {{ $application->beneficiary->address }},
                                {{ $application->beneficiary->rt_rw ? "RT/RW {$application->beneficiary->rt_rw}, " : '' }}
                                {{ $application->beneficiary->village ? "Kel. {$application->beneficiary->village}, " : '' }}
                                {{ $application->beneficiary->district ? "Kec. {$application->beneficiary->district}, " : '' }}
                                {{ $application->beneficiary->city }}, {{ $application->beneficiary->province }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Pekerjaan & Pendapatan</span>
                            <span class="font-semibold text-slate-800">
                                {{ $application->beneficiary->occupation ?? 'Tidak tetap' }} &bull; Rp {{ number_format((float) $application->beneficiary->monthly_income, 0, ',', '.') }}/bln
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Status Kepemilikan Hunian</span>
                            <span class="font-semibold text-slate-800 capitalize">
                                {{ $application->beneficiary->housing_status ?? '-' }}
                            </span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Data mustahik tidak tersedia atau telah dihapus.</p>
                @endif
            </div>

            <!-- 2. ANGGOTA KELUARGA / TANGGUNGAN -->
            @if ($application->beneficiary && $application->beneficiary->families->isNotEmpty())
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="users" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Susunan Anggota Keluarga & Tanggungan</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                    <th class="py-2.5 px-3">Nama Lengkap</th>
                                    <th class="py-2.5 px-3">Hubungan</th>
                                    <th class="py-2.5 px-3">Pekerjaan</th>
                                    <th class="py-2.5 px-3">Status Tanggungan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($application->beneficiary->families as $member)
                                    <tr>
                                        <td class="py-2 px-3 font-semibold text-slate-800">{{ $member->full_name }}</td>
                                        <td class="py-2 px-3 text-slate-600 capitalize">{{ $member->relationship }}</td>
                                        <td class="py-2 px-3 text-slate-600">{{ $member->occupation ?? '-' }}</td>
                                        <td class="py-2 px-3">
                                            @if ($member->is_dependent)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                                                    Tanggungan
                                                </span>
                                            @else
                                                <span class="text-slate-400 text-[11px]">Mandiri</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- 3. RIWAYAT SURVEI LAPANGAN -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="map-pin" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Hasil Survei Lapangan Faktual</h3>
                    </div>
                    <span class="text-xs font-bold text-slate-500">{{ $application->surveys->count() }} Data Survei</span>
                </div>

                @forelse ($application->surveys as $survey)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-slate-800">
                                    Disurvei oleh: <span class="text-brand-600">{{ $survey->surveyor?->name ?? 'Petugas Lapangan' }}</span>
                                </p>
                                <p class="text-[11px] text-slate-400">
                                    Tanggal Survei: {{ $survey->survey_date ? $survey->survey_date->translatedFormat('d F Y') : '-' }}
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-1 rounded-lg text-xs font-bold bg-indigo-100 text-indigo-800">
                                    Skor Total: {{ $survey->total_score ?? '-' }}
                                </span>
                                <span class="px-2 py-1 rounded-lg text-xs font-bold {{ $survey->recommendation === 'recommended' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ ucfirst($survey->recommendation ?? 'Belum ada rekomendasi') }}
                                </span>
                            </div>
                        </div>

                        @if ($survey->field_findings)
                            <div class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-200">
                                <span class="font-bold text-slate-800 block text-[11px] mb-1">Temuan Lapangan:</span>
                                {{ $survey->field_findings }}
                            </div>
                        @endif

                        <!-- Foto Dokumentasi Survei -->
                        @if (!empty($survey->survey_photo_urls))
                            <div>
                                <span class="font-bold text-slate-700 text-[10px] uppercase tracking-wider block mb-2">Foto Lapangan:</span>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach ($survey->survey_photo_urls as $photoUrl)
                                        <a href="{{ $photoUrl }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 hover:opacity-80 transition-opacity">
                                            <img src="{{ $photoUrl }}" alt="Foto Lapangan" class="w-full h-full object-cover">
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-6 text-slate-400 text-xs">
                        <x-icon name="clipboard" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                        <p>Belum ada rekaman survei lapangan untuk permohonan ini.</p>
                    </div>
                @endforelse
            </div>

            <!-- 4. PENILAIAN FORMAL & SKORING KELAYAKAN (ASSESSMENT) -->
            @if ($application->assessments->isNotEmpty())
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="award" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Hasil Penilaian Kelayakan Formal (Assessment)</h3>
                    </div>

                    @foreach ($application->assessments as $assessment)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="font-bold text-slate-800">
                                    Penilai: {{ $assessment->assessor?->name ?? 'Tim Asesor' }}
                                </p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Keputusan: <span class="font-bold uppercase {{ $assessment->eligibility_decision === 'eligible' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $assessment->eligibility_decision }}</span>
                                    &bull; Skor: <span class="font-bold text-slate-800">{{ $assessment->final_score }}</span>
                                </p>
                                @if ($assessment->assessment_summary)
                                    <p class="text-slate-600 mt-1 italic">"{{ $assessment->assessment_summary }}"</p>
                                @endif
                            </div>
                            <span class="text-[10px] text-slate-400">
                                {{ $assessment->assessed_at ? $assessment->assessed_at->translatedFormat('d M Y, H:i') : '' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- KOLOM KANAN (1 Bagian): Rincian Pengajuan, Dokumen, Review Action Form -->
        <div class="space-y-6">
            <!-- 5. RINCIAN PERMOHONAN BANTUAN -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <x-icon name="info" class="w-4 h-4 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Rincian Bantuan</h3>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Jenis Bantuan</span>
                        <span class="font-bold text-slate-800">{{ $application->assistanceType?->name ?? '-' }}</span>
                        <span class="text-[10px] text-slate-500 capitalize">({{ $application->assistanceType?->category ?? 'cash' }})</span>
                    </div>

                    @if ($application->donationProgram)
                        <div>
                            <span class="text-slate-400 block text-[11px]">Program Donasi Pendana</span>
                            <a href="{{ route('admin.programs.show', $application->donationProgram) }}" class="font-bold text-brand-600 hover:underline">
                                {{ $application->donationProgram->title }}
                            </a>
                        </div>
                    @endif

                    <div>
                        <span class="text-slate-400 block text-[11px]">Alasan Kebutuhan Mendalam</span>
                        <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-xl text-slate-700 mt-1 leading-relaxed whitespace-pre-line text-[11px]">
                            {{ $application->reason_of_need }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. VERIFIKASI BERKAS DOKUMEN -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <x-icon name="folder-check" class="w-4 h-4 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Dokumen Persyaratan Mustahik</h3>
                </div>

                @if ($application->beneficiary && $application->beneficiary->documents->isNotEmpty())
                    <div class="space-y-2.5">
                        @foreach ($application->beneficiary->documents as $doc)
                            <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                                <div>
                                    <div class="flex items-center space-x-1.5">
                                        <x-icon name="file-text" class="w-4 h-4 text-slate-500" />
                                        <span class="font-bold text-slate-800 uppercase text-[11px]">{{ $doc->document_type }}</span>
                                    </div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        Status: <span class="font-bold {{ $doc->verification_status === 'verified' ? 'text-emerald-700' : 'text-amber-700' }}">{{ ucfirst($doc->verification_status) }}</span>
                                    </p>
                                </div>
                                @if ($doc->file_url)
                                    <a href="{{ $doc->file_url }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 font-bold text-[10px] transition-colors">
                                        Lihat File
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Belum ada dokumen yang diunggah oleh pemohon.</p>
                @endif
            </div>

            <!-- 7. STATUS PENINJAUAN & TIM REVIEWER -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <x-icon name="check-circle" class="w-4 h-4 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Jejak Keputusan Peninjau</h3>
                </div>

                <div class="space-y-2 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Peninjau (Reviewer)</span>
                        <span class="font-bold text-slate-800">{{ $application->reviewer?->name ?? 'Belum Ditentukan' }}</span>
                    </div>

                    @if ($application->reviewed_at)
                        <div>
                            <span class="text-slate-400 block text-[11px]">Waktu Penelaahan</span>
                            <span class="font-medium text-slate-700">{{ $application->reviewed_at->translatedFormat('d F Y, H:i') }} WIB</span>
                        </div>
                    @endif

                    @if ($application->officer_notes)
                        <div>
                            <span class="text-slate-400 block text-[11px]">Catatan / Rekomendasi Petugas</span>
                            <p class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 mt-1">
                                "{{ $application->officer_notes }}"
                            </p>
                        </div>
                    @endif

                    @if ($application->rejection_reason)
                        <div>
                            <span class="text-rose-500 font-bold block text-[11px]">Alasan Penolakan</span>
                            <p class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-semibold mt-1">
                                "{{ $application->rejection_reason }}"
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 8. FORM CEPAT PENINJAUAN / PERSETUJUAN (KHUSUS REVIEWER / ADMIN) -->
            @if (auth()->check() && (auth()->user()->can('applications.review') || auth()->user()->isSuperAdmin()))
                <div class="bg-white rounded-3xl p-6 border-2 border-brand-200 shadow-md space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="edit-3" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Perbarui Keputusan Review</h3>
                    </div>

                    <form action="{{ route('admin.applications.review', $application) }}" method="POST" class="space-y-4">
                        @csrf
                        <div x-data="{ status: '{{ $application->status }}' }" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Ubah Status Penelaahan
                                </label>
                                <select name="status"
                                        x-model="status"
                                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                    <option value="in_review">Sedang Ditinjau (In Review)</option>
                                    <option value="surveyed">Telah Disurvei Lapangan</option>
                                    <option value="approved">Disetujui untuk Disalurkan (Approved)</option>
                                    <option value="rejected">Tolak Pengajuan (Rejected)</option>
                                </select>
                            </div>

                            <!-- Input Nominal Disetujui jika Approved -->
                            <div x-show="status === 'approved'" x-transition class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl space-y-1">
                                <label class="block text-[11px] font-bold text-emerald-900 uppercase tracking-wider">
                                    Nominal Disetujui (Rp)
                                </label>
                                <input type="number"
                                       name="approved_amount"
                                       step="1000"
                                       value="{{ old('approved_amount', $application->approved_amount ?? $application->requested_amount) }}"
                                       class="w-full px-3 py-1.5 bg-white border border-emerald-300 rounded-lg text-xs font-bold text-slate-900">
                            </div>

                            <!-- Input Alasan Penolakan jika Rejected -->
                            <div x-show="status === 'rejected'" x-transition class="p-3 bg-rose-50 border border-rose-200 rounded-xl space-y-1">
                                <label class="block text-[11px] font-bold text-rose-900 uppercase tracking-wider">
                                    Alasan Penolakan <span class="text-rose-600">*</span>
                                </label>
                                <textarea name="rejection_reason"
                                          rows="2"
                                          class="w-full px-3 py-1.5 bg-white border border-rose-300 rounded-lg text-xs text-slate-900"
                                          placeholder="Tulis alasan penolakan berkas...">{{ old('rejection_reason', $application->rejection_reason) }}</textarea>
                            </div>

                            <!-- Catatan Peninjauan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Catatan Peninjauan (Opsional)
                                </label>
                                <textarea name="officer_notes"
                                          rows="2"
                                          class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900"
                                          placeholder="Catatan tambahan penelaahan...">{{ old('officer_notes', $application->officer_notes) }}</textarea>
                            </div>

                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all">
                                Simpan Perubahan Review
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

