@extends('layouts.app')

@php
    $pageTitle = 'Lembar Penyaluran Bantuan: ' . $distribution->distribution_code;
    $pageSubtitle = 'Rincian transaksi distribusi logistik dan pencairan dana bantuan sosial kepada penerima manfaat.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => route('admin.distributions.index')],
        ['label' => 'Penyaluran Bantuan', 'url' => route('admin.distributions.index')],
        ['label' => $distribution->distribution_code, 'url' => '']
    ];

    $chLabel = match ($distribution->channel) {
        'cash' => 'Tunai Langsung',
        'bank_transfer' => 'Transfer Bank',
        'direct_goods' => 'Barang Langsung',
        'courier' => 'Ekspedisi Kurir',
        default => ucfirst($distribution->channel),
    };
@endphp

@section('dashboard-content')
<div class="space-y-6" x-data="{ photoLightbox: false, activeTab: 'info' }">
    <!-- Header Aksi & Navigasi -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.distributions.index') }}"
           class="inline-flex items-center space-x-2 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Penyaluran</span>
        </a>

        <div class="flex items-center space-x-2">
            <a href="{{ route('admin.distributions.bast', $distribution) }}"
               target="_blank"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl border border-brand-200 text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 transition-colors shadow-xs">
                <x-icon name="printer" class="w-4 h-4 text-brand-600" />
                <span>Buka Dokumen Resmi BAST (Cetak / PDF)</span>
            </a>
        </div>
    </div>

    <!-- Banner Header Transaksi Penyaluran -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center space-x-4">
            <div class="w-16 h-16 rounded-2xl bg-brand-600 text-white font-black text-2xl flex items-center justify-center shrink-0 shadow-md shadow-brand-500/20">
                <x-icon name="truck" class="w-8 h-8" />
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-slate-400 uppercase tracking-wider">{{ $distribution->distribution_code }}</span>

                    <!-- Status Badge -->
                    @if ($distribution->status === 'planned')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            Dijadwalkan (Planned)
                        </span>
                    @elseif ($distribution->status === 'in_transit')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                            Dalam Pengiriman (In Transit)
                        </span>
                    @elseif ($distribution->status === 'completed')
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Selesai Tersalurkan (Completed)
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                            Gagal / Dibatalkan (Failed)
                        </span>
                    @endif

                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                        Kanal: {{ $chLabel }}
                    </span>
                </div>

                <h2 class="text-xl font-black text-slate-900 mt-1">
                    {{ $distribution->application?->beneficiary?->full_name ?? 'Penerima Bantuan' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Petugas Penyalur: <span class="font-bold text-slate-800">{{ $distribution->officer?->name ?? 'Petugas Lapangan' }}</span>
                    &bull; Tanggal Distribusi: {{ $distribution->distribution_date ? $distribution->distribution_date->translatedFormat('d F Y') : '-' }}
                </p>
            </div>
        </div>

        <!-- Kartu Metrik Ringkas -->
        <div class="grid grid-cols-2 gap-3 shrink-0 text-center">
            <div class="bg-indigo-50/70 border border-indigo-200/60 p-3.5 rounded-2xl min-w-[120px]">
                <p class="text-[10px] font-bold text-indigo-800 uppercase tracking-wider">Item Barang</p>
                <p class="text-lg font-black text-indigo-700 mt-0.5">
                    {{ $distribution->items->count() }} Macam
                </p>
            </div>

            <div class="bg-emerald-50/70 border border-emerald-200/60 p-3.5 rounded-2xl min-w-[120px]">
                <p class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">Alokasi Dana</p>
                <p class="text-sm font-black text-emerald-700 mt-1 truncate" title="Rp {{ number_format((float) $distribution->funds->sum('amount'), 0, ',', '.') }}">
                    Rp {{ number_format((float) $distribution->funds->sum('amount'), 0, ',', '.') }}
                </p>
            </div>
        </div>
    </div>

    <!-- Stepper Timeline Alur Penyaluran -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Progres Pelaksanaan Penyaluran</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 relative">
            <!-- Step 1: Penjadwalan -->
            <div class="p-4 rounded-2xl border transition-all
                @if (in_array($distribution->status, ['planned', 'in_transit', 'completed'])) bg-emerald-50/40 border-emerald-200 text-emerald-900 @else bg-slate-50 border-slate-200 text-slate-600 @endif">
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold
                        @if (in_array($distribution->status, ['planned', 'in_transit', 'completed'])) bg-emerald-600 text-white @else bg-slate-200 text-slate-600 @endif">
                        1
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider">Penjadwalan</span>
                </div>
                <p class="text-xs text-slate-600 mt-2">
                    Distribusi dibuat & ditugaskan kepada petugas pelaksana lapangan.
                </p>
                <span class="block text-[11px] font-mono text-slate-400 mt-1">
                    {{ $distribution->distribution_date ? $distribution->distribution_date->translatedFormat('d F Y') : '-' }}
                </span>
            </div>

            <!-- Step 2: Pengiriman / Pelaksanaan -->
            <div class="p-4 rounded-2xl border transition-all
                @if (in_array($distribution->status, ['in_transit', 'completed'])) bg-emerald-50/40 border-emerald-200 text-emerald-900
                @elseif ($distribution->status === 'planned') bg-amber-50/50 border-amber-200 text-amber-900
                @else bg-slate-50 border-slate-200 text-slate-600 @endif">
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold
                        @if (in_array($distribution->status, ['in_transit', 'completed'])) bg-emerald-600 text-white
                        @elseif ($distribution->status === 'planned') bg-amber-500 text-white
                        @else bg-slate-200 text-slate-600 @endif">
                        2
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider">Pengiriman &amp; Penyerahan</span>
                </div>
                <p class="text-xs text-slate-600 mt-2">
                    Proses dispatch barang via {{ $chLabel }} menuju lokasi serah terima.
                </p>
                <span class="block text-[11px] font-semibold text-slate-500 mt-1">
                    Petugas: {{ $distribution->officer?->name ?? 'Belum Ditugaskan' }}
                </span>
            </div>

            <!-- Step 3: BAST & Serah Terima Selesai -->
            <div class="p-4 rounded-2xl border transition-all
                @if ($distribution->status === 'completed') bg-emerald-50/70 border-emerald-300 text-emerald-950
                @elseif ($distribution->status === 'failed') bg-rose-50 border-rose-200 text-rose-900
                @else bg-slate-50 border-slate-200 text-slate-400 @endif">
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold
                        @if ($distribution->status === 'completed') bg-emerald-600 text-white
                        @elseif ($distribution->status === 'failed') bg-rose-600 text-white
                        @else bg-slate-200 text-slate-500 @endif">
                        3
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider">BAST &amp; Serah Terima</span>
                </div>
                <p class="text-xs text-slate-600 mt-2">
                    @if ($distribution->status === 'completed')
                        Bantuan telah diserahkan, foto lapangan diunggah & BAST ditandatangani sah.
                    @elseif ($distribution->status === 'failed')
                        Penyaluran mengalami kendala atau dibatalkan.
                    @else
                        Menunggu serah terima lapangan dan konfirmasi BAST dari penerima.
                    @endif
                </p>
                <span class="block text-[11px] font-semibold mt-1
                    @if ($distribution->status === 'completed') text-emerald-700 @else text-slate-400 @endif">
                    @if ($distribution->status === 'completed') &check; Tersalurkan Penuh @else Belum Selesai @endif
                </span>
            </div>
        </div>
    </div>

    <!-- Layout Grid 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Mustahik, Rincian Barang & Dana (2 Bagian) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 1. Identitas Mustahik & Pengajuan Bantuan Terkait -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="user-check" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Penerima Bantuan & Pengajuan</h3>
                    </div>
                    @if ($distribution->application && $distribution->application->beneficiary)
                        <a href="{{ route('admin.beneficiaries.show', $distribution->application->beneficiary) }}" class="text-xs font-bold text-brand-600 hover:underline">
                            Profil Mustahik &rarr;
                        </a>
                    @endif
                </div>

                @if ($distribution->application && $distribution->application->beneficiary)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nama Lengkap Penerima</span>
                            <span class="font-bold text-slate-900 text-sm">{{ $distribution->application->beneficiary->full_name }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Induk Kependudukan (NIK)</span>
                            <span class="font-mono font-bold text-slate-800">{{ $distribution->application->beneficiary->nik }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Kartu Keluarga (KK)</span>
                            <span class="font-mono font-bold text-slate-800">{{ $distribution->application->beneficiary->family_card_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Telepon / WhatsApp</span>
                            <span class="font-bold text-slate-800">{{ $distribution->application->beneficiary->phone_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Program Donasi</span>
                            <span class="font-semibold text-slate-900">
                                {{ $distribution->application->donationProgram?->title ?? $distribution->application->donationProgram?->name ?? 'Bantuan Sosial Umum' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Kode Berkas Pengajuan</span>
                            <a href="{{ route('admin.applications.show', $distribution->application) }}" class="font-mono font-bold text-brand-600 hover:underline">
                                {{ $distribution->application->application_code }}
                            </a>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-slate-400 block text-[11px]">Alamat Pengantaran / Domisili</span>
                            <span class="font-medium text-slate-800 leading-relaxed">
                                {{ $distribution->application->beneficiary->address }}
                                @if ($distribution->application->beneficiary->rt_rw) (RT/RW: {{ $distribution->application->beneficiary->rt_rw }}) @endif
                                @if ($distribution->application->beneficiary->village) , Kel. {{ $distribution->application->beneficiary->village }} @endif
                                @if ($distribution->application->beneficiary->district) , Kec. {{ $distribution->application->beneficiary->district }} @endif
                                @if ($distribution->application->beneficiary->city) , {{ $distribution->application->beneficiary->city }} @endif
                            </span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Data penerima bantuan tidak tersedia.</p>
                @endif
            </div>

            <!-- 2. Rincian Barang Bantuan yang Disalurkan (Logistik) -->
            @if ($distribution->items->isNotEmpty())
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="package" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Item Barang Logistik yang Diserahkan</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                    <th class="py-2.5 px-3">Nama Barang</th>
                                    <th class="py-2.5 px-3 text-right">Jumlah</th>
                                    <th class="py-2.5 px-3">Satuan</th>
                                    <th class="py-2.5 px-3">Alokasi Gudang Donasi</th>
                                    <th class="py-2.5 px-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($distribution->items as $item)
                                    <tr>
                                        <td class="py-2.5 px-3 font-bold text-slate-800">{{ $item->item_name }}</td>
                                        <td class="py-2.5 px-3 text-right font-black text-slate-900">{{ number_format((float) $item->quantity, 0) }}</td>
                                        <td class="py-2.5 px-3 text-slate-600 font-semibold">{{ $item->unit }}</td>
                                        <td class="py-2.5 px-3 text-slate-500">
                                            @if ($item->donationItem)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                    Gudang: {{ $item->donationItem->item_name }}
                                                </span>
                                            @else
                                                <span class="text-slate-400 text-[11px]">-</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-500">{{ $item->notes ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- 3. Rincian Dana Tunai / Transfer yang Disalurkan -->
            @if ($distribution->funds->isNotEmpty())
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="banknote" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Pencairan Dana Bantuan</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                    <th class="py-2.5 px-3">Nominal Pencairan</th>
                                    <th class="py-2.5 px-3">Metode Penyerahan</th>
                                    <th class="py-2.5 px-3">Nomor Referensi / Resi Bank</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($distribution->funds as $fund)
                                    <tr>
                                        <td class="py-2.5 px-3 font-black text-emerald-700 text-sm">
                                            Rp {{ number_format((float) $fund->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 capitalize font-semibold text-slate-800">
                                            {{ $fund->payment_method === 'cash' ? 'Tunai Langsung' : 'Transfer Rekening Bank' }}
                                        </td>
                                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700">
                                            {{ $fund->disbursement_reference ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- 4. Catatan Khusus Penyaluran -->
            @if ($distribution->notes)
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-2">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Catatan Lapangan & Kondisi Serah Terima</h3>
                    <p class="text-xs text-slate-700 p-3 bg-slate-50 rounded-2xl border border-slate-200 leading-relaxed italic">
                        "{{ $distribution->notes }}"
                    </p>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Bukti Lapangan, Tanda Tangan Digital, Form Update Status -->
        <div class="space-y-6">
            <!-- 5. Foto Dokumentasi Serah Terima Lapangan -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="camera" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Foto Serah Terima Lapangan</h3>
                    </div>
                    @if ($distribution->handover_proof_url)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            &check; Terlampir
                        </span>
                    @endif
                </div>

                @if ($distribution->handover_proof_url)
                    <div class="space-y-2">
                        <button type="button"
                                @click="photoLightbox = true"
                                class="w-full block aspect-video rounded-2xl overflow-hidden border border-slate-200 shadow-xs hover:opacity-90 transition-opacity cursor-pointer group relative">
                            <img src="{{ $distribution->handover_proof_url }}" alt="Bukti Serah Terima" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold space-x-1.5">
                                <x-icon name="maximize-2" class="w-4 h-4" />
                                <span>Perbesar Foto</span>
                            </div>
                        </button>
                        <p class="text-[10px] text-slate-400 text-center">Klik foto untuk membuka lightbox resolusi penuh</p>
                    </div>
                @else
                    <div class="py-6 text-center text-slate-400 text-xs">
                        <x-icon name="image" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                        <p>Foto dokumentasi serah terima belum diunggah.</p>
                    </div>
                @endif
            </div>

            <!-- 6. Tanda Tangan Penerima Bantuan (BAST Digital) -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="pen-tool" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Tanda Tangan Penerima (BAST)</h3>
                    </div>
                    @if ($distribution->recipient_signature_url)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            &check; Sah
                        </span>
                    @endif
                </div>

                @if ($distribution->recipient_signature_url)
                    <div class="space-y-2">
                        <div class="aspect-video bg-slate-50 rounded-2xl overflow-hidden border border-slate-200 p-2 flex items-center justify-center">
                            <img src="{{ $distribution->recipient_signature_url }}" alt="Tanda Tangan Penerima" class="max-h-full max-w-full object-contain">
                        </div>
                        <p class="text-[10px] text-slate-500 text-center font-serif">
                            Tertanda: <span class="font-bold text-slate-900">{{ $distribution->application?->beneficiary?->full_name }}</span>
                        </p>
                    </div>
                @else
                    <div class="py-6 text-center text-slate-400 text-xs">
                        <x-icon name="file-text" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                        <p>Tanda tangan atau lembar fisik belum diunggah.</p>
                    </div>
                @endif
            </div>

            <!-- 7. Form Cepat Pembaruan Status, Bukti Foto & Tanda Tangan Digital -->
            @if (auth()->check() && (auth()->user()->can('distributions.confirm') || auth()->user()->can('distributions.proof_upload') || auth()->user()->isSuperAdmin()))
                <div class="bg-white rounded-3xl p-6 border-2 border-brand-200 shadow-md space-y-4"
                     x-data="distributionUpdater()">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <x-icon name="edit-3" class="w-4 h-4 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Konfirmasi Serah Terima & BAST</h3>
                    </div>

                    <form action="{{ route('admin.distributions.update_status', $distribution) }}"
                          method="POST"
                          enctype="multipart/form-data"
                          @submit="prepareSubmit"
                          class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Status Alur Penyaluran <span class="text-rose-500">*</span>
                            </label>
                            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="planned" {{ $distribution->status === 'planned' ? 'selected' : '' }}>Dijadwalkan (Planned)</option>
                                <option value="in_transit" {{ $distribution->status === 'in_transit' ? 'selected' : '' }}>Dalam Pengiriman (In Transit)</option>
                                <option value="completed" {{ $distribution->status === 'completed' ? 'selected' : '' }}>Selesai Tersalurkan (Completed)</option>
                                <option value="failed" {{ $distribution->status === 'failed' ? 'selected' : '' }}>Gagal / Dibatalkan (Failed)</option>
                            </select>
                        </div>

                        <!-- Unggah Foto Serah Terima -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Foto Bukti Serah Terima Lapangan
                            </label>
                            <input type="file"
                                   name="handover_proof"
                                   accept="image/jpeg,image/png,image/jpg,.pdf"
                                   class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-600 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-brand-50 file:text-brand-700">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Format: JPG, PNG, atau PDF (Maks. 5MB)</span>
                        </div>

                        <!-- Tanda Tangan: Pilihan Tab Canvas vs Upload File -->
                        <div class="space-y-2 pt-1 border-t border-slate-100">
                            <div class="flex items-center justify-between">
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                                    Tanda Tangan Penerima BAST
                                </label>
                                <div class="inline-flex rounded-lg p-0.5 bg-slate-100 text-[10px] font-bold">
                                    <button type="button"
                                            @click="sigMode = 'pad'"
                                            :class="sigMode === 'pad' ? 'bg-white text-brand-700 shadow-xs' : 'text-slate-500'"
                                            class="px-2 py-0.5 rounded-md transition-all">
                                        Canvas Digital
                                    </button>
                                    <button type="button"
                                            @click="sigMode = 'upload'"
                                            :class="sigMode === 'upload' ? 'bg-white text-brand-700 shadow-xs' : 'text-slate-500'"
                                            class="px-2 py-0.5 rounded-md transition-all">
                                        Upload Berkas
                                    </button>
                                </div>
                            </div>

                            <!-- Opsi A: Signature Pad via Canvas -->
                            <div x-show="sigMode === 'pad'" class="space-y-1.5">
                                <div class="relative bg-white border border-slate-300 rounded-xl overflow-hidden touch-none">
                                    <canvas x-ref="canvas"
                                            width="320"
                                            height="140"
                                            @mousedown="startDrawing"
                                            @mousemove="draw"
                                            @mouseup="stopDrawing"
                                            @mouseleave="stopDrawing"
                                            @touchstart.prevent="startTouchDrawing"
                                            @touchmove.prevent="touchDraw"
                                            @touchend.prevent="stopDrawing"
                                            class="w-full h-[140px] bg-slate-50 cursor-crosshair">
                                    </canvas>
                                    <div x-show="!hasDrawn" class="absolute inset-0 flex items-center justify-center pointer-events-none text-slate-400 text-xs italic">
                                        Bubuhkan tanda tangan penerima di sini
                                    </div>
                                </div>

                                <div class="flex items-center justify-between">
                                    <button type="button"
                                            @click="clearCanvas"
                                            class="text-[10px] font-bold text-rose-600 hover:text-rose-700 underline">
                                        Hapus / Ulangi
                                    </button>
                                    <span class="text-[10px] text-slate-400 italic">Dapat menggunakan sentuhan jari di layar HP/tablet</span>
                                </div>

                                <input type="hidden" name="recipient_signature_base64" x-ref="signatureBase64Input">
                            </div>

                            <!-- Opsi B: Upload Berkas Biasa -->
                            <div x-show="sigMode === 'upload'" class="space-y-1">
                                <input type="file"
                                       name="recipient_signature"
                                       accept="image/jpeg,image/png,image/jpg"
                                       class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-600 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-brand-50 file:text-brand-700">
                                <span class="text-[10px] text-slate-400 block">Unggah foto atau scan tanda tangan mustahik.</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Catatan Lapangan
                            </label>
                            <textarea name="notes" rows="2" placeholder="Catatan kondisi serah terima..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white">{{ old('notes', $distribution->notes) }}</textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all cursor-pointer">
                            Simpan Perubahan & Konfirmasi Penyaluran
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Lightbox Modal Foto Lapangan -->
    <div x-show="photoLightbox"
         x-transition.opacity
         style="display: none;"
         class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="relative max-w-4xl w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-800 shadow-2xl"
             @click.away="photoLightbox = false">
            <div class="flex items-center justify-between p-3 border-b border-slate-800">
                <span class="text-xs font-bold text-slate-300">Dokumentasi Serah Terima - {{ $distribution->distribution_code }}</span>
                <button type="button" @click="photoLightbox = false" class="text-slate-400 hover:text-white p-1">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>
            <div class="p-4 flex items-center justify-center max-h-[80vh] overflow-auto">
                @if ($distribution->handover_proof_url)
                    <img src="{{ $distribution->handover_proof_url }}" alt="Dokumentasi Serah Terima" class="max-h-[72vh] w-auto object-contain rounded-lg">
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function distributionUpdater() {
    return {
        sigMode: 'pad',
        isDrawing: false,
        hasDrawn: false,
        ctx: null,

        init() {
            this.$nextTick(() => {
                const canvas = this.$refs.canvas;
                if (canvas) {
                    this.ctx = canvas.getContext('2d');
                    this.ctx.strokeStyle = '#0f172a';
                    this.ctx.lineWidth = 2.5;
                    this.ctx.lineCap = 'round';
                    this.ctx.lineJoin = 'round';
                }
            });
        },

        startDrawing(e) {
            this.isDrawing = true;
            this.hasDrawn = true;
            const rect = this.$refs.canvas.getBoundingClientRect();
            this.ctx.beginPath();
            this.ctx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
        },

        draw(e) {
            if (!this.isDrawing) return;
            const rect = this.$refs.canvas.getBoundingClientRect();
            this.ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
            this.ctx.stroke();
        },

        stopDrawing() {
            this.isDrawing = false;
        },

        startTouchDrawing(e) {
            if (e.touches.length === 1) {
                this.isDrawing = true;
                this.hasDrawn = true;
                const rect = this.$refs.canvas.getBoundingClientRect();
                const touch = e.touches[0];
                this.ctx.beginPath();
                this.ctx.moveTo(touch.clientX - rect.left, touch.clientY - rect.top);
            }
        },

        touchDraw(e) {
            if (!this.isDrawing || e.touches.length !== 1) return;
            const rect = this.$refs.canvas.getBoundingClientRect();
            const touch = e.touches[0];
            this.ctx.lineTo(touch.clientX - rect.left, touch.clientY - rect.top);
            this.ctx.stroke();
        },

        clearCanvas() {
            if (this.ctx && this.$refs.canvas) {
                this.ctx.clearRect(0, 0, this.$refs.canvas.width, this.$refs.canvas.height);
                this.hasDrawn = false;
                if (this.$refs.signatureBase64Input) {
                    this.$refs.signatureBase64Input.value = '';
                }
            }
        },

        prepareSubmit(e) {
            if (this.sigMode === 'pad' && this.hasDrawn && this.$refs.canvas) {
                const dataUrl = this.$refs.canvas.toDataURL('image/png');
                if (this.$refs.signatureBase64Input) {
                    this.$refs.signatureBase64Input.value = dataUrl;
                }
            }
        }
    }
}
</script>
@endsection
