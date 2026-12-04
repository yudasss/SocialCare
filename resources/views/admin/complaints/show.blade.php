@extends('layouts.app')

@php
    $pageTitle = 'Rincian Pengaduan ' . $complaint->ticket_code;
    $pageSubtitle = 'Investigasi laporan, jejak kronologi, dan catatan penanganan solusi.';
    $breadcrumbs = [
        ['label' => 'Aspirasi & Aduan', 'url' => route('admin.complaints.index')],
        ['label' => $complaint->ticket_code, 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="max-w-4xl space-y-6">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center space-x-3">
                    <span class="font-mono font-black text-indigo-600 text-sm tracking-wider">{{ $complaint->ticket_code }}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $complaint->status === 'resolved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                        {{ $complaint->status_label }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                        {{ $complaint->category_label }}
                    </span>
                </div>
                <h2 class="text-xl font-black text-slate-900 mt-2">{{ $complaint->subject }}</h2>
            </div>
            <a href="{{ route('admin.complaints.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs hover:bg-slate-200">
                &larr; Kembali
            </a>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50/50">
            <div>
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Pelapor</h4>
                <div class="bg-white p-4 rounded-2xl border border-slate-100 space-y-1.5 text-xs">
                    <p><span class="text-slate-400 font-medium">Nama:</span> <strong class="text-slate-900">{{ $complaint->reporter_name }}</strong></p>
                    <p><span class="text-slate-400 font-medium">Email:</span> <span class="text-indigo-600 font-mono">{{ $complaint->reporter_email }}</span></p>
                    <p><span class="text-slate-400 font-medium">Telepon/WA:</span> <span class="text-slate-700">{{ $complaint->reporter_phone ?: '-' }}</span></p>
                    <p><span class="text-slate-400 font-medium">Waktu Kirim:</span> <span class="text-slate-700">{{ $complaint->created_at->translatedFormat('d F Y, H:i') }} WIB</span></p>
                </div>
            </div>

            <div>
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Penugasan Yayasan</h4>
                <div class="bg-white p-4 rounded-2xl border border-slate-100 space-y-1.5 text-xs">
                    <p><span class="text-slate-400 font-medium">Yayasan Tujuan:</span> <strong class="text-slate-900">{{ $complaint->organization?->name ?: 'Platform SocialCare Global' }}</strong></p>
                    <p><span class="text-slate-400 font-medium">Staf Penangan:</span> <strong class="text-emerald-700">{{ $complaint->handler?->name ?: 'Belum ditugaskan' }}</strong></p>
                    <p><span class="text-slate-400 font-medium">Prioritas:</span> <span class="font-bold text-slate-800">{{ ucfirst($complaint->priority) }}</span></p>
                    <p><span class="text-slate-400 font-medium">Selesai Ditindaklanjuti:</span> <span class="text-slate-700">{{ $complaint->resolved_at ? $complaint->resolved_at->translatedFormat('d F Y, H:i') . ' WIB' : 'Dalam Proses' }}</span></p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Uraian / Kronologi Kejadian</h4>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs leading-relaxed text-slate-800 whitespace-pre-line">
                    {{ $complaint->description }}
                </div>
            </div>

            @if ($complaint->attachment_url)
                <div>
                    <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Lampiran Bukti Foto / Dokumen</h4>
                    <div class="inline-block p-2 rounded-2xl border border-slate-200 bg-white">
                        <a href="{{ $complaint->attachment_url }}" target="_blank" class="flex items-center space-x-2 text-xs font-bold text-indigo-600 hover:underline">
                            <x-icon name="paperclip" class="w-4 h-4" />
                            <span>Buka / Unduh Lampiran Bukti Aduan</span>
                        </a>
                    </div>
                </div>
            @endif

            @if ($complaint->resolution_notes)
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200">
                    <h4 class="text-xs font-bold text-emerald-900 uppercase tracking-wider mb-1">Hasil Solusi / Tanggapan Resmi Staf</h4>
                    <p class="text-xs text-emerald-800 whitespace-pre-line leading-relaxed">{{ $complaint->resolution_notes }}</p>
                </div>
            @endif
        </div>

        <!-- Form Update Penanganan -->
        <div class="p-6 border-t border-slate-100 bg-slate-50/70">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Perbarui Tanggapan & Status Penanganan</h3>
            <form action="{{ route('admin.complaints.update_status', $complaint) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Pengaduan</label>
                        <select name="status" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="submitted" {{ $complaint->status === 'submitted' ? 'selected' : '' }}>Menunggu Tindak Lanjut</option>
                            <option value="in_investigation" {{ $complaint->status === 'in_investigation' ? 'selected' : '' }}>Sedang Diinvestigasi</option>
                            <option value="resolved" {{ $complaint->status === 'resolved' ? 'selected' : '' }}>Selesai Ditindaklanjuti (Solusi)</option>
                            <option value="rejected" {{ $complaint->status === 'rejected' ? 'selected' : '' }}>Ditolak / Laporan Tidak Valid</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Investigasi / Solusi Penyelesaian Transparan</label>
                    <textarea name="resolution_notes" rows="4" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500" placeholder="Tuliskan keterangan investigasi dan langkah penyelesaian...">{{ old('resolution_notes', $complaint->resolution_notes) }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-600/20">
                        Simpan Pembaruan Aduan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

