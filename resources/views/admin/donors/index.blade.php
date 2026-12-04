@extends('layouts.app')

@php
    $pageTitle = 'Direktori Donatur Terdaftar';
    $pageSubtitle = 'Kelola basis data donatur, profil kontak, preferensi donasi, frekuensi berdonasi, dan riwayat kontribusi kebaikan.';
    $breadcrumbs = [
        ['label' => 'Donatur', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.donor.donor-table />
</div>
@endsection

