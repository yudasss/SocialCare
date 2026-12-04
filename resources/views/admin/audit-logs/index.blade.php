@extends('layouts.app')

@php
    $pageTitle = 'Audit Trail & Rekam Jejak Aktivitas';
    $pageSubtitle = 'Pengawasan kepatuhan sistem, log aktivitas pengguna real-time, audit keamanan, dan pemisahan tugas (SoD).';
    $breadcrumbs = [
        ['label' => 'Keuangan & Audit', 'url' => route('admin.finances.index')],
        ['label' => 'Audit Trail', 'url' => '']
    ];
@endphp

@section('dashboard-content')
    <livewire:admin.reports.audit-log-table />
@endsection

