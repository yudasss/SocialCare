@extends('layouts.public')

@section('public-content')
<div class="py-16 sm:py-24 bg-gradient-to-b from-brand-50/60 to-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center space-x-2 px-3 py-1 rounded-full text-xs font-semibold bg-brand-100 text-brand-800 border border-brand-200 mb-6 shadow-2xs">
            <x-icon name="heart" class="w-3.5 h-3.5 text-brand-600 fill-brand-600" />
            <span>Platform Donasi & Bantuan Sosial Akuntabel</span>
        </span>
        <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight max-w-3xl mx-auto leading-tight">
            Menghubungkan Kebaikan, Menyalurkan Kepedulian Secara <span class="text-brand-600">Transparan</span>.
        </h1>
        <p class="mt-4 text-base sm:text-lg text-slate-600 max-w-2xl mx-auto leading-relaxed">
            Sistem manajemen donasi modern untuk yayasan dan komunitas sosial. Terintegrasi penuh dengan database MySQL, pemisahan tugas (SoD), dan diaudit secara terbuka.
        </p>
        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
            <x-button href="/programs" size="lg" icon="heart">Lihat Program Donasi</x-button>
            <x-button href="/transparency" variant="outline" size="lg" icon="bar-chart-3">Laporan Transparansi</x-button>
        </div>
    </div>
</div>
@endsection
