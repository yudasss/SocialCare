@extends('layouts.auth-split', [
    'title' => 'Masuk Akun',
    'description' => 'Masuk ke portal donasi dan manajemen bantuan sosial akuntabel SocialCare',
])

@section('auth-form')
<div>
    <h1 class="text-3xl font-black text-white tracking-tight">Masuk</h1>
    <p class="text-xs text-white/90 font-medium mt-1">Akses portal donatur, relawan, dan staf yayasan</p>
</div>

@if (session('status'))
    <div class="p-3 rounded-2xl bg-[#9e2e05] border border-white/30 text-xs text-white font-medium">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="p-3 rounded-2xl bg-[#7c1d05] border border-white/40 text-xs text-white font-medium space-y-1">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ showPassword: false }">
    @csrf

    <div class="space-y-1.5">
        <label for="email" class="block text-xs font-bold text-white">
            Alamat Email
        </label>
        <input id="email"
               name="email"
               type="email"
               value="{{ old('email') }}"
               required
               autofocus
               autocomplete="email"
               placeholder="Masukkan email akun Anda"
               class="w-full min-h-[44px] px-5 py-2.5 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
    </div>

    <div class="space-y-1.5">
        <label for="password" class="block text-xs font-bold text-white">
            Kata Sandi
        </label>
        <div class="relative">
            <input id="password"
                   name="password"
                   :type="showPassword ? 'text' : 'password'"
                   required
                   autocomplete="current-password"
                   placeholder="Masukkan kata sandi"
                   class="w-full min-h-[44px] pl-5 pr-11 py-2.5 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
            <button type="button"
                    @click="showPassword = !showPassword"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                    class="absolute inset-y-0 right-1.5 px-2.5 flex items-center text-white/85 hover:text-white rounded-full focus-visible:outline-2 focus-visible:outline-white">
                <x-icon name="eye" class="w-4 h-4" x-show="!showPassword" aria-hidden="true" />
                <x-icon name="eye-off" class="w-4 h-4" x-show="showPassword" style="display: none;" aria-hidden="true" />
            </button>
        </div>

        <div class="flex items-center justify-between pt-1 text-[11px]">
            <label class="inline-flex items-center space-x-2 text-white cursor-pointer select-none font-medium">
                <input type="checkbox"
                       name="remember"
                       {{ old('remember') ? 'checked' : '' }}
                       class="w-3.5 h-3.5 rounded bg-[#9c2d05] border-white/60 text-white focus:ring-white">
                <span>Ingat Saya</span>
            </label>

            <a href="{{ route('password.request') }}" class="text-white hover:text-[#fdfbf7] underline font-bold transition-colors">
                Lupa Kata Sandi?
            </a>
        </div>
    </div>

    <div class="pt-3">
        <button type="submit"
                class="w-full min-h-[46px] py-3 px-6 rounded-full bg-white hover:bg-[#fdfbf7] active:scale-[0.98] text-[#b83606] font-extrabold text-sm shadow-lg shadow-black/15 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            Masuk ke Portal
        </button>
    </div>
</form>

<div class="text-center pt-1">
    <div class="text-xs text-white/95">
        <span>Belum memiliki akun?</span>
        <a href="{{ route('register') }}" class="block mt-0.5 text-white hover:underline font-extrabold">
            Daftar Sekarang
        </a>
    </div>
</div>
@endsection
