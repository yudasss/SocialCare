@extends('layouts.app')

@php
    $pageTitle = 'Direktori Program Donasi';
    $pageSubtitle = 'Kelola kampanye penggalangan dana sosial, target donasi, progres capaian, dan status publikasi multi-tenant.';
    $breadcrumbs = [
        ['label' => 'Program Donasi', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.program.program-table />
</div>
@endsection

