@extends('layouts.app')

@php
    $pageTitle = $program->title;
    $pageSubtitle = 'Profil kampanye donasi, capaian target dana, riwayat donatur, dan alokasi penyaluran.';
    $breadcrumbs = [
        ['label' => 'Program Donasi', 'url' => route('admin.programs.index')],
        ['label' => Str::limit($program->title, 40), 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6" x-data="{ activeTab: 'overview' }">
    <!-- Header Banner Kampanye Program -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
            <!-- Informasi Utama & Thumbnail -->
            <div class="flex items-start space-x-4 sm:space-x-5">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-brand-50 text-brand-700 overflow-hidden shrink-0 border border-brand-200/80 shadow-xs flex items-center justify-center">
                    @if ($program->featured_image_url)
                        <img src="{{ $program->featured_image_url }}" alt="{{ $program->title }}" class="w-full h-full object-cover">
                    @else
                        <x-icon name="heart" class="w-8 h-8 text-brand-600" />
                    @endif
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-50 text-brand-700 border border-brand-200/80">
                            {{ $program->category?->name ?? 'Program Umum' }}
                        </span>

                        @if ($program->is_urgent)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-100 text-rose-700 border border-rose-200 animate-pulse">
                                DARURAT / MENDESAK
                            </span>
                        @endif

                        @if ($program->status === 'active')
                            <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Aktif</span>
                            </span>
                        @elseif ($program->status === 'completed')
                            <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                <span>Selesai</span>
                            </span>
                        @elseif ($program->status === 'suspended')
                            <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                <span>Ditangguhkan</span>
                            </span>
                        @else
                            <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                <span class="capitalize">{{ $program->status }}</span>
                            </span>
                        @endif

                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $program->is_published ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                            {{ $program->is_published ? 'Terbit di Publik' : 'Draf Internal' }}
                        </span>
                    </div>

                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight mt-2">{{ $program->title }}</h2>

                    <div class="flex flex-wrap items-center gap-y-1 gap-x-3 text-xs text-slate-500 mt-2">
                        <span class="font-medium text-slate-700">
                            Yayasan:
                            <a href="{{ route('admin.organizations.show', $program->organization_id) }}" class="text-brand-600 font-bold hover:underline">
                                {{ $program->organization?->name ?? 'Lembaga Pengelola' }}
                            </a>
                        </span>
                        <span>&bull;</span>
                        <span>Dibuat oleh: <strong class="text-slate-700">{{ $program->creator?->name ?? 'Staf' }}</strong></span>
                        <span>&bull;</span>
                        <span>Terdaftar: {{ $program->created_at->format('d M Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Bilah Tindakan Cepat -->
            <div class="flex items-center space-x-3 shrink-0">
                <a href="{{ route('admin.programs.index') }}"
                   class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                    <x-icon name="arrow-left" class="w-4 h-4 text-slate-500" />
                    <span>Direktori</span>
                </a>

                <a href="/programs/{{ $program->slug }}"
                   target="_blank"
                   class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-200 transition-colors">
                    <x-icon name="external-link" class="w-4 h-4 text-brand-600" />
                    <span>Lihat Halaman Publik</span>
                </a>

                @can('programs.update')
                    <a href="/admin/programs/{{ $program->id }}/edit"
                       class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 transition-colors shadow-xs">
                        <x-icon name="edit" class="w-4 h-4" />
                        <span>Edit Program</span>
                    </a>
                @endcan
            </div>
        </div>

        <!-- 4 Kartu Metrik Horisontal Ringkasan -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mt-6 pt-6 border-t border-slate-100">
            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Dana Terkumpul</p>
                <div class="flex items-baseline space-x-1.5 mt-0.5">
                    <p class="text-base sm:text-lg font-black text-brand-600 truncate" title="Rp {{ number_format($verifiedDonationsTotal, 0, ',', '.') }}">
                        Rp {{ number_format($verifiedDonationsTotal, 0, ',', '.') }}
                    </p>
                    <span class="text-xs font-bold text-brand-700">({{ $program->progress_percentage }}%)</span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Target Penggalangan</p>
                <p class="text-base sm:text-lg font-black text-slate-900 mt-0.5 truncate" title="Rp {{ number_format($program->target_amount, 0, ',', '.') }}">
                    Rp {{ number_format($program->target_amount, 0, ',', '.') }}
                </p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sisa Waktu Kampanye</p>
                <p class="text-base sm:text-lg font-black text-indigo-600 mt-0.5">
                    @if ($program->end_date)
                        {{ $program->is_expired ? 'Berakhir' : $program->days_remaining . ' Hari Lagi' }}
                    @else
                        Berkelanjutan
                    @endif
                </p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Transaksi Masuk</p>
                <p class="text-base sm:text-lg font-black text-purple-600 mt-0.5">
                    {{ $program->donations_count }} <span class="text-xs font-normal text-slate-400">Donasi</span>
                </p>
            </div>
        </div>

        <!-- Visual Progress Bar Capaian -->
        <div class="mt-4 space-y-1.5">
            <div class="flex justify-between text-xs text-slate-500">
                <span class="font-medium">Progres Pengumpulan Dana</span>
                <span class="font-bold text-brand-700">{{ $program->progress_percentage }}% dari target</span>
            </div>
            <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                <div class="bg-brand-500 h-full rounded-full transition-all duration-500"
                     style="width: {{ min($program->progress_percentage, 100) }}%"></div>
            </div>
        </div>
    </div>

    <!-- Navigasi Tab Detail Program -->
    <div class="border-b border-slate-200">
        <nav class="flex space-x-6 text-xs sm:text-sm font-semibold">
            <button type="button"
                    @click="activeTab = 'overview'"
                    :class="activeTab === 'overview' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2">
                <x-icon name="info" class="w-4 h-4" />
                <span>Ringkasan & Cerita</span>
            </button>

            <button type="button"
                    @click="activeTab = 'donations'"
                    :class="activeTab === 'donations' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2">
                <x-icon name="heart" class="w-4 h-4" />
                <span>Riwayat Donasi ({{ $donations->count() }})</span>
            </button>

            <button type="button"
                    @click="activeTab = 'finance'"
                    :class="activeTab === 'finance' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2">
                <x-icon name="wallet" class="w-4 h-4" />
                <span>Alokasi & Keuangan ({{ $allocations->count() }})</span>
            </button>

            <button type="button"
                    @click="activeTab = 'updates'"
                    :class="activeTab === 'updates' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2">
                <x-icon name="file-text" class="w-4 h-4" />
                <span>Kabar & Transparansi</span>
            </button>
        </nav>
    </div>

    <!-- TAB 1: RINGKASAN & CERITA PROGRAM -->
    <div x-show="activeTab === 'overview'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Cerita & Deskripsi Lengkap -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Ringkasan Singkat -->
                @if ($program->summary)
                    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                        <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100 flex items-center space-x-2">
                            <x-icon name="bookmark" class="w-4 h-4 text-brand-600" />
                            <span>Ikhtisar Singkat Program</span>
                        </h3>
                        <p class="text-slate-700 text-xs sm:text-sm mt-3 leading-relaxed">
                            {{ $program->summary }}
                        </p>
                    </div>
                @endif

                <!-- Deskripsi Lengkap Kampanye -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100 flex items-center space-x-2">
                        <x-icon name="file-text" class="w-4 h-4 text-brand-600" />
                        <span>Latar Belakang & Deskripsi Lengkap</span>
                    </h3>
                    <div class="text-slate-700 text-xs sm:text-sm mt-4 leading-relaxed space-y-3 whitespace-pre-line">
                        {{ $program->description }}
                    </div>
                </div>
            </div>

            <!-- Kolom Samping: Lembaga & Jadwal -->
            <div class="space-y-6">
                <!-- Jadwal Periode Kampanye -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100 flex items-center space-x-2">
                        <x-icon name="calendar" class="w-4 h-4 text-brand-600" />
                        <span>Periode Pelaksanaan</span>
                    </h3>

                    <dl class="mt-4 divide-y divide-slate-100 text-xs sm:text-sm">
                        <div class="py-2.5 flex justify-between">
                            <dt class="font-medium text-slate-500">Tanggal Dimulai</dt>
                            <dd class="font-bold text-slate-900">{{ $program->start_date ? $program->start_date->format('d M Y') : '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between">
                            <dt class="font-medium text-slate-500">Batas Berakhir</dt>
                            <dd class="font-bold text-slate-900">{{ $program->end_date ? $program->end_date->format('d M Y') : 'Terbuka' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between">
                            <dt class="font-medium text-slate-500">Status Waktu</dt>
                            <dd class="font-bold {{ $program->is_expired ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $program->is_expired ? 'Telah Berakhir' : ($program->days_remaining ? $program->days_remaining . ' Hari Tersisa' : 'Berkelanjutan') }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Informasi Lembaga Pengelola -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100 flex items-center space-x-2">
                        <x-icon name="shield-check" class="w-4 h-4 text-brand-600" />
                        <span>Lembaga Pengampu</span>
                    </h3>

                    <div class="mt-4 space-y-3 text-xs sm:text-sm">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-700 font-extrabold flex items-center justify-center text-sm shrink-0 border border-brand-200">
                                {{ substr($program->organization?->name ?? 'SC', 0, 2) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate">{{ $program->organization?->name }}</p>
                                <p class="text-[11px] text-slate-400">SK: {{ $program->organization?->legal_number ?? 'Resmi Terdaftar' }}</p>
                            </div>
                        </div>

                        <dl class="divide-y divide-slate-100 pt-2 text-xs">
                            <div class="py-2 flex justify-between">
                                <dt class="text-slate-500">Email</dt>
                                <dd class="font-medium text-slate-800">{{ $program->organization?->email ?? '-' }}</dd>
                            </div>
                            <div class="py-2 flex justify-between">
                                <dt class="text-slate-500">Hotline</dt>
                                <dd class="font-medium text-slate-800">{{ $program->organization?->phone ?? '-' }}</dd>
                            </div>
                            <div class="py-2 flex justify-between">
                                <dt class="text-slate-500">Domisili</dt>
                                <dd class="font-medium text-slate-800">{{ $program->organization?->city ?? 'Indonesia' }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('admin.organizations.show', $program->organization_id) }}"
                           class="block text-center w-full py-2 px-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-brand-600 font-bold text-xs border border-slate-200/70 transition-colors">
                            Lihat Profil Lembaga Lengkap &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: RIWAYAT TRANSAKSI DONASI -->
    <div x-show="activeTab === 'donations'" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" style="display: none;">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Donasi Masuk Terkini</h3>
                <p class="text-xs text-slate-500">Daftar transaksi donatur publik dan pendukung kampanye {{ $program->title }}</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-brand-50 text-brand-700 text-xs font-bold border border-brand-200/60">
                Total: {{ $program->donations_count }} Donasi
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Kode Transaksi</th>
                        <th class="py-3 px-4">Donatur</th>
                        <th class="py-3 px-4">Jenis & Metode</th>
                        <th class="py-3 px-4">Nominal Donasi</th>
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($donations as $donation)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-brand-700 text-xs">
                                {{ $donation->donation_code }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900">
                                    {{ $donation->is_anonymous ? 'Hamba Allah (Anonim)' : ($donation->donor_name ?? $donation->user?->name ?? 'Donatur') }}
                                </div>
                                @if (!$donation->is_anonymous && $donation->donor_email)
                                    <p class="text-[11px] text-slate-400">{{ $donation->donor_email }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs">
                                <span class="capitalize font-medium text-slate-700">{{ $donation->type === 'money' ? 'Donasi Uang' : 'Barang' }}</span>
                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $donation->payment?->payment_method ?? 'Transfer' }}</p>
                            </td>
                            <td class="py-3 px-4 font-black text-slate-900">
                                @if ($donation->type === 'money')
                                    Rp {{ number_format($donation->payment?->total_amount ?? 0, 0, ',', '.') }}
                                @else
                                    <span class="text-xs text-indigo-600 font-semibold">{{ $donation->items->count() }} Jenis Barang</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-500">
                                {{ $donation->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($donation->status === 'verified')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Terverifikasi
                                    </span>
                                @elseif ($donation->status === 'pending')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Tertunda
                                    </span>
                                @elseif ($donation->status === 'rejected')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ $donation->status }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500 text-xs">
                                <x-icon name="heart" class="w-8 h-8 mx-auto mb-2 text-slate-300" />
                                <p class="font-semibold text-slate-700">Belum Ada Donasi Masuk</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Transaksi donasi dari donatur publik akan langsung tampil di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3: ALOKASI & PENGELUARAN DANA -->
    <div x-show="activeTab === 'finance'" class="space-y-6" style="display: none;">
        <!-- Ringkasan Alokasi & Pengeluaran -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Dana Dialokasikan</p>
                <p class="text-xl sm:text-2xl font-black text-brand-600 mt-1">
                    Rp {{ number_format($totalAllocatedAmount, 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-slate-400 mt-0.5">Alokasi resmi untuk penyaluran bantuan sosial.</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Beban Operasional</p>
                <p class="text-xl sm:text-2xl font-black text-rose-600 mt-1">
                    Rp {{ number_format($totalExpensesAmount, 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-slate-400 mt-0.5">Pengeluaran pelaksanaan logistik & operasional program.</p>
            </div>
        </div>

        <!-- Tabel Riwayat Alokasi Dana -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Alokasi Dana Penyaluran Program</h3>
                    <p class="text-xs text-slate-500">Pencatatan alokasi dana dari saldo donasi terkumpul ke program bansos spesifik</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">Kode Alokasi</th>
                            <th class="py-3 px-4">Nominal Alokasi</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Tujuan / Keperluan</th>
                            <th class="py-3 px-4">Disetujui Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($allocations as $alloc)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $alloc->allocation_code }}</td>
                                <td class="py-3 px-4 font-black text-brand-600">Rp {{ number_format($alloc->allocated_amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-xs text-slate-500">{{ $alloc->allocation_date->format('d M Y') }}</td>
                                <td class="py-3 px-4 text-slate-700 max-w-xs truncate">{{ $alloc->purpose }}</td>
                                <td class="py-3 px-4 text-slate-800 font-semibold">{{ $alloc->approver?->name ?? 'Admin Keuangan' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 text-xs">
                                    <x-icon name="wallet" class="w-7 h-7 mx-auto mb-1.5 text-slate-300" />
                                    <span>Belum ada alokasi dana yang dicatat untuk program ini.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4: KABAR TERBARU & TRANSPARANSI -->
    <div x-show="activeTab === 'updates'" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6" style="display: none;">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Linimasa Kabar Terbaru & Pembaruan Lapangan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Laporan transparansi berkala kepada para donatur dan masyarakat umum.</p>
            </div>
        </div>

        <!-- Linimasa Kabar Program -->
        <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
            <div class="relative">
                <div class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-brand-500 border-2 border-white ring-2 ring-brand-200"></div>
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/70 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-slate-900">Program Resmi Diluncurkan</h4>
                        <span class="text-[10px] text-slate-400">{{ $program->created_at->format('d M Y, H:i') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Kampanye penggalangan dana "{{ $program->title }}" telah disahkan oleh {{ $program->organization?->name }} dengan target capaian sebesar Rp {{ number_format($program->target_amount, 0, ',', '.') }}.
                    </p>
                </div>
            </div>

            @if ($program->collected_amount > 0)
                <div class="relative">
                    <div class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white ring-2 ring-emerald-200"></div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/70 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-900">Capaian Donasi Terverifikasi</h4>
                            <span class="text-[10px] text-slate-400">{{ now()->format('d M Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Alhamdulillah, per hari ini terkumpul donasi sebesar Rp {{ number_format($verifiedDonationsTotal, 0, ',', '.') }} ({{ $program->progress_percentage }}% dari target) melalui transaksi terverifikasi.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

