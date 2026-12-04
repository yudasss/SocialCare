@extends('layouts.app')

@php
    $pageTitle = 'Daftar Donasi Uang';
    $pageSubtitle = 'Kelola seluruh transaksi donasi uang masuk, verifikasi bukti pembayaran transfer, dan rekonsiliasi kas lembaga.';
    $breadcrumbs = [
        ['label' => 'Donasi', 'url' => ''],
        ['label' => 'Donasi Uang', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.donation.money-donation-table />
</div>
@endsection

