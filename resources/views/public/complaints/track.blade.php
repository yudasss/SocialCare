@extends('layouts.public', [
    'title' => 'Lacak Status Pengaduan',
    'description' => 'Pantau status investigasi dan tindak lanjut laporan pengaduan SocialCare Anda secara transparan.',
])

@section('public-content')
{{-- 1. EDITORIAL HEADER STRIP --}}
<section class="relative overflow-hidden bg-[#fdfbf7] pt-8 pb-10 sm:pt-12 sm:pb-12 border-b border-[#e5dfd4]">
    <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#efe6d6]/70" aria-hidden="true"></div>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/"
                   class="inline-flex items-center space-x-2 min-h-[42px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('public.complaints.create') }}"
                   class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] text-[#0f172a] text-xs font-bold transition-colors">
                    <x-icon name="plus-circle" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Buat Pengaduan Baru</span>
                </a>
            </div>

            <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#0f172a]">
                <x-icon name="ticket" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Lacak Status Tiket</span>
            </span>
        </div>

        <div class="space-y-2">
            <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07]">Transparansi Investigasi</span>
            <h1 class="text-3xl sm:text-4xl font-black text-[#0f172a] tracking-tight leading-tight">
                Status Perkembangan <span class="text-[#f95716]">Pengaduan</span>
            </h1>
            <p class="text-sm sm:text-base text-[#57534e] leading-relaxed max-w-2xl">
                Masukkan nomor tiket aduan beserta email yang digunakan saat melapor untuk memantau hasil tindak lanjut tim pengawas SocialCare.
            </p>
        </div>
    </div>
</section>

