@extends('layouts.public', [
    'title' => 'Donasi untuk ' . $program->title,
    'description' => 'Salurkan donasi terbaik Anda untuk program ' . $program->title . ' melalui pembayaran realtime SocialCare.',
])

@section('public-content')
@php
    $initialAmount = (int) old('nominal_amount', 50000);
    $initialMethod = (string) old('payment_method', 'qris');
    $initialAnon = (bool) old('is_anonymous', auth()->user()?->profile?->is_anonymous_default ?? false);
    $progressPct = $program->target_amount > 0
        ? min(100, round(($program->collected_amount / $program->target_amount) * 100))
        : 0;

    $programPhoto = $program->display_image_url;
@endphp

<div x-data="{
    selectedAmount: {{ $initialAmount }},
    paymentMethod: '{{ $initialMethod }}',
    isAnonymous: {{ $initialAnon ? 'true' : 'false' }},
    methodLabels: {
        qris: 'QRIS Realtime (Semua Bank & E-Wallet)',
        bca_va: 'BCA Virtual Account',
        mandiri_va: 'Mandiri Virtual Account',
        bni_va: 'BNI Virtual Account',
        bri_va: 'BRI Virtual Account (BRIVA)',
        gopay: 'GoPay Instan',
        shopeepay: 'ShopeePay Instan',
        manual_bank_transfer: 'Transfer Manual (+ Kode Unik)'
    },
    formatRupiah(val) {
        const num = parseInt(String(val || 0).replace(/\D/g, ''), 10) || 0;
        return new Intl.NumberFormat('id-ID').format(num);
    },
    get finalAmount() {
        return parseInt(String(this.selectedAmount || 0).replace(/\D/g, ''), 10) || 0;
    },
    get currentMethodLabel() {
        return this.methodLabels[this.paymentMethod] || 'Pembayaran Online';
    }
}">
    {{-- 1. EDITORIAL WARM IVORY HEADER STRIP --}}
    <section class="relative overflow-hidden bg-[#fdfbf7] pt-8 pb-10 sm:pt-10 sm:pb-12 border-b border-[#e5dfd4]">
        <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-10 w-60 h-60 rounded-full bg-[#f4efe8]" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-6">
            {{-- Top Back Pills + Verified Badge --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('public.programs.show', ['slug' => $program->slug]) }}"
                       class="inline-flex items-center space-x-2 min-h-[42px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                        <span>Kembali ke Rincian Program</span>
                    </a>
                    <a href="/"
                       class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold transition-colors">
                        <x-icon name="home" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                        <span>Beranda</span>
                    </a>
                </div>

                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a]">
                    <x-icon name="shield-check" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Pembayaran Terverifikasi &bull; Midtrans Snap</span>
                </span>
            </div>

            {{-- Program Editorial Banner --}}
            <div class="flex flex-col md:flex-row md:items-center gap-5">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl overflow-hidden border border-[#e2d8c7] shadow-sm shrink-0 bg-[#efe6d6]">
                    <img src="{{ $programPhoto }}" alt="{{ $program->title }}" class="w-full h-full object-cover">
                </div>

                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07]">Checkout Donasi Kebaikan</span>
                        @if ($program->category)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#efe6d6] text-[#0f172a] border border-[#e2d8c7]">
                                {{ $program->category->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#0f172a] tracking-tight leading-tight">
                        {{ $program->title }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#57534e]">
                        Dikelola oleh <strong class="text-[#0f172a] font-bold">{{ $program->organization?->name ?? 'SocialCare Partner' }}</strong>
                        &bull; Terkumpul <strong class="text-[#cf3e09] font-extrabold">Rp {{ number_format($program->collected_amount, 0, ',', '.') }}</strong>
                        dari target Rp {{ number_format($program->target_amount, 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. SPLIT WORKSPACE: LEFT ORANGE LIVE SUMMARY + RIGHT CHECKOUT FORM --}}
    <section class="py-10 sm:py-14 bg-[#f4efe8] min-h-[60vh]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- LEFT SIDEBAR: Burnt-Orange Live Checkout Summary + Trust Principles --}}
                <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                    <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-7 shadow-xl shadow-[#cf3e09]/20 overflow-hidden space-y-5">
                        <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                        <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                        <div class="relative z-10 space-y-5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/90">Ringkasan Donasi Anda</span>
                                <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center" aria-hidden="true">
                                    <x-icon name="heart-handshake" class="w-4 h-4 text-white" />
                                </span>
                            </div>

                            {{-- Live Nominal Highlight --}}
                            <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4 space-y-1">
                                <span class="text-[11px] font-semibold text-white/85 block">Nominal Pilihan</span>
                                <div class="text-2xl sm:text-3xl font-black tracking-tight leading-none">
                                    Rp <span x-text="formatRupiah(finalAmount)">50.000</span>
                                </div>
                            </div>

                            {{-- Live Details --}}
                            <div class="space-y-2.5 text-xs border-t border-white/20 pt-4">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-white/80">Metode</span>
                                    <strong class="text-white font-bold text-right" x-text="currentMethodLabel">QRIS Realtime</strong>
                                </div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-white/80">Nama di Papan</span>
                                    <strong class="text-white font-bold text-right"
                                            x-text="isAnonymous ? 'Hamba Allah (Anonim)' : '{{ addslashes(auth()->user()?->name ?? 'Sesuai Nama Pelapor') }}'">
                                        Sesuai Isian
                                    </strong>
                                </div>
                                <div class="pt-2 space-y-1.5">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-white/80">Progres Program</span>
                                        <span class="font-black text-white">{{ $progressPct }}%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-white/20 overflow-hidden">
                                        <div class="h-full rounded-full bg-white" style="width: {{ $progressPct }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Warm Ivory Assurance Card --}}
                    <div class="bg-[#fdfbf7] rounded-[24px] border border-[#e5dfd4] p-6 space-y-4">
                        <h2 class="text-sm font-black text-[#0f172a]">Jaminan Amanah SocialCare</h2>
                        <div class="space-y-3.5 text-xs text-[#57534e]">
                            <div class="flex items-start space-x-3">
                                <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                    <x-icon name="zap" class="w-4 h-4" />
                                </span>
                                <div>
                                    <strong class="block text-[#0f172a] font-bold">Konfirmasi Otomatis</strong>
                                    <span>Terhubung langsung ke Midtrans Snap &amp; mutasi buku kas program tanpa perlu kirim bukti manual.</span>
                                </div>
                            </div>

                            <div class="flex items-start space-x-3">
                                <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                    <x-icon name="file-check" class="w-4 h-4" />
                                </span>
                                <div>
                                    <strong class="block text-[#0f172a] font-bold">Kwitansi Digital Sah</strong>
                                    <span>Tanda terima resmi terbit otomatis seketika pembayaran lunas.</span>
                                </div>
                            </div>

                            <div class="flex items-start space-x-3">
                                <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </span>
                                <div>
                                    <strong class="block text-[#0f172a] font-bold">Transparansi Penyaluran</strong>
                                    <span>Dana diawasi auditor dan disalurkan disertai dokumen serah terima.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                {{-- RIGHT COLUMN: CHECKOUT FORM --}}
                <div class="lg:col-span-8">
                    <form action="{{ route('public.donations.checkout.process', ['slug' => $program->slug]) }}"
                          method="POST"
                          class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-sm p-6 sm:p-9 space-y-8">
                        @csrf

                        @if ($errors->any())
                            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium space-y-1">
                                <strong class="font-bold">Mohon periksa kembali isian donasi Anda:</strong>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- STEP 1: PILIH NOMINAL DONASI --}}
                        <div class="space-y-4">
                            <div class="flex items-center space-x-2.5 border-b border-[#ebe4d9] pb-3">
                                <span class="w-7 h-7 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center shrink-0">1</span>
                                <div>
                                    <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Pilih Nominal Donasi</h2>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                @foreach ($presetAmounts as $preset)
                                    <button type="button"
                                            @click="selectedAmount = {{ $preset }}"
                                            :class="finalAmount === {{ $preset }} ? 'bg-[#fdfbf7] border-2 border-[#cf3e09] text-[#b83606] ring-2 ring-[#f95716]/20 font-black shadow-xs' : 'bg-[#fdfbf7]/60 border border-[#e2d8c7] text-[#0f172a] hover:bg-[#efe6d6]/60 font-bold'"
                                            class="min-h-[48px] p-3.5 rounded-2xl text-xs sm:text-sm transition-all text-center cursor-pointer">
                                        Rp {{ number_format($preset, 0, ',', '.') }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="pt-1">
                                <label for="nominal_amount" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Atau Masukkan Nominal Kustom Lainnya (Min. Rp 10.000) <span class="text-[#cf3e09]">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-sm font-black text-[#cf3e09]">Rp</span>
                                    <input id="nominal_amount"
                                           type="number"
                                           min="10000"
                                           step="1000"
                                           name="nominal_amount"
                                           x-model="selectedAmount"
                                           required
                                           placeholder="Contoh: 150000"
                                           class="w-full min-h-[48px] pl-12 pr-4 py-3 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-base font-black text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                </div>
                                @error('nominal_amount')
                                    <p class="text-[11px] font-bold text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- STEP 2: PILIH METODE PEMBAYARAN --}}
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#ebe4d9] pb-3">
                                <div class="flex items-center space-x-2.5">
                                    <span class="w-7 h-7 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center shrink-0">2</span>
                                    <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Pilih Metode Pembayaran</h2>
                                </div>
                                <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                                    <span>Konfirmasi Instan</span>
                                </span>
                            </div>

                            {{-- QRIS --}}
                            <div class="space-y-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#57534e] block">QRIS (Semua Bank &amp; Dompet Digital)</span>
                                <label class="relative flex items-center justify-between p-4 rounded-2xl cursor-pointer transition-all"
                                       :class="paymentMethod === 'qris' ? 'bg-[#fdfbf7] border-2 border-[#cf3e09] ring-2 ring-[#f95716]/20' : 'bg-white border border-[#e2d8c7] hover:bg-[#fdfbf7]'">
                                    <div class="flex items-center space-x-3">
                                        <input type="radio" name="payment_method" value="qris" x-model="paymentMethod" class="w-4 h-4 accent-[#cf3e09] text-[#cf3e09] focus:ring-[#f95716]">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-black text-[#0f172a]">QRIS Realtime</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7]">Paling Populer</span>
                                            </div>
                                            <p class="text-[11px] text-[#57534e] mt-0.5">BCA Mobile, Livin Mandiri, BRImo, GoPay, OVO, ShopeePay, DANA</p>
                                        </div>
                                    </div>
                                    <span class="w-10 h-10 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                                        <x-icon name="qr-code" class="w-5 h-5" />
                                    </span>
                                </label>
                            </div>

                            {{-- E-Wallet --}}
                            <div class="space-y-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#57534e] block">E-Wallet (Instan)</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="relative flex items-center justify-between p-3.5 rounded-2xl cursor-pointer transition-all"
                                           :class="paymentMethod === 'gopay' ? 'bg-[#fdfbf7] border-2 border-[#cf3e09] ring-2 ring-[#f95716]/20' : 'bg-white border border-[#e2d8c7] hover:bg-[#fdfbf7]'">
                                        <div class="flex items-center space-x-3">
                                            <input type="radio" name="payment_method" value="gopay" x-model="paymentMethod" class="w-4 h-4 accent-[#cf3e09] text-[#cf3e09] focus:ring-[#f95716]">
                                            <span class="text-xs font-bold text-[#0f172a]">GoPay</span>
                                        </div>
                                        <x-icon name="wallet" class="w-5 h-5 text-[#cf3e09]" />
                                    </label>

                                    <label class="relative flex items-center justify-between p-3.5 rounded-2xl cursor-pointer transition-all"
                                           :class="paymentMethod === 'shopeepay' ? 'bg-[#fdfbf7] border-2 border-[#cf3e09] ring-2 ring-[#f95716]/20' : 'bg-white border border-[#e2d8c7] hover:bg-[#fdfbf7]'">
                                        <div class="flex items-center space-x-3">
                                            <input type="radio" name="payment_method" value="shopeepay" x-model="paymentMethod" class="w-4 h-4 accent-[#cf3e09] text-[#cf3e09] focus:ring-[#f95716]">
                                            <span class="text-xs font-bold text-[#0f172a]">ShopeePay</span>
                                        </div>
                                        <x-icon name="wallet" class="w-5 h-5 text-[#cf3e09]" />
                                    </label>
                                </div>
                            </div>

                            {{-- Virtual Account --}}
                            <div class="space-y-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#57534e] block">Virtual Account (Verifikasi Otomatis)</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ([
                                        'bca_va' => ['BCA Virtual Account', 'BCA'],
                                        'mandiri_va' => ['Mandiri Virtual Account', 'MANDIRI'],
                                        'bni_va' => ['BNI Virtual Account', 'BNI'],
                                        'bri_va' => ['BRI Virtual Account (BRIVA)', 'BRI'],
                                    ] as $code => [$label, $short])
                                        <label class="relative flex items-center justify-between p-3.5 rounded-2xl cursor-pointer transition-all"
                                               :class="paymentMethod === '{{ $code }}' ? 'bg-[#fdfbf7] border-2 border-[#cf3e09] ring-2 ring-[#f95716]/20' : 'bg-white border border-[#e2d8c7] hover:bg-[#fdfbf7]'">
                                            <div class="flex items-center space-x-3">
                                                <input type="radio" name="payment_method" value="{{ $code }}" x-model="paymentMethod" class="w-4 h-4 accent-[#cf3e09] text-[#cf3e09] focus:ring-[#f95716]">
                                                <span class="text-xs font-bold text-[#0f172a]">{{ $label }}</span>
                                            </div>
                                            <span class="text-[10px] font-mono font-bold text-[#57534e] bg-[#f4efe8] px-2 py-0.5 rounded-full">{{ $short }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Manual Bank Transfer --}}
                            <div class="space-y-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#57534e] block">Transfer Rekening Yayasan</span>
                                <label class="relative flex items-center justify-between p-3.5 rounded-2xl cursor-pointer transition-all"
                                       :class="paymentMethod === 'manual_bank_transfer' ? 'bg-[#fdfbf7] border-2 border-[#cf3e09] ring-2 ring-[#f95716]/20' : 'bg-white border border-[#e2d8c7] hover:bg-[#fdfbf7]'">
                                    <div class="flex items-center space-x-3">
                                        <input type="radio" name="payment_method" value="manual_bank_transfer" x-model="paymentMethod" class="w-4 h-4 accent-[#cf3e09] text-[#cf3e09] focus:ring-[#f95716]">
                                        <div>
                                            <span class="text-xs font-bold text-[#0f172a]">Transfer Manual (BCA, Mandiri, BSI)</span>
                                            <p class="text-[11px] text-[#57534e]">Dilengkapi 3 digit kode unik verifikasi</p>
                                        </div>
                                    </div>
                                    <x-icon name="landmark" class="w-5 h-5 text-[#57534e]" />
                                </label>
                            </div>
                        </div>

                        {{-- STEP 3: INFORMASI DONATUR --}}
                        <div class="space-y-4">
                            <div class="flex items-center space-x-2.5 border-b border-[#ebe4d9] pb-3">
                                <span class="w-7 h-7 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center shrink-0">3</span>
                                <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Informasi Donatur</h2>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="donor_name" class="block text-xs font-bold text-[#0f172a] mb-1.5">Nama Lengkap</label>
                                    <input id="donor_name"
                                           type="text"
                                           name="donor_name"
                                           value="{{ old('donor_name', auth()->user()?->name ?? '') }}"
                                           placeholder="Contoh: Ahmad Fauzi"
                                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                </div>

                                <div>
                                    <label for="donor_email" class="block text-xs font-bold text-[#0f172a] mb-1.5">Email (Untuk Kwitansi)</label>
                                    <input id="donor_email"
                                           type="email"
                                           name="donor_email"
                                           value="{{ old('donor_email', auth()->user()?->email ?? '') }}"
                                           placeholder="nama@email.com"
                                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                </div>

                                <div>
                                    <label for="donor_phone" class="block text-xs font-bold text-[#0f172a] mb-1.5">Nomor WhatsApp / HP</label>
                                    <input id="donor_phone"
                                           type="text"
                                           name="donor_phone"
                                           value="{{ old('donor_phone', auth()->user()?->profile?->phone_number ?? '') }}"
                                           placeholder="081234567890"
                                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                </div>

                                <div class="flex items-center sm:pt-6">
                                    <label class="inline-flex items-center space-x-2.5 cursor-pointer p-3 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] w-full">
                                        <input type="checkbox"
                                               name="is_anonymous"
                                               value="1"
                                               x-model="isAnonymous"
                                               class="rounded accent-[#cf3e09] text-[#cf3e09] focus:ring-[#f95716] w-4 h-4">
                                        <span class="text-xs font-bold text-[#0f172a]">Sembunyikan nama (Hamba Allah)</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="donor_notes" class="block text-xs font-bold text-[#0f172a] mb-1.5">Doa atau Pesan Kebaikan (Opsional)</label>
                                <textarea id="donor_notes"
                                          name="donor_notes"
                                          rows="2"
                                          placeholder="Tuliskan doa atau pesan dukungan untuk penerima manfaat..."
                                          class="w-full px-4 py-3 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">{{ old('donor_notes') }}</textarea>
                            </div>
                        </div>

                        {{-- SUBMIT CTA --}}
                        <div class="pt-4 border-t border-[#ebe4d9] flex flex-col sm:flex-row items-center justify-between gap-4">
                            <p class="text-[11px] text-[#57534e]">
                                Dengan melanjutkan, tagihan resmi akan diterbitkan otomatis tanpa biaya tambahan.
                            </p>
                            <button type="submit"
                                    class="w-full sm:w-auto min-h-[50px] px-8 py-3.5 bg-[#cf3e09] hover:bg-[#b83606] text-white rounded-full text-sm font-extrabold shadow-lg shadow-[#cf3e09]/25 transition-all inline-flex items-center justify-center space-x-2 shrink-0 cursor-pointer">
                                <x-icon name="credit-card" class="w-4 h-4" aria-hidden="true" />
                                <span>Lanjut ke Pembayaran Realtime</span>
                                <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </section>
</div>
@endsection
