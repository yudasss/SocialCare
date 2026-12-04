@extends('layouts.auth', [
    'title' => 'Pendaftaran Akun Baru',
    'subtitle' => 'Bergabunglah bersama SocialCare sebagai Donatur Peduli atau Pemohon Penerima Bantuan Sosial',
])

@section('auth-content')
<div x-data="{ accountType: '{{ old('account_type', $defaultRole ?? 'donatur') }}' }">
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="account_type" :value="accountType">

        <!-- Pilihan Tipe Akun (Donatur vs Penerima Bantuan) -->
        <div class="space-y-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Daftar Sebagai:
            </label>
            <div class="grid grid-cols-2 gap-2.5">
                <!-- Opsi 1: Donatur -->
                <button type="button"
                        @click="accountType = 'donatur'"
                        :class="accountType === 'donatur'
                            ? 'border-brand-600 bg-brand-50/70 text-brand-900 ring-2 ring-brand-500/20 shadow-xs'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                        class="flex flex-col items-center justify-center p-3 rounded-2xl border-2 transition-all cursor-pointer text-center space-y-1.5">
                    <div :class="accountType === 'donatur' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500'"
                         class="w-9 h-9 rounded-xl flex items-center justify-center transition-colors">
                        <x-icon name="heart" class="w-5 h-5" />
                    </div>
                    <div>
                        <span class="block text-xs font-bold">Donatur</span>
                        <span class="block text-[10px] text-slate-500 leading-tight">Saya ingin berdonasi</span>
                    </div>
                </button>

                <!-- Opsi 2: Penerima Bantuan -->
                <button type="button"
                        @click="accountType = 'penerima_bantuan'"
                        :class="accountType === 'penerima_bantuan'
                            ? 'border-emerald-600 bg-emerald-50/70 text-emerald-900 ring-2 ring-emerald-500/20 shadow-xs'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                        class="flex flex-col items-center justify-center p-3 rounded-2xl border-2 transition-all cursor-pointer text-center space-y-1.5">
                    <div :class="accountType === 'penerima_bantuan' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500'"
                         class="w-9 h-9 rounded-xl flex items-center justify-center transition-colors">
                        <x-icon name="users" class="w-5 h-5" />
                    </div>
                    <div>
                        <span class="block text-xs font-bold">Penerima Bantuan</span>
                        <span class="block text-[10px] text-slate-500 leading-tight">Mengajukan bantuan</span>
                    </div>
                </button>
            </div>
            @error('account_type')
                <p class="text-xs font-medium text-rose-600 flex items-center space-x-1 mt-1">
                    <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <!-- Nama Lengkap -->
        <x-input
            label="Nama Lengkap"
            name="name"
            type="text"
            icon="user"
            placeholder="Nama lengkap sesuai identitas"
            value="{{ old('name') }}"
            required
            autofocus />

        <!-- Alamat Email -->
        <x-input
            label="Alamat Email Aktif"
            name="email"
            type="email"
            icon="mail"
            placeholder="nama@email.com"
            value="{{ old('email') }}"
            required />

        <!-- Kata Sandi -->
        <x-input
            label="Kata Sandi"
            name="password"
            type="password"
            icon="lock"
            placeholder="Minimal 8 karakter"
            required />

        <!-- Konfirmasi Kata Sandi -->
        <x-input
            label="Konfirmasi Kata Sandi"
            name="password_confirmation"
            type="password"
            icon="shield-check"
            placeholder="Ketik ulang kata sandi Anda"
            required />

        <!-- Persetujuan Syarat & Privasi -->
        <div class="space-y-1 pt-1">
            <label class="flex items-start space-x-2 text-xs text-slate-600 cursor-pointer select-none">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
                <span class="leading-relaxed">
                    Saya menyetujui <a href="#" class="font-medium text-brand-600 hover:underline">Syarat & Ketentuan</a> serta <a href="#" class="font-medium text-brand-600 hover:underline">Kebijakan Privasi</a> SocialCare.
                </span>
            </label>
            @error('terms')
                <p class="text-xs font-medium text-rose-600 flex items-center space-x-1 mt-1">
                    <x-icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <!-- Tombol Submit -->
        <div class="pt-3">
            <x-button type="submit" size="lg" icon="user-plus" class="w-full font-bold shadow-md shadow-brand-500/20">
                <span x-text="accountType === 'penerima_bantuan' ? 'Daftar Sebagai Penerima Bantuan' : 'Daftar Sebagai Donatur'">
                    Daftar Akun Baru
                </span>
            </x-button>
        </div>
    </form>

    <!-- Tautan ke Halaman Login -->
    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-600">
        <span>Sudah memiliki akun? </span>
        <a href="{{ route('login') }}" class="font-bold text-brand-600 hover:text-brand-700 hover:underline">
            Masuk ke Portal
        </a>
    </div>

    <!-- Kotak Informasi Dinamis -->
    <div class="mt-4 p-3.5 rounded-2xl text-[11px] space-y-1 transition-all"
         :class="accountType === 'penerima_bantuan' ? 'bg-emerald-50/80 border border-emerald-200 text-emerald-950' : 'bg-brand-50/80 border border-brand-200 text-brand-950'">
        <div class="flex items-center space-x-1.5 font-bold"
             :class="accountType === 'penerima_bantuan' ? 'text-emerald-800' : 'text-brand-800'">
            <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
            <span x-text="accountType === 'penerima_bantuan' ? 'Layanan Akun Penerima Bantuan:' : 'Keuntungan Akun Donatur:'"></span>
        </div>
        <p class="leading-relaxed opacity-90"
           x-text="accountType === 'penerima_bantuan'
                ? 'Ajukan permohonan bantuan sosial secara mandiri, pantau jadwal survei lapangan oleh tim yayasan, dan cek status pencairan / penyaluran bantuan.'
                : 'Riwayat donasi otomatis tersimpan, bukti transfer terverifikasi oleh bendahara, dan notifikasi progres penyaluran bantuan langsung ke akun Anda.'">
        </p>
    </div>
</div>
@endsection

