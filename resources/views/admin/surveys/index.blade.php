@extends('layouts.app')

@php
    $pageTitle = 'Survei Lapangan & Penilaian Kelayakan';
    $pageSubtitle = 'Verifikasi kondisi faktual mustahik, evaluasi desil kelayakan ekonomi, dan penetapan disposisi bantuan sosial.';
    $breadcrumbs = [
        ['label' => 'Bantuan Sosial', 'url' => ''],
        ['label' => 'Survei & Penilaian', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <livewire:admin.assistance.survey-assessment-index />
</div>
@endsection

