@extends('layouts.app')

@php
    $pageTitle = 'Permohonan Bantuan Saya';
    $pageSubtitle = 'Pantau jejak status pengajuan bantuan sosial Anda mulai dari verifikasi berkas, survei lapangan, hingga bantuan disalurkan.';
    $breadcrumbs = [
        ['label' => 'Layanan Pemohon', 'url' => ''],
        ['label' => 'Pengajuan Saya', 'url' => route('beneficiary.applications.index')]
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:beneficiary.my-applications />
</div>
@endsection