{{-- 2. TICKET SEARCH & RESULT AREA --}}
<section class="py-10 sm:py-14 bg-[#f4efe8] min-h-[55vh]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-[#ecfdf5] border border-[#a7f3d0] text-[#065f46] text-xs sm:text-sm font-semibold leading-relaxed flex items-start space-x-2.5">
                <x-icon name="check-circle" class="w-5 h-5 text-[#059669] shrink-0 mt-0.5" aria-hidden="true" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Search Card --}}
        <div class="bg-white p-6 sm:p-8 rounded-[28px] border border-[#e5dfd4] shadow-sm">
            <form action="{{ route('public.complaints.track') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-4 items-end">
                <div class="sm:col-span-2">
                    <label for="ticket_code" class="block text-[11px] font-bold text-[#0f172a] uppercase tracking-wider mb-1.5">
                        Nomor Tiket Aduan
                    </label>
                    <input id="ticket_code"
                           type="text"
                           name="ticket_code"
                           value="{{ $ticketCode }}"
                           required
                           placeholder="Contoh: TKT-202611-00001"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-mono font-bold text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent uppercase transition-all">
                </div>

                <div class="sm:col-span-2">
                    <label for="email" class="block text-[11px] font-bold text-[#0f172a] uppercase tracking-wider mb-1.5">
                        Email Pelapor
                    </label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ $email }}"
                           required
                           placeholder="nama@email.com"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                </div>

                <div>
                    <button type="submit"
                            class="w-full min-h-[44px] py-2.5 px-5 rounded-full text-xs sm:text-sm font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] shadow-sm transition-colors inline-flex items-center justify-center space-x-1.5">
                        <span>Lacak Tiket</span>
                        <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
                    </button>
                </div>
            </form>
        </div>

        {{-- Ticket Result Card --}}
        @if ($complaint)
            <div class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-md overflow-hidden">
                <div class="p-6 sm:p-7 border-b border-[#ebe4d9] flex flex-wrap items-center justify-between gap-3 bg-[#fdfbf7]">
                    <div>
                        <span class="text-[11px] font-mono font-bold text-[#cf3e09] uppercase">Tiket Terverifikasi</span>
                        <h2 class="text-xl sm:text-2xl font-black text-[#0f172a]">{{ $complaint->ticket_code }}</h2>
                    </div>
                    <div>
                        @php
                            $badgeClass = match($complaint->status) {
                                'submitted' => 'bg-amber-100 text-amber-900 border-amber-300',
                                'in_investigation' => 'bg-sky-100 text-sky-900 border-sky-300',
                                'resolved' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
                                'rejected' => 'bg-rose-100 text-rose-900 border-rose-300',
                                default => 'bg-[#efe6d6] text-[#0f172a] border-[#d6c9b4]',
                            };
                        @endphp
                        <span class="px-4 py-1.5 rounded-full text-xs font-bold border {{ $badgeClass }}">
                            {{ $complaint->status_label }}
                        </span>
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-6">
                    <div>
                        <span class="text-[11px] font-bold text-[#57534e] uppercase tracking-wider block mb-1">Subjek Pengaduan</span>
                        <h3 class="text-base sm:text-lg font-extrabold text-[#0f172a]">{{ $complaint->subject }}</h3>
                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-[#efe6d6] text-[#0f172a]">{{ $complaint->category_label }}</span>
                            <span class="text-xs text-[#a8a29e]" aria-hidden="true">&bull;</span>
                            <span class="text-xs text-[#57534e]">Dilaporkan pada {{ $complaint->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
                        </div>
                    </div>

                    <div>
                        <span class="text-[11px] font-bold text-[#57534e] uppercase tracking-wider block mb-1.5">Kronologi yang Dilaporkan</span>
                        <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e5dfd4] text-xs sm:text-sm text-[#44403c] leading-relaxed whitespace-pre-line">
                            {{ $complaint->description }}
                        </div>
                    </div>

                    @if ($complaint->resolution_notes)
                        <div class="p-5 rounded-2xl bg-[#ecfdf5] border border-[#a7f3d0]">
                            <div class="flex items-center space-x-2 mb-2">
                                <x-icon name="check-circle" class="w-5 h-5 text-[#059669]" aria-hidden="true" />
                                <h4 class="text-xs font-black text-[#065f46] uppercase tracking-wider">
                                    Tanggapan Resmi Tim Investigasi
                                </h4>
                            </div>
                            <p class="text-xs sm:text-sm text-[#064e3b] leading-relaxed whitespace-pre-line">
                                {{ $complaint->resolution_notes }}
                            </p>
                            @if ($complaint->resolved_at)
                                <div class="text-[11px] text-[#047857] font-semibold mt-3 pt-2 border-t border-[#a7f3d0]/70">
                                    Diselesaikan pada: {{ $complaint->resolved_at->translatedFormat('d F Y, H:i') }} WIB
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] text-xs text-[#0f172a] leading-relaxed flex items-start space-x-3">
                            <x-icon name="clock" class="w-5 h-5 text-[#cf3e09] shrink-0 mt-0.5" aria-hidden="true" />
                            <div>
                                <strong class="font-bold">Laporan Anda sedang dalam proses penelaahan.</strong>
                                <p class="text-xs text-[#57534e] mt-0.5">Petugas independen yayasan sedang memeriksa bukti dan berkoordinasi dengan pihak terkait. Pembaruan akan dicatat pada halaman ini.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @elseif ($searched)
            <div class="p-8 sm:p-10 text-center bg-white rounded-[28px] border border-[#e5dfd4] shadow-2xs space-y-3">
                <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
                    <x-icon name="x-circle" class="w-6 h-6" aria-hidden="true" />
                </div>
                <h2 class="text-base font-extrabold text-[#0f172a]">Tiket Pengaduan Tidak Ditemukan</h2>
                <p class="text-xs sm:text-sm text-[#57534e] max-w-md mx-auto leading-relaxed">
                    Kombinasi nomor tiket <strong class="text-[#0f172a] font-mono">{{ $ticketCode }}</strong> dan email <strong class="text-[#0f172a]">{{ $email }}</strong> tidak cocok dengan arsip sistem kami. Pastikan nomor tiket dan email yang dimasukkan sudah benar.
                </p>
            </div>
        @endif
    </div>
</section>
@endsection
