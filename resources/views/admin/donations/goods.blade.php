@extends('layouts.app')

@php
    $pageTitle = 'Daftar Donasi Barang';
    $pageSubtitle = 'Kelola penerimaan donasi barang logistik, kurir ekspedisi, inventaris pergudangan, dan verifikasi fisik bantuan.';
    $breadcrumbs = [
        ['label' => 'Donasi', 'url' => ''],
        ['label' => 'Donasi Barang', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.donation.goods-donation-table />
</div>
@endsection

