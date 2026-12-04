@extends('layouts.app')

@php
    $pageTitle = 'Penyaluran Bantuan Sosial (Distributions)';
    $pageSubtitle = 'Jadwalkan distribusi logistik lapangan, monitoring pengiriman, dan verifikasi bukti serah terima bantuan.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => ''],
        ['label' => 'Penyaluran Bantuan', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.assistance.distribution-table />
</div>
@endsection

