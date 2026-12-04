@extends('layouts.public', [
    'title' => 'Tanda Terima Donasi Sah - ' . $donation->donation_code,
    'description' => 'Bukti tanda terima digital resmi donasi Anda di platform SocialCare.',
])

@section('public-content')
{{-- 1. EDITORIAL WARM IVORY SUCCESS HEADER --}}
<section class="relative overflow-hidden bg-[#fdfbf7] pt-8 pb-10 sm:pt-12 sm:pb-12 border-b border-[#e5dfd4]">
    <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="/"
               class="inline-flex items-center space-x-2 min-h-[42px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Kembali ke Beranda</span>
            </a>

            <a href="{{ route('public.programs') }}"
               class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold transition-colors">
                <x-icon name="compass" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Jelajahi Program Lain</span>
            </a>
        </div>

        <div class="text-center space-y-3 pt-2">
            <div class="w-16 h-16 rounded-full bg-[#ecfdf5] border border-[#a7f3d0] text-[#059669] flex items-center justify-center mx-auto shadow-xs">
                <x-icon name="check-circle" class="w-9 h-9" aria-hidden="true" />
            </div>

            <span class="inline-flex items-center space-x-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">
                <span>Pembayaran Berhasil &bull; Sah Masuk Kas</span>
            </span>

            <h1 class="text-3xl sm:text-4xl font-black text-[#0f172a] tracking-tight">
                Terima Kasih, <span class="text-[#f95716]">Orang Baik!</span>
            </h1>

            <p class="text-xs sm:text-sm text-[#57534e] max-w-lg mx-auto leading-relaxed">
                Donasi Anda telah terverifikasi secara realtime oleh sistem SocialCare dan langsung tercatat pada buku kas yayasan secara transparan.
            </p>
        </div>
    </div>
</section>

{{-- 2. PRINTABLE RECEIPT CARD --}}
<section class="py-10 sm:py-14 bg-[#f4efe8] min-h-[55vh]">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div id="receipt-card" class="bg-white rounded-[28px] border border-[#e5dfd4] p-6 sm:p-9 space-y-6 shadow-md relative overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-6 border-b border-[#ebe4d9]">
                <div class="flex items-center space-x-3">
                    <x-brand-mark class="w-10 h-10 shrink-0" aria-hidden="true" />
                    <div>
                        <span class="text-[11px] font-mono font-bold text-[#cf3e09] uppercase tracking-widest block">Tanda Terima Digital Resmi</span>
                        <h2 class="text-lg sm:text-xl font-black text-[#0f172a]">SocialCare<span class="text-[#f95716]">.</span> Indonesia</h2>
                        <p class="text-[11px] text-[#57534e]">Platform Manajemen Donasi &amp; Bantuan Sosial</p>
                    </div>
                </div>
                <div class="text-left sm:text-right">
                    <span class="font-mono text-xs font-black text-[#0f172a] bg-[#efe6d6] border border-[#e2d8c7] px-3 py-1 rounded-full inline-block">
                        {{ $donation->donation_code }}
                    </span>
                    <span class="text-[11px] text-[#57534e] mt-1.5 block">
                        {{ $payment->paid_at ? $payment->paid_at->translatedFormat('d F Y, H:i') : now()->translatedFormat('d F Y, H:i') }}
                    </span>
                </div>
            </div>

            <div class="space-y-3 text-xs sm:text-sm">
                <div class="flex justify-between gap-4 py-2 border-b border-[#ebe4d9]/70">
                    <span class="text-[#57534e]">Nama Donatur</span>
                    <strong class="text-[#0f172a] text-right">{{ $donation->is_anonymous ? 'Hamba Allah (Anonim)' : $donation->donor_name }}</strong>
                </div>

                <div class="flex justify-between gap-4 py-2 border-b border-[#ebe4d9]/70">
                    <span class="text-[#57534e]">Program Kebaikan</span>
                    <strong class="text-[#0f172a] text-right max-w-xs">{{ $donation->program?->title ?? 'Donasi Umum' }}</strong>
                </div>

                <div class="flex justify-between gap-4 py-2 border-b border-[#ebe4d9]/70">
                    <span class="text-[#57534e]">Lembaga Penyelenggara</span>
                    <strong class="text-[#0f172a] text-right">{{ $donation->organization?->name ?? 'SocialCare Partner' }}</strong>
                </div>

                <div class="flex justify-between gap-4 py-2 border-b border-[#ebe4d9]/70">
                    <span class="text-[#57534e]">Metode Pembayaran</span>
                    <strong class="text-[#0f172a] uppercase text-right">{{ str_replace('_', ' ', $payment->payment_method) }} (Realtime)</strong>
                </div>

                @if ($payment->gateway_reference)
                    <div class="flex justify-between gap-4 py-2 border-b border-[#ebe4d9]/70">
                        <span class="text-[#57534e]">ID Referensi Gateway</span>
                        <span class="font-mono text-[#0f172a] font-semibold text-right">{{ $payment->gateway_reference }}</span>
                    </div>
                @endif

                <div class="flex justify-between items-baseline pt-4">
                    <span class="text-sm font-black text-[#0f172a]">Total Donasi Sah</span>
                    <span class="text-2xl sm:text-3xl font-black text-[#cf3e09]">
                        Rp {{ number_format($payment->total_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] flex items-center space-x-3 text-xs text-[#57534e]">
                <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                    <x-icon name="shield-check" class="w-4 h-4" />
                </span>
                <p>
                    Kwitansi ini diterbitkan secara otomatis dan sah sebagai bukti pembayaran donasi resmi pada catatan transparansi SocialCare.
                </p>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <button type="button"
                    onclick="window.print()"
                    class="w-full min-h-[46px] py-3 bg-white border border-[#e2d8c7] hover:bg-[#efe6d6] text-[#0f172a] rounded-full text-xs sm:text-sm font-bold shadow-2xs transition-colors flex items-center justify-center space-x-2 cursor-pointer">
                <x-icon name="printer" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Cetak / Simpan PDF</span>
            </button>

            @php
                $waText = urlencode("Alhamdulillah, saya telah berdonasi sebesar Rp " . number_format($payment->total_amount, 0, ',', '.') . " untuk program '" . ($donation->program?->title ?? 'SocialCare') . "'. Mari ikut menebar kebaikan bersama: " . url('/programs/' . ($donation->program?->slug ?? '')));
            @endphp
            <a href="https://api.whatsapp.com/send?text={{ $waText }}"
               target="_blank"
               class="w-full min-h-[46px] py-3 bg-[#cf3e09] hover:bg-[#b83606] text-white rounded-full text-xs sm:text-sm font-extrabold shadow-md shadow-[#cf3e09]/20 transition-colors flex items-center justify-center space-x-2">
                <x-icon name="share-2" class="w-4 h-4" aria-hidden="true" />
                <span>Bagikan Kebaikan ke WhatsApp</span>
            </a>
        </div>
    </div>
</section>
@endsection
