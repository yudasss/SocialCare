@extends('layouts.public', [
    'title' => 'Layanan Pengaduan & Transparansi',
    'description' => 'Sampaikan laporan kendala donasi, keluhan pelayanan, atau dugaan ketidaksesuaian penyaluran bantuan secara aman di SocialCare.',
])

@section('public-content')
{{-- 1. EDITORIAL HEADER STRIP --}}
<section class="relative overflow-hidden bg-[#fdfbf7] pt-8 pb-10 sm:pt-12 sm:pb-14 border-b border-[#e5dfd4]">
    <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#efe6d6]/70" aria-hidden="true"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/"
                   class="inline-flex items-center space-x-2 min-h-[42px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('public.complaints.track') }}"
                   class="inline-flex items-center space-x-1.5 min-h-[42px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] text-[#0f172a] text-xs font-bold transition-colors">
                    <x-icon name="search" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Lacak Status Tiket</span>
                </a>
            </div>

            <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#0f172a]">
                <x-icon name="shield-alert" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Pusat Pengaduan &amp; Transparansi</span>
            </span>
        </div>

        <div class="max-w-3xl space-y-2.5">
            <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07]">Saluran Akuntabilitas Publik</span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0f172a] tracking-tight leading-[1.08]">
                Layanan Pengaduan <span class="text-[#f95716]">Masyarakat &amp; Donatur</span>
            </h1>
            <p class="text-sm sm:text-base text-[#57534e] leading-relaxed max-w-2xl">
                Kami menjaga transparansi dan amanah setiap bantuan. Sampaikan kendala transaksi donasi, keluhan pelayanan lapangan, atau dugaan ketidaksesuaian penyaluran bantuan secara aman dan terlacak.
            </p>
        </div>
    </div>
</section>

