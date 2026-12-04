@extends('layouts.public')

@section('title', 'Dokumentasi REST API & Payment Gateway - SocialCare')

@section('content')
<div class="bg-slate-900 text-slate-100 min-h-screen py-10" x-data="{
    activeTab: 'payment',
    search: '',
    copiedId: null,
    copy(text, id) {
        navigator.clipboard.writeText(text);
        this.copiedId = id;
        setTimeout(() => this.copiedId = null, 2000);
    }
}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <!-- Hero Header -->
        <div class="border-b border-slate-800 pb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full text-xs font-bold bg-brand-500/10 text-brand-400 border border-brand-500/20 mb-3">
                    <x-icon name="code" class="w-3.5 h-3.5" />
                    <span>REST API v1.0 &bull; OpenAPI 3.0 Ready</span>
                </div>
                <h1 class="text-3xl font-black text-white tracking-tight">Dokumentasi API SocialCare</h1>
                <p class="text-slate-400 text-sm mt-1 max-w-2xl leading-relaxed">
                    Panduan integrasi teknis RESTful API dan Realtime Payment Gateway (QRIS, Virtual Account, E-Wallet, Transfer Bank) untuk pengembang aplikasi web & mobile.
                </p>
            </div>
            <div class="flex items-center space-x-3 shrink-0">
                <a href="{{ route('api.openapi.json') }}" target="_blank"
                   class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white border border-slate-700 transition-colors">
                    <x-icon name="download" class="w-4 h-4 text-brand-400" />
                    <span>Unduh OpenAPI JSON</span>
                </a>
            </div>
        </div>

        <!-- Navigation Tabs & Content Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Sidebar Navigation -->
            <div class="lg:col-span-3 sticky top-24 space-y-2 bg-slate-950/60 p-4 rounded-3xl border border-slate-800">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 px-3 block mb-2">Kategori Modul</span>

                <button type="button" @click="activeTab = 'payment'"
                        :class="activeTab === 'payment' ? 'bg-brand-600 text-white font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-medium transition-colors text-left">
                    <x-icon name="credit-card" class="w-4 h-4 shrink-0" />
                    <span class="truncate">Realtime Payment Gateway</span>
                </button>

                <button type="button" @click="activeTab = 'auth'"
                        :class="activeTab === 'auth' ? 'bg-brand-600 text-white font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-medium transition-colors text-left">
                    <x-icon name="lock" class="w-4 h-4 shrink-0" />
                    <span class="truncate">Otentikasi & Bearer Token</span>
                </button>

                <button type="button" @click="activeTab = 'programs'"
                        :class="activeTab === 'programs' ? 'bg-brand-600 text-white font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-medium transition-colors text-left">
                    <x-icon name="layers" class="w-4 h-4 shrink-0" />
                    <span class="truncate">Katalog Program Donasi</span>
                </button>

                <button type="button" @click="activeTab = 'donations'"
                        :class="activeTab === 'donations' ? 'bg-brand-600 text-white font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-medium transition-colors text-left">
                    <x-icon name="banknote" class="w-4 h-4 shrink-0" />
                    <span class="truncate">Donasi Uang & Barang</span>
                </button>

                <button type="button" @click="activeTab = 'applications'"
                        :class="activeTab === 'applications' ? 'bg-brand-600 text-white font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="w-full flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-medium transition-colors text-left">
                    <x-icon name="clipboard-check" class="w-4 h-4 shrink-0" />
                    <span class="truncate">Bansos & Pengajuan Mustahik</span>
                </button>
            </div>

            <!-- Content Panel -->
            <div class="lg:col-span-9 space-y-8">
                <!-- ================= TAB 1: PAYMENT GATEWAY ================= -->
                <div x-show="activeTab === 'payment'" class="space-y-6">
                    <div class="bg-slate-800/60 p-6 rounded-3xl border border-slate-700/80 space-y-3">
                        <h2 class="text-xl font-bold text-white flex items-center space-x-2">
                            <x-icon name="zap" class="w-5 h-5 text-amber-400" />
                            <span>Alur Pembayaran Realtime (Payment Gateway)</span>
                        </h2>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Sistem SocialCare mendukung berbagai kanal pembayaran instan:
                            <strong class="text-white">QRIS (Semua Bank & Dompet Digital)</strong>,
                            <strong class="text-white">Virtual Account (BCA, BNI, BRI, Mandiri)</strong>,
                            <strong class="text-white">E-Wallet (GoPay, ShopeePay)</strong>, dan
                            <strong class="text-white">Transfer Bank Manual</strong>.
                            Setiap donasi yang dibayar terverifikasi seketika via Webhook dan otomatis dicatat pada buku besar kas organisasi.
                        </p>
                    </div>

                    <!-- ENDPOINT 1: POST /api/v1/donations/checkout -->
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center space-x-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">POST</span>
                                <code class="text-sm font-mono font-bold text-white">/api/v1/donations/checkout</code>
                            </div>
                            <span class="text-[11px] font-bold text-slate-400 bg-slate-800 px-3 py-1 rounded-full">Publik / Guest / Donatur</span>
                        </div>
                        <p class="text-xs text-slate-400">
                            Menerbitkan tagihan pembayaran donasi realtime baru. Menghasilkan kode QRIS (string/URL) atau nomor Virtual Account sesuai kanal yang dipilih.
                        </p>

                        <!-- Request Payload Example -->
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Contoh Request Body (JSON)</span>
                            <div class="relative">
                                <pre class="p-4 rounded-2xl bg-slate-900 border border-slate-800 text-xs font-mono text-emerald-400 overflow-x-auto">{
  "organization_id": 1,
  "donation_program_id": 1,
  "nominal_amount": 100000,
  "payment_method": "qris", // Pilihan: "qris", "bca_va", "bni_va", "bri_va", "mandiri_va", "gopay", "shopeepay", "manual_bank_transfer"
  "donor_name": "Ahmad Fauzi",
  "donor_email": "donatur.ahmad@gmail.com",
  "donor_phone": "081234567890",
  "is_anonymous": false,
  "donor_notes": "Semoga bermanfaat untuk dhuafa."
}</pre>
                            </div>
                        </div>

                        <!-- Response Example -->
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Contoh Response 201 Created (JSON)</span>
                            <pre class="p-4 rounded-2xl bg-slate-900 border border-slate-800 text-xs font-mono text-slate-300 overflow-x-auto">{
  "success": true,
  "message": "Tagihan pembayaran donasi realtime berhasil diterbitkan.",
  "data": {
    "donation_code": "DON-20261115-A1B2C3",
    "status": "pending",
    "payment": {
      "payment_method": "qris",
      "payment_gateway": "simulator",
      "gateway_reference": "SIM-20261115120000-ABCDEF",
      "nominal_amount": 100000,
      "total_amount": 100000,
      "payment_status": "pending",
      "qr_string": "00020101021226670016ID.CO.SOCIALCARE.WWW0118...",
      "qr_url": "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=...",
      "va_number": null,
      "expired_at": "2026-11-15T12:15:00+07:00",
      "instructions": [
        "Buka m-Banking atau E-Wallet pilihan Anda (BCA, Livin, GoPay, OVO, ShopeePay, DANA).",
        "Scan kode QR di atas dan selesaikan pembayaran."
      ]
    }
  }
}</pre>
                        </div>
                    </div>

                    <!-- ENDPOINT 2: GET /api/v1/payments/{reference}/status -->
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center space-x-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-blue-500/20 text-blue-400 border border-blue-500/30">GET</span>
                                <code class="text-sm font-mono font-bold text-white">/api/v1/payments/{reference}/status</code>
                            </div>
                            <span class="text-[11px] font-bold text-slate-400 bg-slate-800 px-3 py-1 rounded-full">Realtime Polling</span>
                        </div>
                        <p class="text-xs text-slate-400">
                            Memeriksa status pembayaran secara realtime (digunakan oleh antarmuka web / aplikasi mobile untuk mendeteksi kapan dana sudah masuk).
                        </p>

                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Contoh Response 200 OK (Saat Lunas)</span>
                            <pre class="p-4 rounded-2xl bg-slate-900 border border-slate-800 text-xs font-mono text-emerald-400 overflow-x-auto">{
  "success": true,
  "message": "Status pembayaran berhasil diambil.",
  "data": {
    "reference": "SIM-20261115120000-ABCDEF",
    "donation_code": "DON-20261115-A1B2C3",
    "payment_status": "paid",
    "donation_status": "verified",
    "total_amount": 100000,
    "payment_method": "qris",
    "paid_at": "2026-11-15T12:02:45+07:00",
    "is_settled": true
  }
}</pre>
                        </div>
                    </div>

                    <!-- ENDPOINT 3: POST /api/v1/payments/webhook -->
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center space-x-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">POST</span>
                                <code class="text-sm font-mono font-bold text-white">/api/v1/payments/webhook</code>
                            </div>
                            <span class="text-[11px] font-bold text-slate-400 bg-slate-800 px-3 py-1 rounded-full">Gateway Callback</span>
                        </div>
                        <p class="text-xs text-slate-400">
                            Endpoint penerima notifikasi webhook instan dari payment gateway. Memverifikasi HMAC SHA-256 / SHA-512 signature, menjalankan pembaruan status idempotent, menambah dana program, dan mencatat mutasi kas secara otomatis.
                        </p>
                    </div>

                    <!-- ENDPOINT 4: POST /api/v1/payments/{reference}/simulate -->
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center space-x-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-amber-500/20 text-amber-400 border border-amber-500/30">POST</span>
                                <code class="text-sm font-mono font-bold text-white">/api/v1/payments/{reference}/simulate</code>
                            </div>
                            <span class="text-[11px] font-bold text-amber-400 bg-amber-950/50 border border-amber-800 px-3 py-1 rounded-full">Sandbox Dev Mode</span>
                        </div>
                        <p class="text-xs text-slate-400">
                            Mensimulasikan pembayaran lunas seketika untuk pengetesan otomatis dan evaluasi pengembang.
                        </p>
                    </div>
                </div>

                <!-- ================= TAB 2: AUTH ================= -->
                <div x-show="activeTab === 'auth'" class="space-y-6">
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex items-center space-x-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">POST</span>
                            <code class="text-sm font-mono font-bold text-white">/api/v1/auth/login</code>
                        </div>
                        <p class="text-xs text-slate-400">Autentikasi akun pengguna sistem dan donatur terdaftar untuk mendapatkan Sanctum Bearer Token.</p>
                        <pre class="p-4 rounded-2xl bg-slate-900 border border-slate-800 text-xs font-mono text-slate-300 overflow-x-auto">// Request
{
  "email": "superadmin@socialcare.org",
  "password": "Admin123!@#"
}

