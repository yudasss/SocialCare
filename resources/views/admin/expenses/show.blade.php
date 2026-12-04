@extends('layouts.app')

@php
    $pageTitle = 'Rincian Pengeluaran: ' . $expense->expense_code;
    $pageSubtitle = 'Detail transaksi beban kas, verifikasi kwitansi bukti pembayaran fisik, dan status pembukuan mutasi.';
    $breadcrumbs = [
        ['label' => 'Keuangan & Audit', 'url' => route('admin.finances.index')],
        ['label' => 'Pengeluaran Kas', 'url' => route('admin.expenses.index')],
        ['label' => $expense->expense_code, 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6" x-data="{ receiptModalOpen: false }">
    <!-- Flash Messages -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-xs font-bold shadow-xs">
            <div class="flex items-center space-x-2">
                <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-xs font-bold shadow-xs">
            <div class="flex items-center space-x-2">
                <x-icon name="alert-triangle" class="w-4 h-4 text-rose-600 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- Top Action & Navigation Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <a href="{{ route('admin.expenses.index') }}"
           class="inline-flex items-center space-x-2 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Buku Kas &amp; Pengeluaran</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($expense->status === 'pending' && ($user->can('finance.approve') || $user->isSuperAdmin()))
                <form action="{{ route('admin.expenses.approve', $expense) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengeluaran {{ $expense->expense_code }} sebesar Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}? Saldo kas akan langsung terdebit.');">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/20 transition-all cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Setujui Pengeluaran (Debit Kas)</span>
                    </button>
                </form>
            @endif

            @if ($user->can('finance.create') || $user->can('finance.approve') || $user->isSuperAdmin())
                <form action="{{ route('admin.expenses.destroy', $expense) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan pengeluaran {{ $expense->expense_code }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center space-x-1 px-3 py-2 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-colors cursor-pointer">
                        <x-icon name="trash-2" class="w-4 h-4" />
                        <span>Hapus Catatan</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Header Summary Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <div class="flex items-start space-x-4">
                <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center shrink-0">
                    <x-icon name="receipt" class="w-7 h-7" />
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 font-mono">{{ $expense->expense_code }}</h2>
                        @if ($expense->status === 'approved')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                &check; Disetujui (Approved)
                            </span>
                        @elseif ($expense->status === 'pending')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                &bull; Menunggu Persetujuan (Pending)
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                &times; Ditolak (Rejected)
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        Pos Beban: <span class="font-bold text-slate-700">{{ $expense->category?->name ?? 'Operasional Umum' }}</span>
                        @if ($expense->category?->code)
                            <span class="font-mono text-slate-400">({{ $expense->category->code }})</span>
                        @endif
                        &bull; Lembaga: <span class="font-semibold text-slate-700">{{ $expense->organization?->name }}</span>
                    </p>
                </div>
            </div>

            <!-- Total Amount Card -->
            <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-100 lg:text-right shrink-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nominal Pengeluaran Kas</span>
                <p class="text-2xl sm:text-3xl font-black text-rose-600 mt-0.5">
                    Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Tanggal: {{ $expense->expense_date ? $expense->expense_date->translatedFormat('d F Y') : '-' }}
                </p>
            </div>
        </div>

        <!-- Detail Grid Information -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 pt-6">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Dibayarkan Kepada</span>
                <p class="text-sm font-bold text-slate-900">{{ $expense->paid_to }}</p>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Alokasi Program</span>
                @if ($expense->program)
                    <a href="{{ route('admin.programs.show', $expense->program) }}" class="text-sm font-bold text-brand-600 hover:underline">
                        {{ $expense->program->title }}
                    </a>
                @else
                    <p class="text-sm font-medium text-slate-500 italic">Operasional Umum Lembaga</p>
                @endif
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Dicatat Oleh</span>
                <p class="text-sm font-bold text-slate-900">{{ $expense->creator?->name ?? '-' }}</p>
                <p class="text-[11px] text-slate-500">{{ $expense->creator?->email }}</p>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Waktu Pencatatan</span>
                <p class="text-sm font-semibold text-slate-900">{{ $expense->created_at?->translatedFormat('d M Y, H:i') }} WIB</p>
                <p class="text-[11px] text-slate-400">{{ $expense->created_at?->diffForHumans() }}</p>
            </div>
        </div>

        <!-- Uraian / Deskripsi Pengeluaran -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Uraian / Deskripsi Lengkap Pengeluaran</span>
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 text-xs text-slate-700 whitespace-pre-line leading-relaxed font-medium">
                {{ $expense->description }}
            </div>
        </div>
    </div>

    <!-- 2 Column Section: Buku Kas & Bukti Nota -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Kolom Kiri: Mutasi Buku Kas & Transaksi Kas Besar -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                    <div class="flex items-center space-x-2">
                        <x-icon name="book-open" class="w-5 h-5 text-indigo-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Mutasi Buku Kas &amp; Jurnal Ledger</h3>
                    </div>
                    @if ($expense->transaction)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            Terbukukan
                        </span>
                    @endif
                </div>

                @if ($expense->transaction)
                    <div class="space-y-4">
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-slate-500 font-medium">Kode Transaksi Buku Kas</span>
                                <span class="font-mono font-bold text-slate-900 text-xs">{{ $expense->transaction->transaction_code }}</span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs text-slate-500 font-medium">Jenis Mutasi Jurnal</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                    DEBIT (PENGELUARAN)
                                </span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-xs text-slate-500 font-medium">Nominal Mutasi</span>
                                <span class="font-mono font-bold text-rose-700 text-sm">
                                    - Rp {{ number_format((float) $expense->transaction->amount, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                                <span class="text-xs font-bold text-slate-700">Saldo Kas Sesudah Transaksi</span>
                                <span class="font-mono font-black text-slate-900 text-sm">
                                    Rp {{ number_format((float) $expense->transaction->balance_after, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                                <span>Waktu Transaksi Mutasi</span>
                                <span>{{ $expense->transaction->transaction_date ? $expense->transaction->transaction_date->format('d/m/Y H:i') : '-' }}</span>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-500">
                            Transaksi ini telah memotong saldo kas kasir/yayasan dan tercatat permanen pada sistem pembukuan double-entry akuntansi.
                        </p>
                    </div>
                @else
                    <div class="text-center py-8 space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto border border-amber-100">
                            <x-icon name="clock" class="w-6 h-6" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Belum Ada Mutasi Buku Kas</h4>
                            <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                                Beban pengeluaran ini masih berstatus <span class="font-bold text-amber-700">Pending</span>. Saldo kas yayasan belum terpotong sampai pengeluaran disetujui oleh pejabat berwenang.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-100 mt-6">
                <a href="{{ route('admin.finances.index') }}"
                   class="inline-flex items-center space-x-1.5 text-xs font-bold text-brand-600 hover:text-brand-800">
                    <x-icon name="bar-chart-2" class="w-4 h-4" />
                    <span>Lihat Laporan Arus Kas Keseluruhan</span>
                </a>
            </div>
        </div>

        <!-- Kolom Kanan: Berkas Bukti Nota / Kwitansi Pembayaran -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                <div class="flex items-center space-x-2">
                    <x-icon name="image" class="w-5 h-5 text-brand-600" />
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Berkas Bukti Kwitansi / Nota Fisik</h3>
                </div>
                @if ($expense->receipt_file_url)
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Terlampir
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-500">
                        Tidak Ada
                    </span>
                @endif
            </div>

            @if ($expense->receipt_file_url)
                @php
                    $isPdf = str_ends_with(strtolower($expense->receipt_file_url), '.pdf');
                @endphp

                <div class="space-y-4">
                    @if ($isPdf)
                        <div class="bg-slate-50 rounded-2xl p-6 border border-slate-200 text-center space-y-3">
                            <x-icon name="file-text" class="w-12 h-12 text-rose-500 mx-auto" />
                            <div>
                                <p class="text-xs font-bold text-slate-900">Dokumen Nota Fisik (Format PDF)</p>
                                <p class="text-[11px] text-slate-500 font-mono mt-0.5 break-all">{{ basename($expense->receipt_file_path) }}</p>
                            </div>
                            <div class="pt-2">
                                <a href="{{ $expense->receipt_file_url }}" target="_blank"
                                   class="inline-flex items-center space-x-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                                    <x-icon name="external-link" class="w-4 h-4" />
                                    <span>Buka Dokumen PDF di Tab Baru</span>
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="relative group bg-slate-50 rounded-2xl p-2 border border-slate-200 overflow-hidden text-center cursor-pointer"
                             @click="receiptModalOpen = true">
                            <img src="{{ $expense->receipt_file_url }}"
                                 alt="Bukti Nota {{ $expense->expense_code }}"
                                 class="max-h-72 w-auto mx-auto object-contain rounded-xl group-hover:scale-102 transition-transform duration-200">
                            <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded-xl">
                                <span class="px-3 py-1.5 rounded-xl bg-white/90 text-slate-900 text-xs font-bold shadow-md flex items-center space-x-1">
                                    <x-icon name="maximize" class="w-3.5 h-3.5" />
                                    <span>Klik untuk Memperbesar</span>
                                </span>
                            </div>
                        </div>
                    @endif

                    <div class="text-[11px] text-slate-500 flex items-center justify-between">
                        <span>Path Berkas: <code class="font-mono text-slate-700 text-[10px]">{{ $expense->receipt_file_path }}</code></span>
                        <a href="{{ $expense->receipt_file_url }}" target="_blank" class="text-brand-600 hover:underline font-bold">
                            Unduh Nota
                        </a>
                    </div>
                </div>
            @else
                <div class="text-center py-10 space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <x-icon name="file-x" class="w-6 h-6" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-700">Tidak Ada Berkas Bukti Nota</h4>
                        <p class="text-xs text-slate-400 max-w-xs mx-auto mt-1">
                            Pengeluaran ini dicatat tanpa mengunggah salinan nota atau kwitansi fisik.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Lightbox Modal untuk Nota Gambar -->
    @if ($expense->receipt_file_url && !str_ends_with(strtolower($expense->receipt_file_url), '.pdf'))
        <div x-show="receiptModalOpen"
             x-cloak
             class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-4"
             @keydown.escape.window="receiptModalOpen = false">
            <div class="relative max-w-4xl w-full bg-slate-900 rounded-3xl overflow-hidden border border-slate-800 shadow-2xl p-4 space-y-3"
                 @click.away="receiptModalOpen = false">
                <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                    <span class="text-xs font-bold text-slate-300">Pratinjau Nota Kwitansi: {{ $expense->expense_code }}</span>
                    <button type="button" @click="receiptModalOpen = false" class="text-slate-400 hover:text-white p-1">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>
                <div class="flex items-center justify-center max-h-[80vh] overflow-auto p-2">
                    <img src="{{ $expense->receipt_file_url }}"
                         alt="Bukti Nota {{ $expense->expense_code }}"
                         class="max-h-[75vh] w-auto object-contain rounded-xl shadow-lg">
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