{{-- 2. SPLIT WORKSPACE: SIDEBAR ASSURANCE + FORM CARD --}}
<section class="py-10 sm:py-14 bg-[#f4efe8] min-h-[60vh]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- LEFT SIDEBAR: Orange Ticket Tracking Card + Assurance Guide --}}
            <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                {{-- Burnt-Orange Highlight Card --}}
                <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-7 shadow-xl shadow-[#cf3e09]/20 overflow-hidden space-y-5">
                    <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                    <div class="relative z-10 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/90">Sudah Pernah Melapor?</span>
                            <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center" aria-hidden="true">
                                <x-icon name="ticket" class="w-4 h-4 text-white" />
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <h2 class="text-xl font-black leading-snug">Pantau Perkembangan Investigasi</h2>
                            <p class="text-xs text-white/90 leading-relaxed">
                                Gunakan nomor tiket resmi dan alamat email pelapor untuk memeriksa tanggapan tim auditor serta status penyelesaian laporan Anda.
                            </p>
                        </div>

                        <a href="{{ route('public.complaints.track') }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center space-x-2 py-2.5 px-5 rounded-full bg-white hover:bg-[#fdfbf7] text-[#b83606] text-xs font-extrabold shadow-sm transition-all">
                            <span>Lacak Tiket Aduan Saya</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" aria-hidden="true" />
                        </a>
                    </div>
                </div>

                {{-- Independent Handling Principles Card --}}
                <div class="bg-[#fdfbf7] rounded-[24px] border border-[#e5dfd4] p-6 space-y-4">
                    <h3 class="text-sm font-black text-[#0f172a]">Komitmen Penanganan Laporan</h3>
                    <div class="space-y-3.5 text-xs text-[#57534e]">
                        <div class="flex items-start space-x-3">
                            <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                <x-icon name="shield-check" class="w-4 h-4" />
                            </span>
                            <div>
                                <strong class="block text-[#0f172a] font-bold">Peninjauan Independen</strong>
                                <span>Laporan diverifikasi oleh tim admin organisasi &amp; auditor berwenang secara objektif.</span>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                <x-icon name="lock" class="w-4 h-4" />
                            </span>
                            <div>
                                <strong class="block text-[#0f172a] font-bold">Kerahasiaan Terjaga</strong>
                                <span>Identitas serta bukti lampiran pelapor dilindungi sepanjang proses verifikasi berjalan.</span>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                <x-icon name="mail" class="w-4 h-4" />
                            </span>
                            <div>
                                <strong class="block text-[#0f172a] font-bold">Notifikasi Tiket Otomatis</strong>
                                <span>Kode tiket unik diterbitkan seketika setelah formulir dikirim dan dikirim ke email Anda.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- RIGHT COLUMN: COMPLAINT SUBMISSION FORM --}}
            <div class="lg:col-span-8">
                <div class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-sm overflow-hidden">
                    <form action="{{ route('public.complaints.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-9 space-y-7">
                        @csrf

                        @if ($errors->any())
                            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium space-y-1">
                                <strong class="font-bold">Mohon periksa kembali formulir Anda:</strong>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- 1. Data Pelapor --}}
                        <div class="space-y-4">
                            <div class="flex items-center space-x-2.5 border-b border-[#ebe4d9] pb-3">
                                <span class="w-7 h-7 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center">1</span>
                                <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Data Pelapor</h2>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="reporter_name" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                        Nama Lengkap <span class="text-[#cf3e09]">*</span>
                                    </label>
                                    <input id="reporter_name"
                                           type="text"
                                           name="reporter_name"
                                           value="{{ old('reporter_name', $user?->name) }}"
                                           required
                                           placeholder="Contoh: Ahmad Fauzi"
                                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                </div>

                                <div>
                                    <label for="reporter_email" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                        Email Aktif <span class="text-[#cf3e09]">*</span>
                                    </label>
                                    <input id="reporter_email"
                                           type="email"
                                           name="reporter_email"
                                           value="{{ old('reporter_email', $user?->email) }}"
                                           required
                                           placeholder="nama@email.com"
                                           class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                    <span class="text-[11px] text-[#57534e] mt-1 block">Nomor tiket dan pembaruan investigasi dikirim ke email ini.</span>
                                </div>
                            </div>

                            <div>
                                <label for="reporter_phone" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Nomor WhatsApp / HP (Opsional)
                                </label>
                                <input id="reporter_phone"
                                       type="tel"
                                       name="reporter_phone"
                                       value="{{ old('reporter_phone', $user?->profile?->phone_number) }}"
                                       placeholder="08123456789"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                            </div>
                        </div>

                        {{-- 2. Uraian Pengaduan --}}
                        <div class="space-y-4">
                            <div class="flex items-center space-x-2.5 border-b border-[#ebe4d9] pb-3">
                                <span class="w-7 h-7 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center">2</span>
                                <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Uraian Pengaduan</h2>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="category" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                        Kategori Laporan <span class="text-[#cf3e09]">*</span>
                                    </label>
                                    <select id="category"
                                            name="category"
                                            required
                                            class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-bold text-[#0f172a] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                        <option value="">-- Pilih Kategori --</option>
                                        <option value="donation_issue" {{ old('category') === 'donation_issue' ? 'selected' : '' }}>Kendala Donasi &amp; Pembayaran</option>
                                        <option value="distribution_fraud" {{ old('category') === 'distribution_fraud' ? 'selected' : '' }}>Dugaan Penyelewengan / Salah Sasaran Bansos</option>
                                        <option value="service_quality" {{ old('category') === 'service_quality' ? 'selected' : '' }}>Kualitas Pelayanan Petugas Sosial</option>
                                        <option value="transparency" {{ old('category') === 'transparency' ? 'selected' : '' }}>Permintaan Transparansi / Laporan Keuangan</option>
                                        <option value="technical" {{ old('category') === 'technical' ? 'selected' : '' }}>Kendala Teknis Website / Akun</option>
                                        <option value="other" {{ old('category') === 'other' ? 'selected' : '' }}>Lainnya</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="organization_id" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                        Lembaga / Yayasan Terkait
                                    </label>
                                    <select id="organization_id"
                                            name="organization_id"
                                            class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                        <option value="">Platform Global SocialCare</option>
                                        @foreach ($organizations as $org)
                                            <option value="{{ $org->id }}" {{ old('organization_id') == $org->id ? 'selected' : '' }}>{{ $org->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="subject" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Judul / Subjek Pengaduan <span class="text-[#cf3e09]">*</span>
                                </label>
                                <input id="subject"
                                       type="text"
                                       name="subject"
                                       value="{{ old('subject') }}"
                                       required
                                       placeholder="Contoh: Bukti donasi QRIS belum terkonfirmasi otomatis"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-bold text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                            </div>

                            <div>
                                <label for="description" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Uraian Kronologi Kejadian <span class="text-[#cf3e09]">*</span>
                                </label>
                                <textarea id="description"
                                          name="description"
                                          rows="5"
                                          required
                                          placeholder="Jelaskan secara rinci tanggal kejadian, nomor referensi donasi atau kode pengajuan bantuan yang dimaksud, nama petugas (jika ada), dan permasalahan yang dihadapi..."
                                          class="w-full px-4 py-3 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent leading-relaxed transition-all">{{ old('description') }}</textarea>
                            </div>

                            <div>
                                <label for="attachment" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Lampiran Berkas / Bukti Foto (Opsional)
                                </label>
                                <input id="attachment"
                                       type="file"
                                       name="attachment"
                                       accept=".jpg,.jpeg,.png,.pdf"
                                       class="w-full text-xs text-[#57534e] file:mr-4 file:py-2.5 file:px-4 file:rounded-full file:border file:border-[#e2d8c7] file:text-xs file:font-bold file:bg-[#fdfbf7] file:text-[#0f172a] hover:file:bg-[#efe6d6] file:transition-colors">
                                <span class="text-[11px] text-[#57534e] mt-1.5 block">Format diperbolehkan: JPG, PNG, atau PDF. Ukuran maksimal 5MB.</span>
                            </div>
                        </div>

                        {{-- Form Footer & Submit Pill --}}
                        <div class="pt-5 border-t border-[#ebe4d9] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <p class="text-[11px] text-[#57534e]">
                                Seluruh laporan ditangani secara independen dengan perlindungan data pelapor.
                            </p>
                            <button type="submit"
                                    class="min-h-[46px] inline-flex items-center justify-center space-x-2 px-7 py-3 rounded-full text-xs sm:text-sm font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] active:scale-[0.98] shadow-md shadow-[#cf3e09]/20 transition-all shrink-0">
                                <span>Kirim Laporan Pengaduan</span>
                                <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>
@endsection