// Response 200 OK
{
  "success": true,
  "message": "Autentikasi berhasil.",
  "data": {
    "user": {
      "id": 1,
      "name": "Super Admin SocialCare",
      "email": "superadmin@socialcare.org",
      "roles": ["Super Admin Platform"]
    },
    "token": "1|qW8jK0x..."
  }
}</pre>
                    </div>
                </div>

                <!-- ================= TAB 3: PROGRAMS ================= -->
                <div x-show="activeTab === 'programs'" class="space-y-6">
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex items-center space-x-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-blue-500/20 text-blue-400 border border-blue-500/30">GET</span>
                            <code class="text-sm font-mono font-bold text-white">/api/v1/programs</code>
                        </div>
                        <p class="text-xs text-slate-400">Mengambil daftar seluruh program donasi aktif yang telah dipublikasikan beserta capaian dana real-time.</p>
                    </div>
                </div>

                <!-- ================= TAB 4: DONATIONS ================= -->
                <div x-show="activeTab === 'donations'" class="space-y-6">
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex items-center space-x-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">POST</span>
                            <code class="text-sm font-mono font-bold text-white">/api/v1/donations/goods</code>
                        </div>
                        <p class="text-xs text-slate-400">Pendaftaran donasi logistik berupa barang fisik / sembako yang diantar langsung atau dikirim ekspedisi.</p>
                    </div>
                </div>

                <!-- ================= TAB 5: APPLICATIONS ================= -->
                <div x-show="activeTab === 'applications'" class="space-y-6">
                    <div class="bg-slate-950/80 rounded-3xl border border-slate-800 p-6 space-y-4">
                        <div class="flex items-center space-x-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-blue-500/20 text-blue-400 border border-blue-500/30">GET</span>
                            <code class="text-sm font-mono font-bold text-white">/api/v1/beneficiary-portal/applications</code>
                        </div>
                        <p class="text-xs text-slate-400">Mengambil rekam jejak status permohonan bantuan sosial milik mustahik yang sedang login.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

