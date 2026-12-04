@extends('layouts.app')

@php
    $pageTitle = 'Profil Donatur: ' . $donor->name;
    $pageSubtitle = 'Rincian data identitas, preferensi privasi, dan rekam jejak kontribusi donatur.';
    $hidePageHeader = true;
    $breadcrumbs = [
        ['label' => 'Donatur', 'url' => route('admin.donors.index')],
        ['label' => $donor->name, 'url' => ''],
    ];
@endphp

@section('dashboard-content')
<div class="max-w-7xl mx-auto space-y-7">
    {{-- 1. EDITORIAL WARM IVORY PROFILE HEADER BANNER --}}
    <section class="relative overflow-hidden bg-[#fdfbf7] rounded-[28px] border border-[#e5dfd4] p-6 sm:p-8 shadow-sm space-y-6">
        <div class="pointer-events-none absolute -top-24 -right-20 w-72 h-72 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.donors.index') }}"
               class="inline-flex items-center space-x-2 min-h-[40px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Kembali ke Direktori Donatur</span>
            </a>

            @if ($donor->profile?->is_anonymous_default)
                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300">
                    <x-icon name="eye-off" class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Privasi: Anonim Default (Hamba Allah)</span>
                </span>
            @else
                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">
                    <x-icon name="check-circle" class="w-3.5 h-3.5 text-[#059669]" aria-hidden="true" />
                    <span>Privasi: Publik Terbuka</span>
                </span>
            @endif
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center space-x-4 min-w-0">
                @if ($donor->profile?->avatar_url)
                    <img src="{{ $donor->profile->avatar_url }}" alt="{{ $donor->name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-[#efe6d6] shadow-md shrink-0">
                @else
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#cf3e09] text-white font-black text-2xl sm:text-3xl flex items-center justify-center shrink-0 shadow-lg shadow-[#cf3e09]/25">
                        {{ strtoupper(substr($donor->name, 0, 2)) }}
                    </div>
                @endif

                <div class="min-w-0 space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07] block">Profil Donatur SocialCare</span>
                    <h1 class="text-2xl sm:text-3xl font-black text-[#0f172a] tracking-tight leading-tight truncate">{{ $donor->name }}</h1>
                    <p class="text-xs sm:text-sm text-[#57534e]">
                        {{ $donor->email }} &bull; {{ $donor->profile?->phone_number ?? 'Nomor telepon belum diisi' }}
                        &bull; Bergabung {{ $donor->created_at?->format('d F Y') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. SPLIT WORKSPACE: ORANGE DONOR SUMMARY + CONTACT & HISTORY --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

        {{-- LEFT COLUMN: Burnt-Orange Summary + Biodata --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-7 shadow-xl shadow-[#cf3e09]/20 overflow-hidden space-y-5">
                <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                <div class="relative z-10 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/90">Rekam Jejak Kebaikan</span>
                        <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center" aria-hidden="true">
                            <x-icon name="heart-handshake" class="w-4 h-4 text-white" />
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
                        <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-white/90 block">Total Donasi Uang</span>
                            <span class="text-xl sm:text-2xl font-black block mt-1 truncate" title="Rp {{ number_format($summary['total_donated_amount'] ?? 0, 0, ',', '.') }}">
                                Rp {{ number_format($summary['total_donated_amount'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-white/90 block">Donasi Terverifikasi</span>
                            <span class="text-xl sm:text-2xl font-black block mt-1">
                                {{ number_format($summary['total_verified_donations'] ?? 0) }}
                                <span class="text-xs font-semibold text-white/90">kali transaksi</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contact & Domicile Card --}}
            <div class="bg-[#fdfbf7] rounded-[24px] border border-[#e5dfd4] p-6 space-y-4">
                <h2 class="text-sm font-black text-[#0f172a] border-b border-[#ebe4d9] pb-3 flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon name="user" class="w-3.5 h-3.5" />
                    </span>
                    <span>Informasi Kontak &amp; Domisili</span>
                </h2>

                <div class="space-y-3 text-xs text-[#57534e]">
                    <div>
                        <span class="block text-[11px]">Nama Lengkap</span>
                        <span class="font-bold text-[#0f172a] text-sm">{{ $donor->name }}</span>
                    </div>

                    <div>
                        <span class="block text-[11px]">Email Terdaftar</span>
                        <span class="font-bold text-[#0f172a]">{{ $donor->email }}</span>
                    </div>

                    <div>
                        <span class="block text-[11px]">Nomor WhatsApp / HP</span>
                        <span class="font-bold text-[#0f172a]">{{ $donor->profile?->phone_number ?? '-' }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <span class="block text-[11px]">Jenis Kelamin</span>
                            <span class="font-bold text-[#0f172a]">
                                {{ match($donor->profile?->gender) {
                                    'male' => 'Laki-laki',
                                    'female' => 'Perempuan',
                                    default => 'Belum ditentukan',
                                } }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-[11px]">Tanggal Lahir</span>
                            <span class="font-bold text-[#0f172a]">{{ $donor->profile?->birth_date?->format('d F Y') ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#ebe4d9]">
                        <span class="block text-[11px]">Alamat Lengkap</span>
                        <p class="font-medium text-[#0f172a] mt-0.5 leading-relaxed">
                            {{ $donor->profile?->address ?? '-' }}
                            @if ($donor->profile?->city)
                                , {{ $donor->profile->city }}
                            @endif
                            @if ($donor->profile?->province)
                                , {{ $donor->profile->province }}
                            @endif
                            @if ($donor->profile?->postal_code)
                                {{ $donor->profile->postal_code }}
                            @endif
                        </p>
                    </div>

                    @if ($donor->profile?->bio)
                        <div class="pt-3 border-t border-[#ebe4d9]">
                            <span class="block text-[11px]">Bio / Catatan</span>
                            <p class="italic text-[#0f172a] mt-0.5">"{{ $donor->profile->bio }}"</p>
                        </div>
                    @endif
                </div>
            </div>
        </aside>

        {{-- RIGHT COLUMN: Donation History Table --}}
        <div class="lg:col-span-8 bg-white rounded-[28px] p-6 sm:p-8 border border-[#e5dfd4] shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ebe4d9] pb-4">
                <div class="flex items-center space-x-2.5">
                    <span class="w-8 h-8 rounded-full bg-[#cf3e09] text-white flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon name="history" class="w-4 h-4" />
                    </span>
                    <h2 class="text-sm sm:text-base font-black text-[#0f172a] uppercase tracking-wider">Riwayat Kontribusi Donasi</h2>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a]">
                    {{ count($recentDonations) }} Transaksi
                </span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-[#ebe4d9]">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase tracking-wider">
                            <th class="py-3 px-4">Kode Transaksi</th>
                            <th class="py-3 px-4">Program Tujuan</th>
                            <th class="py-3 px-4">Tipe</th>
                            <th class="py-3 px-4">Nominal</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ebe4d9]">
                        @forelse ($recentDonations as $donation)
                            <tr class="hover:bg-[#fdfbf7]/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-[#cf3e09]">
                                    {{ $donation->donation_code }}
                                </td>
                                <td class="py-3 px-4 text-[#0f172a] max-w-[200px]">
                                    @if ($donation->program)
                                        <a href="/admin/programs/{{ $donation->program->id }}" class="font-bold text-[#0f172a] hover:text-[#cf3e09] hover:underline">
                                            {{ $donation->program->title }}
                                        </a>
                                    @else
                                        <span class="text-[#57534e] italic">Donasi Umum Lembaga</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $donation->type === 'money' ? 'bg-[#efe6d6] text-[#b83606]' : 'bg-amber-100 text-amber-900' }}">
                                        {{ $donation->type === 'money' ? 'Uang' : 'Barang' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-bold text-[#0f172a]">
                                    @if ($donation->type === 'money' && $donation->payment)
                                        Rp {{ number_format($donation->payment->nominal_amount, 0, ',', '.') }}
                                    @elseif ($donation->type === 'goods')
                                        <span class="text-[#57534e] font-normal">Paket Barang</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-[#57534e] text-[11px]">
                                    {{ $donation->created_at?->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $donation->status === 'verified' ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : ($donation->status === 'pending' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-rose-100 text-rose-800 border border-rose-200') }}">
                                        {{ ucfirst($donation->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-[#78716c] italic">
                                    Belum ada rekam jejak donasi yang tercatat untuk lembaga ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
