@extends('layouts.app')

@php
    $pageTitle = 'Direktori Organisasi & Yayasan';
    $pageSubtitle = 'Kelola data profil lembaga, legalitas operasional, status verifikasi tenant, dan pantau sebaran yayasan.';
    $breadcrumbs = [
        ['label' => 'Organisasi', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div>
    <!-- Page Header Action Banner if Super Admin -->
    @if ($isSuperAdmin)
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center shrink-0">
                    <x-icon name="building-2" class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Manajemen Tenant Organisasi Multi-Lembaga</h2>
                    <p class="text-xs text-slate-500">Anda login sebagai Super Admin Platform dan dapat mengelola seluruh organisasi.</p>
                </div>
            </div>
            @can('organizations.manage')
                <div class="shrink-0">
                    <a href="/admin/organizations/create"
                       class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 transition-colors shadow-sm">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Daftarkan Organisasi Baru</span>
                    </a>
                </div>
            @endcan
        </div>
    @endif

    <!-- Livewire Organization Table Component -->
    <livewire:admin.organization.organization-table />
</div>
@endsection

