@extends('layouts.app')

@php
    $pageTitle = 'Profil Mustahik: ' . $beneficiary->full_name;
    $pageSubtitle = 'Rincian data kependudukan, kondisi sosial ekonomi, anggota keluarga, dokumen pendukung, dan riwayat bantuan.';
    $hidePageHeader = true;
    $breadcrumbs = [
        ['label' => 'Penerima Bantuan', 'url' => route('admin.beneficiaries.index')],
        ['label' => $beneficiary->full_name, 'url' => ''],
    ];
@endphp

@section('dashboard-content')
<div class="max-w-7xl mx-auto space-y-7">
    {{-- 1. EDITORIAL WARM IVORY PROFILE HEADER BANNER --}}
    <section class="relative overflow-hidden bg-[#fdfbf7] rounded-[28px] border border-[#e5dfd4] p-6 sm:p-8 shadow-sm space-y-6">
        <div class="pointer-events-none absolute -top-24 -right-20 w-72 h-72 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.beneficiaries.index') }}"
               class="inline-flex items-center space-x-2 min-h-[40px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Kembali ke Direktori Mustahik</span>
            </a>

            @if ($beneficiary->status === 'verified')
                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">
                    <x-icon name="check-circle" class="w-3.5 h-3.5 text-[#059669]" aria-hidden="true" />
                    <span>Status: Terverifikasi Layak</span>
                </span>
            @elseif ($beneficiary->status === 'pending')
                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300">
                    <x-icon name="clock" class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Status: Menunggu Survei</span>
                </span>
            @elseif ($beneficiary->status === 'blacklisted')
                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                    <x-icon name="alert-circle" class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Status: Daftar Hitam</span>
                </span>
            @endif
        </div>

        <div class="relative z-10 flex items-start sm:items-center space-x-4 min-w-0">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#cf3e09] text-white font-black text-2xl sm:text-3xl flex items-center justify-center shrink-0 shadow-lg shadow-[#cf3e09]/25">
                {{ strtoupper(substr($beneficiary->full_name, 0, 2)) }}
            </div>

            <div class="min-w-0 space-y-1">
                <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07] block">Profil Penerima Bantuan (Mustahik)</span>
                <h1 class="text-2xl sm:text-3xl font-black text-[#0f172a] tracking-tight leading-tight truncate">{{ $beneficiary->full_name }}</h1>
                <p class="text-xs sm:text-sm text-[#57534e]">
                    <span class="font-mono font-bold text-[#0f172a]">NIK: {{ $beneficiary->nik }}</span>
                    &bull; {{ $beneficiary->gender === 'male' ? 'Laki-laki' : 'Perempuan' }}, {{ $beneficiary->age ?? '-' }} tahun
                    &bull; {{ $beneficiary->district ? "Kec. {$beneficiary->district}, " : '' }}{{ $beneficiary->city }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. SPLIT WORKSPACE: ORANGE SUMMARY + BIODATA & FAMILY / APPLICATIONS --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

        {{-- LEFT COLUMN: Orange Economics Summary + Biodata --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-7 shadow-xl shadow-[#cf3e09]/20 overflow-hidden space-y-4">
                <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                <div class="relative z-10 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/90">Ringkasan Sosial Ekonomi</span>
                        <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center" aria-hidden="true">
                            <x-icon name="users" class="w-4 h-4 text-white" />
                        </span>
                    </div>

                    <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-white/90 block">Penghasilan / Bulan</span>
                        <span class="text-xl sm:text-2xl font-black block mt-1 truncate" title="Rp {{ number_format((float) $beneficiary->monthly_income, 0, ',', '.') }}">
                            Rp {{ number_format((float) $beneficiary->monthly_income, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-3.5">
                            <span class="text-lg font-black block leading-tight">{{ $beneficiary->dependents_count }} jiwa</span>
                            <span class="text-[11px] text-white/90 font-semibold mt-1 block">Tanggungan</span>
                        </div>
                        <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-3.5">
                            <span class="text-lg font-black block leading-tight">{{ $beneficiary->applications->count() }} kali</span>
                            <span class="text-[11px] text-white/90 font-semibold mt-1 block">Permohonan</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Demographics & Residence Card --}}
            <div class="bg-[#fdfbf7] rounded-[24px] border border-[#e5dfd4] p-6 space-y-4">
                <h2 class="text-sm font-black text-[#0f172a] border-b border-[#ebe4d9] pb-3 flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon name="user" class="w-3.5 h-3.5" />
                    </span>
                    <span>Data Kependudukan &amp; Kontak</span>
                </h2>

                <div class="space-y-3 text-xs text-[#57534e]">
                    <div>
                        <span class="block text-[11px]">Nama Lengkap Sesuai KTP</span>
                        <span class="font-bold text-[#0f172a] text-sm">{{ $beneficiary->full_name }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <span class="block text-[11px]">NIK</span>
                            <span class="font-mono font-bold text-[#0f172a]">{{ $beneficiary->nik }}</span>
                        </div>
                        <div>
                            <span class="block text-[11px]">Nomor KK</span>
                            <span class="font-mono font-bold text-[#0f172a]">{{ $beneficiary->family_card_number ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <span class="block text-[11px]">Tanggal Lahir</span>
                            <span class="font-bold text-[#0f172a]">{{ $beneficiary->birth_date?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-[11px]">Nomor HP / WA</span>
                            <span class="font-bold text-[#0f172a]">{{ $beneficiary->phone_number ?? '-' }}</span>
                        </div>
                    </div>

                    <div>
                        <span class="block text-[11px]">Pekerjaan Utama</span>
                        <span class="font-bold text-[#0f172a]">{{ $beneficiary->occupation ?? '-' }}</span>
                    </div>

                    <div>
                        <span class="block text-[11px]">Status Tempat Tinggal</span>
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] mt-1">
                            {{ match($beneficiary->housing_status) {
                                'owned' => 'Milik Sendiri',
                                'rented' => 'Sewa / Kontrak',
                                'staying_with_relatives' => 'Menumpang Kerabat',
                                'homeless' => 'Tunawisma',
                                default => ucfirst($beneficiary->housing_status ?? '-'),
                            } }}
                        </span>
                    </div>

                    <div class="pt-3 border-t border-[#ebe4d9]">
                        <span class="block text-[11px]">Alamat Lengkap</span>
                        <p class="font-medium text-[#0f172a] mt-0.5 leading-relaxed">
                            {{ $beneficiary->address }}
                            @if ($beneficiary->rt_rw)
                                RT/RW {{ $beneficiary->rt_rw }}
                            @endif
                            @if ($beneficiary->village)
                                , Kel. {{ $beneficiary->village }}
                            @endif
                            @if ($beneficiary->district)
                                , Kec. {{ $beneficiary->district }}
                            @endif
                            , {{ $beneficiary->city }}, {{ $beneficiary->province }}
                            {{ $beneficiary->postal_code }}
                        </p>
                    </div>

                    <div class="pt-3 border-t border-[#ebe4d9]">
                        <span class="block text-[11px]">Petugas Sosial Pendamping</span>
                        <p class="font-bold text-[#0f172a] mt-0.5">
                            {{ $beneficiary->assignedWorker?->name ?? 'Belum ada petugas ditugaskan' }}
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- RIGHT COLUMN: Family Members & Assistance History --}}
        <div class="lg:col-span-8 space-y-6">
            {{-- 1. Family Members --}}
            <div class="bg-white rounded-[28px] p-6 sm:p-8 border border-[#e5dfd4] shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ebe4d9] pb-4">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-8 h-8 rounded-full bg-[#cf3e09] text-white flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="users" class="w-4 h-4" />
                        </span>
                        <h2 class="text-sm sm:text-base font-black text-[#0f172a] uppercase tracking-wider">Anggota Keluarga Tercatat</h2>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a]">
                        {{ $beneficiary->families->count() }} Jiwa
                    </span>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-[#ebe4d9]">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase tracking-wider">
                                <th class="py-3 px-4">Nama Lengkap</th>
                                <th class="py-3 px-4">Hubungan</th>
                                <th class="py-3 px-4">Gender</th>
                                <th class="py-3 px-4">Pekerjaan</th>
                                <th class="py-3 px-4 text-right">Tanggungan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ebe4d9]">
                            @forelse ($beneficiary->families as $family)
                                <tr class="hover:bg-[#fdfbf7]/80 transition-colors">
                                    <td class="py-3 px-4 font-bold text-[#0f172a]">
                                        {{ $family->full_name }}
                                        @if ($family->nik)
                                            <span class="block text-[10px] text-[#57534e] font-mono font-normal">{{ $family->nik }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-[#0f172a]">{{ $family->relationship }}</td>
                                    <td class="py-3 px-4 text-[#57534e]">{{ $family->gender === 'male' ? 'L' : 'P' }}</td>
                                    <td class="py-3 px-4 text-[#57534e]">{{ $family->occupation ?? '-' }}</td>
                                    <td class="py-3 px-4 text-right">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $family->is_dependent ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : 'bg-[#efe6d6] text-[#57534e]' }}">
                                            {{ $family->is_dependent ? 'Ya' : 'Tidak' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 px-4 text-center text-[#78716c] italic">
                                        Belum ada data anggota keluarga yang dicatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Application History --}}
            <div class="bg-white rounded-[28px] p-6 sm:p-8 border border-[#e5dfd4] shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ebe4d9] pb-4">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-8 h-8 rounded-full bg-[#cf3e09] text-white flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="file-text" class="w-4 h-4" />
                        </span>
                        <h2 class="text-sm sm:text-base font-black text-[#0f172a] uppercase tracking-wider">Riwayat Pengajuan Bantuan</h2>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a]">
                        {{ $beneficiary->applications->count() }} Pengajuan
                    </span>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-[#ebe4d9]">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase tracking-wider">
                                <th class="py-3 px-4">Kode Pengajuan</th>
                                <th class="py-3 px-4">Jenis Bantuan</th>
                                <th class="py-3 px-4">Tanggal Pengajuan</th>
                                <th class="py-3 px-4 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ebe4d9]">
                            @forelse ($beneficiary->applications as $app)
                                <tr class="hover:bg-[#fdfbf7]/80 transition-colors">
                                    <td class="py-3 px-4 font-mono font-bold text-[#cf3e09]">
                                        {{ $app->application_code }}
                                    </td>
                                    <td class="py-3 px-4 font-bold text-[#0f172a]">
                                        {{ $app->assistanceType?->name ?? 'Bantuan Sosial' }}
                                    </td>
                                    <td class="py-3 px-4 text-[#57534e] text-[11px]">
                                        {{ $app->created_at?->format('d M Y, H:i') }}
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $app->status === 'approved' || $app->status === 'completed' ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : ($app->status === 'pending' || $app->status === 'submitted' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-rose-100 text-rose-800 border border-rose-200') }}">
                                            {{ ucfirst(str_replace('_', ' ', $app->status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 px-4 text-center text-[#78716c] italic">
                                        Belum ada riwayat pengajuan bantuan sosial.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
