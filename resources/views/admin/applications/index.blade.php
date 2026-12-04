@extends('layouts.app')

@php
    $pageTitle = 'Daftar Pengajuan Bantuan Sosial';
    $pageSubtitle = 'Telaah berkas permohonan mustahik, evaluasi hasil survei lapangan, dan putuskan persetujuan bantuan sosial.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => ''],
        ['label' => 'Pengajuan Bantuan', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.assistance.application-table />
</div>
@endsection

