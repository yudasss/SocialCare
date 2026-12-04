@extends('layouts.app')

@php
    $pageTitle = 'Laporan Akuntabilitas & Transparansi Publik';
    $pageSubtitle = 'Rekapitulasi komprehensif penghimpunan donasi, penyaluran bantuan sosial, beban pengeluaran, dan transparansi publik.';
    $breadcrumbs = [
        ['label' => 'Keuangan & Audit', 'url' => route('admin.finances.index')],
        ['label' => 'Laporan Akuntabilitas', 'url' => '']
    ];
@endphp

@section('dashboard-content')
    <livewire:admin.reports.report-dashboard :defaultTab="$defaultTab ?? 'donations'" />
@endsection

