@extends('layouts.app')

@php
    $pageTitle = 'Riwayat Donasi Saya';
    $pageSubtitle = 'Pantau seluruh kontribusi donasi uang dan barang yang Anda salurkan melalui platform SocialCare.';
    $breadcrumbs = [
        ['label' => 'Layanan Donatur', 'url' => ''],
        ['label' => 'Riwayat Donasi', 'url' => route('donor.donations.index')]
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:donor.donation-history />
</div>
@endsection

