@extends('layouts.app')

@php
    $pageTitle = 'Ringkasan Keuangan & Arus Kas';
    $pageSubtitle = 'Dashboard transparansi keuangan, mutasi buku kas besar, dan alokasi dana program donasi.';
    $breadcrumbs = [
        ['label' => 'Keuangan & Audit', 'url' => route('admin.finances.index')],
        ['label' => 'Ringkasan Keuangan', 'url' => '']
    ];
@endphp

@section('dashboard-content')
    <livewire:admin.finance.financial-overview :defaultTab="$defaultTab ?? 'summary'" />
@endsection

