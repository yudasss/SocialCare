@extends('layouts.public', [
    'title' => 'Instruksi Pembayaran Donasi - ' . $donation->donation_code,
    'description' => 'Selesaikan pembayaran donasi realtime Anda melalui Midtrans Snap atau metode pembayaran resmi SocialCare.',
])

@section('public-content')
@if (! empty($payload['token']))
    <script type="text/javascript"
            src="{{ config('payment.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('payment.midtrans.client_key') }}"></script>
@endif

<div x-data="{
    reference: '{{ $payment->gateway_reference ?: $donation->donation_code }}',
    donationCode: '{{ $donation->donation_code }}',
    paymentStatus: '{{ $payment->payment_status }}',
    copied: false,
    isPolling: true,
    secondsLeft: {{ max(0, now()->diffInSeconds($payment->expired_at ?? now()->addMinutes(15), false)) }},
    timerInterval: null,
    pollInterval: null,
    snapToken: '{{ $payload['token'] ?? '' }}',
    snapRedirectUrl: '{{ $payload['redirect_url'] ?? '' }}',
    isMidtrans: {{ ($payment->payment_gateway === 'midtrans' && ! empty($payload['token'])) ? 'true' : 'false' }},
    payWithSnap() {
        if (this.snapToken && typeof window.snap !== 'undefined') {
            window.snap.pay(this.snapToken, {
                onSuccess: (result) => {
                    window.location.href = `/donations/${this.donationCode}/success`;
                },
                onPending: (result) => {
                    // Polling otomatis akan menangkap status lunas
                },
                onError: (result) => {
                    console.warn('Midtrans payment error:', result);
                },
                onClose: () => {
                    // Pengguna menutup dialog snap
                }
            });
        } else if (this.snapRedirectUrl) {
            window.open(this.snapRedirectUrl, '_blank');
        }
    },
    init() {
        this.timerInterval = setInterval(() => {
            if (this.secondsLeft > 0) {
                this.secondsLeft--;
            } else {
                clearInterval(this.timerInterval);
            }
        }, 1000);

        this.pollInterval = setInterval(() => {
            if (!this.isPolling) return;
            fetch(`/api/v1/payments/${this.reference}/status`)
                .then(res => res.json())
                .then(res => {
                    if (res.data && res.data.is_settled) {
                        this.isPolling = false;
                        clearInterval(this.pollInterval);
                        window.location.href = `/donations/${this.donationCode}/success`;
                    }
                })
                .catch(() => {});
        }, 3000);

        if (this.isMidtrans && this.snapToken) {
            setTimeout(() => {
                this.payWithSnap();
            }, 800);
        }
    },
    copyText(text) {
        navigator.clipboard.writeText(text);
        this.copied = true;
        setTimeout(() => this.copied = false, 2500);
    },
    formatTimer(sec) {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    },
    simulatePay() {
        fetch(`/api/v1/payments/${this.reference}/simulate`, { method: 'POST', headers: { 'Content-Type': 'application/json' } })
            .then(res => res.json())
            .then(() => {
                window.location.href = `/donations/${this.donationCode}/success`;
            });
    }
}">
    {{-- 1. EDITORIAL WARM IVORY HEADER STRIP --}}
    <section class="relative overflow-hidden bg-[#fdfbf7] pt-8 pb-10 sm:pt-10 sm:pb-12 border-b border-[#e5dfd4]">
        <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $donation->program ? route('public.programs.show', ['slug' => $donation->program->slug]) : route('public.programs') }}"
                       class="inline-flex items-center space-x-2 min-h-[42px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                        <span>Kembali ke Program</span>
                    </a>
                    <a href="/"
                       class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold transition-colors">
                        <x-icon name="home" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                        <span>Beranda</span>
                    </a>
                </div>

                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Menunggu Pembayaran Realtime</span>
                </span>
            </div>

            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07]">Tagihan Resmi SocialCare</span>
                    <h1 class="text-2xl sm:text-4xl font-black text-[#0f172a] tracking-tight leading-tight">
                        Selesaikan Pembayaran <span class="text-[#f95716]">Donasi</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-[#57534e] max-w-xl">
                        Lakukan pembayaran sebelum batas waktu berakhir. Halaman ini otomatis memeriksa status dan memverifikasi donasi Anda secara instan.
                    </p>
                </div>

                <div class="inline-flex items-center space-x-2.5 px-5 py-3 rounded-full bg-[#0f172a] text-white font-mono text-sm font-bold shadow-sm self-start md:self-auto shrink-0">
                    <x-icon name="clock" class="w-4 h-4 text-[#f95716]" aria-hidden="true" />
                    <span class="text-xs uppercase tracking-wider text-white/80 font-sans">Sisa Waktu:</span>
                    <span x-text="formatTimer(secondsLeft)" class="text-[#f95716] text-base font-black"></span>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. SPLIT WORKSPACE: ORANGE INVOICE SUMMARY + PAYMENT PANEL --}}
    <section class="py-10 sm:py-14 bg-[#f4efe8] min-h-[58vh]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- LEFT SIDEBAR: Burnt-Orange Invoice Summary --}}
                <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                    <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-7 shadow-xl shadow-[#cf3e09]/20 overflow-hidden space-y-5">
                        <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                        <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                        <div class="relative z-10 space-y-5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/90">Total Tagihan Donasi</span>
                                <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center" aria-hidden="true">
                                    <x-icon name="receipt" class="w-4 h-4 text-white" />
                                </span>
                            </div>

                            <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4 space-y-1">
                                <span class="text-[11px] font-semibold text-white/85 block">Nominal Pembayaran</span>
                                <p class="text-2xl sm:text-3xl font-black tracking-tight leading-none">
                                    Rp {{ number_format($payment->total_amount, 0, ',', '.') }}
                                </p>
                            </div>

                            <div class="space-y-2.5 text-xs border-t border-white/20 pt-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-white/80">Kode Donasi</span>
                                    <strong class="font-mono font-black text-white">{{ $donation->donation_code }}</strong>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-white/80">Metode</span>
                                    <strong class="uppercase font-bold text-white">{{ str_replace('_', ' ', $payment->payment_method) }}</strong>
                                </div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-white/80 shrink-0">Program</span>
                                    <strong class="font-bold text-white text-right">{{ $donation->program?->title ?? 'Program Kebaikan' }}</strong>
                                </div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-white/80 shrink-0">Lembaga</span>
                                    <strong class="font-bold text-white text-right">{{ $donation->organization?->name ?? 'SocialCare Partner' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#fdfbf7] rounded-[24px] border border-[#e5dfd4] p-6 space-y-3 text-xs text-[#57534e]">
                        <div class="flex items-center space-x-2 text-[#0f172a] font-black text-sm">
                            <x-icon name="refresh-cw" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                            <span>Verifikasi Otomatis Aktif</span>
                        </div>
                        <p class="leading-relaxed">
                            Jangan tutup halaman ini setelah pembayaran berhasil — sistem memeriksa status transaksi setiap 3 detik dan akan langsung menerbitkan kwitansi resmi Anda.
                        </p>
                    </div>
                </aside>

                {{-- RIGHT COLUMN: PAYMENT METHOD PANEL --}}
                <div class="lg:col-span-8">
                    <div class="bg-white rounded-[28px] border border-[#e5dfd4] p-6 sm:p-9 space-y-6 shadow-sm">

                        {{-- MIDTRANS SNAP PAYMENT CARD --}}
                        @if ($payment->payment_gateway === 'midtrans' && ! empty($payload['token']))
                            <div class="p-6 sm:p-8 rounded-[24px] bg-[#fdfbf7] border-2 border-[#cf3e09]/30 text-center space-y-5">
                                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#cf3e09] text-white shadow-lg shadow-[#cf3e09]/20 mx-auto">
                                    <x-icon name="credit-card" class="w-7 h-7" aria-hidden="true" />
                                </div>
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#c83b07] block">Pembayaran Terpadu Midtrans Snap</span>
                                    <h2 class="text-xl font-black text-[#0f172a]">Pembayaran Online Siap Diproses</h2>
                                    <p class="text-xs sm:text-sm text-[#57534e] max-w-md mx-auto leading-relaxed">
                                        Dukungan pembayaran instan melalui <strong>QRIS (GoPay, OVO, DANA, ShopeePay, BCA)</strong>, <strong>E-Wallet</strong>, dan <strong>Virtual Account Bank</strong>.
                                    </p>
                                </div>

                                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-1">
                                    <button type="button"
                                            @click="payWithSnap()"
                                            class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center space-x-2 px-7 py-3 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white font-extrabold text-sm shadow-lg shadow-[#cf3e09]/25 transition-all cursor-pointer">
                                        <x-icon name="sparkles" class="w-4 h-4" aria-hidden="true" />
                                        <span>Buka Pembayaran (Pop-up Snap)</span>
                                    </button>

                                    @if (! empty($payload['redirect_url']))
                                        <a href="{{ $payload['redirect_url'] }}" target="_blank"
                                           class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center space-x-2 px-6 py-3 rounded-full bg-white border border-[#e2d8c7] hover:bg-[#efe6d6] text-[#0f172a] font-bold text-xs shadow-2xs transition-all">
                                            <span>Buka di Tab Baru</span>
                                            <x-icon name="external-link" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                                        </a>
                                    @endif
                                </div>

                                @if (! config('payment.midtrans.is_production'))
                                    <div class="pt-4 border-t border-[#ebe4d9] text-xs text-[#57534e] space-y-1.5">
                                        <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-900 font-bold text-[11px]">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                            <span>Mode Midtrans Sandbox Aktif</span>
                                        </span>
                                        <p class="leading-relaxed">
                                            Untuk uji pelunasan tanpa uang asli: klik tombol di atas lalu pilih metode pembayaran, dan selesaikan transaksi melalui <a href="https://simulator.sandbox.midtrans.com/" target="_blank" class="text-[#cf3e09] underline font-bold">Midtrans Payment Simulator</a>.
                                        </p>
                                    </div>
                                @endif
                            </div>

                        {{-- CHANNEL 1: QRIS --}}
                        @elseif ($payment->payment_method === 'qris')
                            <div class="text-center space-y-4">
                                <div class="inline-block p-5 rounded-3xl bg-[#fdfbf7] border border-[#e2d8c7]">
                                    @if (! empty($payload['qr_url']))
                                        <img src="{{ $payload['qr_url'] }}" alt="Kode QRIS SocialCare" class="w-56 h-56 mx-auto rounded-xl">
                                    @else
                                        <div class="w-56 h-56 flex flex-col items-center justify-center bg-white rounded-2xl border border-[#ebe4d9]">
                                            <x-icon name="qr-code" class="w-20 h-20 text-[#cf3e09]" />
                                            <span class="text-xs text-[#57534e] font-bold mt-2">Kode QRIS Terbit</span>
                                        </div>
                                    @endif
                                </div>

                                <div>
                                    <span class="text-xs sm:text-sm font-black text-[#0f172a] block">Pindai QRIS Menggunakan Aplikasi Bank atau E-Wallet Apa Saja</span>
                                    <p class="text-xs text-[#57534e] mt-0.5">BCA Mobile, Livin Mandiri, BRImo, BNI Mobile, GoPay, OVO, ShopeePay, DANA, LinkAja</p>
                                </div>

                                @if (! empty($payload['qr_url']))
                                    <a href="{{ $payload['qr_url'] }}" download="QRIS-SocialCare-{{ $donation->donation_code }}.png"
                                       class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-full text-xs font-bold text-[#0f172a] bg-[#efe6d6] hover:bg-[#e5d6be] transition-colors">
                                        <x-icon name="download" class="w-4 h-4 text-[#cf3e09]" />
                                        <span>Unduh Gambar QRIS</span>
                                    </a>
                                @endif
                            </div>

                        {{-- CHANNEL 2: VIRTUAL ACCOUNT --}}
                        @elseif (str_contains($payment->payment_method, '_va'))
                            <div class="space-y-4 text-center">
                                <div class="p-6 sm:p-8 rounded-3xl bg-[#fdfbf7] border border-[#e2d8c7] space-y-3">
                                    <span class="text-xs text-[#57534e] font-bold uppercase tracking-wider block">
                                        Nomor Virtual Account ({{ $payload['bank_code'] ?? 'Bank' }})
                                    </span>
                                    <div class="text-2xl sm:text-3xl font-mono font-black text-[#0f172a] tracking-wider">
                                        {{ $payload['va_number'] ?? '88081234567890' }}
                                    </div>
                                    <div class="pt-1">
                                        <button type="button"
                                                @click="copyText('{{ $payload['va_number'] ?? '' }}')"
                                                class="inline-flex items-center space-x-1.5 min-h-[42px] px-5 py-2 rounded-full text-xs font-extrabold transition-all cursor-pointer"
                                                :class="copied ? 'bg-emerald-600 text-white' : 'bg-[#cf3e09] hover:bg-[#b83606] text-white'">
                                            <x-icon name="copy" class="w-4 h-4" />
                                            <span x-text="copied ? 'Berhasil Disalin!' : 'Salin Nomor Virtual Account'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                        {{-- CHANNEL 3: E-WALLET --}}
                        @elseif (in_array($payment->payment_method, ['gopay', 'shopeepay']))
                            <div class="text-center space-y-4">
                                <div class="p-6 sm:p-8 rounded-3xl bg-[#fdfbf7] border border-[#e2d8c7] space-y-3">
                                    <x-icon name="wallet" class="w-12 h-12 text-[#cf3e09] mx-auto" />
                                    <h2 class="text-base font-black text-[#0f172a]">Pembayaran via {{ strtoupper($payment->payment_method) }}</h2>
                                    <p class="text-xs text-[#57534e]">Tekan tombol di bawah untuk membuka aplikasi {{ strtoupper($payment->payment_method) }} di ponsel Anda.</p>
                                    @if (! empty($payload['deep_link']))
                                        <a href="{{ $payload['deep_link'] }}"
                                           class="inline-flex items-center space-x-1.5 px-6 py-3 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs font-extrabold shadow-sm">
                                            <span>Buka Aplikasi {{ strtoupper($payment->payment_method) }}</span>
                                        </a>
                                    @endif
                                </div>
                            </div>

                        {{-- CHANNEL 4: TRANSFER MANUAL --}}
                        @else
                            <div class="space-y-4">
                                <div class="flex items-center space-x-2.5 border-b border-[#ebe4d9] pb-3">
                                    <span class="w-7 h-7 rounded-full bg-[#cf3e09] text-white flex items-center justify-center shrink-0">
                                        <x-icon name="landmark" class="w-3.5 h-3.5" />
                                    </span>
                                    <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Transfer Rekening Resmi Yayasan</h2>
                                </div>
                                <p class="text-xs text-[#57534e]">Silakan transfer tepat sesuai nominal tagihan (termasuk 3 digit kode unik) ke salah satu rekening resmi berikut:</p>
                                <div class="space-y-3">
                                    <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] flex items-center justify-between gap-3">
                                        <div>
                                            <span class="font-bold text-xs text-[#0f172a]">Bank Central Asia (BCA)</span>
                                            <p class="font-mono text-base font-black text-[#cf3e09] mt-0.5">8420-192-881</p>
                                            <p class="text-[11px] text-[#57534e]">a.n. Yayasan SocialCare Indonesia</p>
                                        </div>
                                        <button type="button" @click="copyText('8420192881')" class="px-4 py-2 rounded-full bg-[#efe6d6] hover:bg-[#e5d6be] text-xs text-[#0f172a] font-bold cursor-pointer transition-colors">
                                            Salin
                                        </button>
                                    </div>
                                    <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] flex items-center justify-between gap-3">
                                        <div>
                                            <span class="font-bold text-xs text-[#0f172a]">Bank Mandiri</span>
                                            <p class="font-mono text-base font-black text-[#cf3e09] mt-0.5">137-00-1928374-1</p>
                                            <p class="text-[11px] text-[#57534e]">a.n. Yayasan SocialCare Indonesia</p>
                                        </div>
                                        <button type="button" @click="copyText('1370019283741')" class="px-4 py-2 rounded-full bg-[#efe6d6] hover:bg-[#e5d6be] text-xs text-[#0f172a] font-bold cursor-pointer transition-colors">
                                            Salin
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Step by Step Instructions --}}
                        @if (! empty($payload['instructions']))
                            <div class="space-y-2 pt-3 border-t border-[#ebe4d9]">
                                <span class="text-xs font-bold text-[#0f172a] uppercase tracking-wider block">Panduan Pembayaran:</span>
                                <ol class="list-decimal list-inside space-y-1 text-xs text-[#57534e] leading-relaxed">
                                    @foreach ($payload['instructions'] as $instruction)
                                        <li>{{ $instruction }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif

                        {{-- Simulator Mode Fallback (Hanya muncul bila PAYMENT_GATEWAY_SIMULATOR_ENABLED=true) --}}
                        @if ($isSimulator)
                            <div class="p-5 rounded-2xl bg-[#fdfbf7] border-2 border-[#cf3e09]/30 space-y-3 text-center">
                                <div class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-[#efe6d6] text-[#b83606] text-[11px] font-bold">
                                    <x-icon name="sparkles" class="w-3.5 h-3.5 text-[#cf3e09]" />
                                    <span>Mode Simulasi Lokal Aktif</span>
                                </div>
                                <p class="text-xs text-[#57534e] leading-relaxed max-w-md mx-auto">
                                    Klik tombol di bawah untuk langsung menyimulasikan status pelunasan secara instan.
                                </p>
                                <button type="button"
                                        @click="simulatePay"
                                        class="inline-flex items-center justify-center space-x-2 px-6 py-3 rounded-full bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs font-extrabold shadow-md transition-all cursor-pointer">
                                    <x-icon name="check-circle" class="w-4 h-4" />
                                    <span>Simulasi Bayar Sekarang (Lunas Otomatis)</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="text-center text-xs text-[#57534e] mt-6">
                        SocialCare Payment Gateway &bull; Dilindungi Enkripsi SSL 256-bit &bull; Mutasi Kas Otomatis
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
