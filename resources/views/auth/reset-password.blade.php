@extends('layouts.auth-split', [
    'title' => 'Atur Ulang Kata Sandi',
    'description' => 'Masukkan kata sandi baru yang aman untuk akun SocialCare Anda',
])

@section('auth-form')
<div>
    <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight leading-tight">Atur Ulang Sandi</h1>
    <p class="text-xs text-white/90 font-medium mt-1.5 leading-relaxed">
        Silakan masukkan kata sandi baru yang aman untuk akun SocialCare Anda.
    </p>
</div>

@if ($errors->any())
    <div class="p-3.5 rounded-2xl bg-[#7c1d05] border border-white/40 text-xs text-white font-medium space-y-1">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="space-y-1.5">
        <label for="email" class="block text-xs font-bold text-white">Alamat Email Akun</label>
        <input id="email"
               name="email"
               type="email"
               value="{{ old('email', $email) }}"
               required
               autofocus
               autocomplete="email"
               placeholder="nama@email.com"
               class="w-full min-h-[44px] px-5 py-2.5 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
    </div>

    <div class="space-y-1.5">
        <label for="password" class="block text-xs font-bold text-white">Kata Sandi Baru</label>
        <input id="password"
               name="password"
               type="password"
               required
               autocomplete="new-password"
               placeholder="Minimal 8 karakter kombinasi"
               class="w-full min-h-[44px] px-5 py-2.5 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
    </div>

    <div class="space-y-1.5">
        <label for="password_confirmation" class="block text-xs font-bold text-white">Konfirmasi Kata Sandi Baru</label>
        <input id="password_confirmation"
               name="password_confirmation"
               type="password"
               required
               autocomplete="new-password"
               placeholder="Ketik ulang kata sandi baru"
               class="w-full min-h-[44px] px-5 py-2.5 rounded-full bg-[#9c2d05] border border-[#f58a5d]/60 text-white placeholder-[#ffe0d3] text-sm focus:outline-none focus:ring-2 focus:ring-white focus:border-transparent transition-all">
    </div>

    <div class="pt-2">
        <button type="submit"
                class="w-full min-h-[46px] py-3 px-6 rounded-full bg-white hover:bg-[#fdfbf7] active:scale-[0.98] text-[#b83606] font-extrabold text-sm shadow-lg shadow-black/15 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            Perbarui Kata Sandi Saya
        </button>
    </div>
</form>

<div class="text-center pt-1">
    <a href="{{ route('login') }}" class="inline-flex items-center space-x-1.5 text-xs text-white hover:underline font-extrabold transition-colors">
        <x-icon name="arrow-left" class="w-3.5 h-3.5" aria-hidden="true" />
        <span>Batalkan dan Kembali ke Halaman Masuk</span>
    </a>
</div>
@endsection
