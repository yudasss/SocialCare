@extends('layouts.auth-split', [
    'title' => 'Lupa Kata Sandi',
    'description' => 'Pemulihan kata sandi akun portal donasi dan bantuan sosial SocialCare',
])

@section('auth-illustration')
@php
    $forgotIllusVer = @filemtime(public_path('images/forgot-password-illustration.png')) ?: time();
@endphp
<img src="{{ asset('images/forgot-password-illustration.png') }}?v={{ $forgotIllusVer }}"
     alt="Ilustrasi pemulihan kata sandi akun donasi SocialCare dengan perlindungan verifikasi email aman"
     width="810"
     height="705"
     fetchpriority="high"
     class="w-full max-w-[360px] sm:max-w-[410px] h-auto object-contain select-none">
@endsection

@section('auth-form')
<div>
    <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight leading-tight">Lupa Kata Sandi</h1>
    <p class="text-xs text-white/90 font-medium mt-1.5 leading-relaxed">
        Masukkan alamat email akun Anda untuk menerima tautan pemulihan kata sandi.
    </p>
</div>

@if (session('status'))
    <div class="p-3.5 rounded-2xl bg-[#9e2e05] border border-white/40 text-xs text-white font-medium flex items-start space-x-2.5">
        <x-icon name="check-circle" class="w-4 h-4 text-white shrink-0 mt-0.5" aria-hidden="true" />
        <span>{{ session('status') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="p-3.5 rounded-2xl bg-[#7c1d05] border border-white/40 text-xs text-white font-medium space-y-1">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="space-y-5">
    @csrf

    <div class="space-y-1.5">
        <label for="email" class="block text-xs font-bold text-white">
            Alamat Email Terdaftar
        </label>
        <input id="email"
               name="email"
               type="email"
               value="{{ old('email') }}"
               required
               autofocus
               autocomplete="email"
               placeholder="nama@email.com"
               class="w-full min-h-[44px] px-5 py-2.5 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
    </div>

    <div>
        <button type="submit"
                class="w-full min-h-[46px] py-3 px-6 rounded-full bg-white hover:bg-[#fdfbf7] active:scale-[0.98] text-[#b83606] font-extrabold text-sm shadow-lg shadow-black/15 transition-all inline-flex items-center justify-center space-x-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            <x-icon name="send" class="w-4 h-4" aria-hidden="true" />
            <span>Kirim Tautan Pemulihan</span>
        </button>
    </div>
</form>

<div class="p-3.5 rounded-2xl bg-[#9c2d05]/65 border border-white/25 text-[11px] text-white/95 space-y-1">
    <div class="flex items-center space-x-1.5 font-bold">
        <x-icon name="shield-check" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
        <span>Keamanan Akun SocialCare</span>
    </div>
    <p class="leading-relaxed text-white/90">
        Tautan reset kata sandi hanya berlaku selama 60 menit dan otomatis kedaluwarsa setelah digunakan.
    </p>
</div>

<div class="text-center pt-1">
    <a href="{{ route('login') }}" class="inline-flex items-center space-x-1.5 text-xs text-white hover:underline font-extrabold transition-colors">
        <x-icon name="arrow-left" class="w-3.5 h-3.5" aria-hidden="true" />
        <span>Kembali ke Halaman Masuk</span>
    </a>
</div>
@endsection
