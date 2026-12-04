@extends('layouts.app')

@php
    $pageTitle = 'Manajemen Pengguna & Staf';
    $pageSubtitle = 'Kelola seluruh akun pengguna, staf operasional yayasan, dan hak peran pada sistem SocialCare.';
    $breadcrumbs = [
        ['label' => 'Administrasi', 'url' => ''],
        ['label' => 'Pengguna & Staf', 'url' => route('admin.users.index')]
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.user.user-table />
</div>
@endsection

