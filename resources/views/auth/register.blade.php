@extends('layouts.auth-split', [
    'title' => 'Pendaftaran Akun Baru',
    'description' => 'Bergabunglah bersama SocialCare sebagai Donatur Peduli atau Pemohon Penerima Bantuan Sosial',
])

@section('auth-form')
<div>
    <h1 class="text-2xl sm:text-[26px] font-black text-white tracking-tight leading-tight">Pendaftaran Akun Baru</h1>
    <p class="text-xs text-white/90 font-medium mt-1 leading-relaxed">
        Bergabung bersama SocialCare sebagai Donatur atau Penerima Bantuan
    </p>
</div>

@if ($errors->any())
    <div class="p-3 rounded-2xl bg-[#7c1d05] border border-white/40 text-xs text-white font-medium space-y-1">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<div x-data="{
    accountType: '{{ old('account_type', $defaultRole ?? 'donatur') }}',
    showPassword: false,
    showPasswordConfirm: false
}" class="space-y-4">
    <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
        @csrf
        <input type="hidden" name="account_type" :value="accountType">

        {{-- Role Toggle Pills (Donatur vs Penerima Bantuan) --}}
        <div class="space-y-1.5">
            <span class="block text-[11px] font-bold uppercase tracking-wider text-white/90">
                Daftar Sebagai
            </span>
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button"
                        @click="accountType = 'donatur'"
                        :class="accountType === 'donatur'
                            ? 'bg-white text-[#b83606] shadow-md ring-2 ring-white'
                            : 'bg-[#9c2d05]/85 border border-[#f58a5d]/50 text-white hover:bg-[#9c2d05]'"
                        class="min-w-0 flex flex-col sm:flex-row items-start sm:items-center gap-1.5 sm:gap-2 p-2.5 rounded-2xl transition-all cursor-pointer text-left focus-visible:outline-2 focus-visible:outline-white">
                    <span :class="accountType === 'donatur' ? 'bg-[#f95716]/15 text-[#cf3e09]' : 'bg-white/15 text-white'"
                          class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-colors">
                        <x-icon name="heart" class="w-3.5 h-3.5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-extrabold leading-tight">Donatur</span>
                        <span class="block text-[10px] leading-tight mt-0.5"
                              :class="accountType === 'donatur' ? 'text-[#57534e]' : 'text-white/80'">Salurkan donasi</span>
                    </span>
                </button>

                <button type="button"
                        @click="accountType = 'penerima_bantuan'"
                        :class="accountType === 'penerima_bantuan'
                            ? 'bg-white text-[#b83606] shadow-md ring-2 ring-white'
                            : 'bg-[#9c2d05]/85 border border-[#f58a5d]/50 text-white hover:bg-[#9c2d05]'"
                        class="min-w-0 flex flex-col sm:flex-row items-start sm:items-center gap-1.5 sm:gap-2 p-2.5 rounded-2xl transition-all cursor-pointer text-left focus-visible:outline-2 focus-visible:outline-white">
                    <span :class="accountType === 'penerima_bantuan' ? 'bg-[#f95716]/15 text-[#cf3e09]' : 'bg-white/15 text-white'"
                          class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-colors">
                        <x-icon name="users" class="w-3.5 h-3.5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[11px] font-extrabold leading-tight">Penerima Bantuan</span>
                        <span class="block text-[10px] leading-tight mt-0.5"
                              :class="accountType === 'penerima_bantuan' ? 'text-[#57534e]' : 'text-white/80'">Ajukan bantuan</span>
                    </span>
                </button>
            </div>
        </div>

        {{-- Nama Lengkap --}}
        <div class="space-y-1">
            <label for="name" class="block text-xs font-bold text-white">
                Nama Lengkap <span class="text-white/80">*</span>
            </label>
            <input id="name"
                   name="name"
                   type="text"
                   value="{{ old('name') }}"
                   required
                   autofocus
                   autocomplete="name"
                   placeholder="Nama lengkap sesuai identitas"
                   class="w-full min-h-[42px] px-4 py-2 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
        </div>

        {{-- Alamat Email Aktif --}}
        <div class="space-y-1">
            <label for="email" class="block text-xs font-bold text-white">
                Alamat Email Aktif <span class="text-white/80">*</span>
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   required
                   autocomplete="email"
                   placeholder="nama@email.com"
                   class="w-full min-h-[42px] px-4 py-2 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
        </div>

        {{-- Kata Sandi & Konfirmasi --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label for="password" class="block text-xs font-bold text-white">
                    Kata Sandi <span class="text-white/80">*</span>
                </label>
                <div class="relative">
                    <input id="password"
                           name="password"
                           :type="showPassword ? 'text' : 'password'"
                           required
                           autocomplete="new-password"
                           placeholder="Min. 8 karakter"
                           class="w-full min-h-[42px] pl-4 pr-10 py-2 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-xs sm:text-[13px] focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute inset-y-0 right-1 px-2 flex items-center text-white/85 hover:text-white rounded-full focus-visible:outline-2 focus-visible:outline-white">
                        <x-icon name="eye" class="w-4 h-4" x-show="!showPassword" aria-hidden="true" />
                        <x-icon name="eye-off" class="w-4 h-4" x-show="showPassword" style="display: none;" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <div class="space-y-1">
                <label for="password_confirmation" class="block text-xs font-bold text-white">
                    Konfirmasi Sandi <span class="text-white/80">*</span>
                </label>
                <div class="relative">
                    <input id="password_confirmation"
                           name="password_confirmation"
                           :type="showPasswordConfirm ? 'text' : 'password'"
                           required
                           autocomplete="new-password"
                           placeholder="Ulangi sandi"
                           class="w-full min-h-[42px] pl-4 pr-10 py-2 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-xs sm:text-[13px] focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
                    <button type="button"
                            @click="showPasswordConfirm = !showPasswordConfirm"
                            aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                            class="absolute inset-y-0 right-1 px-2 flex items-center text-white/85 hover:text-white rounded-full focus-visible:outline-2 focus-visible:outline-white">
                        <x-icon name="eye" class="w-4 h-4" x-show="!showPasswordConfirm" aria-hidden="true" />
                        <x-icon name="eye-off" class="w-4 h-4" x-show="showPasswordConfirm" style="display: none;" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </div>

        {{-- Persetujuan Syarat & Ketentuan --}}
        <div class="pt-0.5">
            <label class="flex items-start space-x-2.5 text-[11px] text-white/95 cursor-pointer select-none leading-relaxed">
                <input type="checkbox"
                       name="terms"
                       value="1"
                       {{ old('terms') ? 'checked' : '' }}
                       class="mt-0.5 w-4 h-4 rounded bg-[#9c2d05] border-white/60 text-white focus:ring-white shrink-0">
                <span>
                    Saya menyetujui ketentuan layanan serta kebijakan pengelolaan data SocialCare.
                </span>
            </label>
        </div>

        {{-- Tombol Submit --}}
        <div class="pt-1.5">
            <button type="submit"
                    class="w-full min-h-[46px] py-3 px-6 rounded-full bg-white hover:bg-[#fdfbf7] active:scale-[0.98] text-[#b83606] font-extrabold text-sm shadow-lg shadow-black/15 transition-all inline-flex items-center justify-center space-x-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <x-icon name="user-plus" class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span x-text="accountType === 'penerima_bantuan' ? 'Daftar Sebagai Penerima Bantuan' : 'Daftar Sebagai Donatur'">
                    Daftar Sebagai Donatur
                </span>
            </button>
        </div>
    </form>

    {{-- Info Manfaat Peran Dinamis --}}
    <div class="p-3 rounded-2xl bg-[#9c2d05]/65 border border-white/25 text-[11px] text-white/95 space-y-0.5">
        <div class="flex items-center space-x-1.5 font-bold">
            <x-icon name="check-circle" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
            <span x-text="accountType === 'penerima_bantuan' ? 'Layanan Penerima Bantuan' : 'Keuntungan Akun Donatur'"></span>
        </div>
        <p class="leading-relaxed text-white/85"
           x-text="accountType === 'penerima_bantuan'
                ? 'Ajukan permohonan bantuan sosial, pantau survei lapangan, dan cek status penyaluran.'
                : 'Riwayat donasi tersimpan rapi dengan bukti terverifikasi dan notifikasi penyaluran.'">
        </p>
    </div>

    {{-- Tautan Masuk --}}
    <div class="text-center text-xs text-white/95 pt-0.5">
        <span>Sudah memiliki akun? </span>
        <a href="{{ route('login') }}" class="text-white hover:underline font-extrabold">
            Masuk ke Portal
        </a>
    </div>
</div>
@endsection
