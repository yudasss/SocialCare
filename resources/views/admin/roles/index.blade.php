@extends('layouts.app')

@php
    $pageTitle = 'Hak Akses Role & Permissions';
    $pageSubtitle = 'Konfigurasi hak akses operasional 10 peran sistem SocialCare berbasis Spatie RBAC & Pemisahan Tugas (SoD).';
    $breadcrumbs = [
        ['label' => 'Administrasi', 'url' => ''],
        ['label' => 'Role & Permissions', 'url' => route('admin.roles.index')]
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.role.role-permission-manager />
</div>
@endsection

