@extends('layouts.app')

@php
    $pageTitle = 'Layanan Pengaduan & Aspirasi Publik';
    $pageSubtitle = 'Pusat penanganan keluhan donatur, mustahik, serta pengaduan dugaan kecurangan penyaluran bantuan sosial.';
    $breadcrumbs = [
        ['label' => 'Aspirasi & Aduan', 'url' => route('admin.complaints.index')],
        ['label' => 'Daftar Tiket', 'url' => '']
    ];
@endphp

@section('dashboard-content')
    <livewire:admin.complaint.complaint-table />
@endsection

