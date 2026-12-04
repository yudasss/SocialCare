@extends('layouts.app')

@php
    $pageTitle = 'Direktori Penerima Manfaat (Mustahik)';
    $pageSubtitle = 'Kelola basis data calon dan penerima bantuan sosial, verifikasi kelayakan survei lapangan, dan penugasan petugas sosial.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => ''],
        ['label' => 'Penerima Bantuan', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.beneficiary.beneficiary-table />
</div>
@endsection

