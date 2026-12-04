@extends('layouts.app')

@php
    $pageTitle = 'Rincian Jejak Audit #' . $activityLog->id;
    $pageSubtitle = 'Inspeksi mendalam rekaman aktivitas sistem, metadata jaringan, dan integritas data audit trail.';
    $breadcrumbs = [
        ['label' => 'Keuangan & Audit', 'url' => route('admin.finances.index')],
        ['label' => 'Audit Trail', 'url' => route('admin.audit-logs.index')],
        ['label' => 'Log #' . $activityLog->id, 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    <!-- Top Action & Navigation Bar -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.audit-logs.index') }}"
           class="inline-flex items-center space-x-2 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Audit Trail</span>
        </a>

        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
            &check; Immutable Record (Terenkripsi)
        </span>
    </div>

    <!-- Header Summary Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <div class="flex items-start space-x-4">
                <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                    <x-icon name="shield" class="w-7 h-7" />
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900">Aktivitas {{ strtoupper($activityLog->action) }}</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-slate-100 text-slate-800">
                            #LOG-{{ $activityLog->id }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $activityLog->description }}
                    </p>
                </div>
            </div>

            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 md:text-right shrink-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Waktu Kejadian (Server Time)</span>
                <p class="text-sm font-mono font-black text-slate-900 mt-0.5">
                    {{ $activityLog->created_at?->format('d F Y, H:i:s') }} WIB
                </p>
                <p class="text-[11px] text-slate-400 mt-0.5">
                    {{ $activityLog->created_at?->diffForHumans() }}
                </p>
            </div>
        </div>

        <!-- Detail Grid Information -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 pt-6">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Aktor Pelaksana</span>
                <p class="text-sm font-bold text-slate-900">{{ $activityLog->user?->name ?? 'Sistem Otomatis' }}</p>
                <p class="text-[11px] text-slate-500">{{ $activityLog->user?->email ?? '-' }}</p>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Lembaga / Organisasi</span>
                <p class="text-sm font-bold text-slate-900">{{ $activityLog->organization?->name ?? 'Platform Global' }}</p>
                <p class="text-[11px] text-slate-400">Tenant ID: {{ $activityLog->organization_id ?? 'Global' }}</p>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Target Entitas (Subject)</span>
                @if ($activityLog->subject_type)
                    <p class="text-sm font-mono font-bold text-slate-900">{{ class_basename($activityLog->subject_type) }} #{{ $activityLog->subject_id }}</p>
                    <p class="text-[10px] text-slate-400 font-mono truncate" title="{{ $activityLog->subject_type }}">{{ $activityLog->subject_type }}</p>
                @else
                    <p class="text-sm text-slate-400 italic">Tidak Terikat Model Spesifik</p>
                @endif
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Alamat IP Klien</span>
                <p class="text-sm font-mono font-bold text-slate-900">{{ $activityLog->ip_address ?? '127.0.0.1' }}</p>
                <p class="text-[11px] text-emerald-600 font-semibold">Tervalidasi IPv4/IPv6</p>
            </div>
        </div>

        <!-- User Agent Metadata -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">User Agent (Browser / Client Fingerprint)</span>
            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 font-mono text-[11px] text-slate-700 break-all">
                {{ $activityLog->user_agent ?? 'User-Agent header tidak disediakan pada sesi permintaan.' }}
            </div>
        </div>

        <!-- Properties Payload JSON -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Payload State &amp; Data Perubahan (Properties JSON)</span>
                @if (!empty($activityLog->properties))
                    <span class="text-[10px] font-bold text-slate-500 font-mono">{{ count($activityLog->properties) }} atribut tercatat</span>
                @endif
            </div>

            @if (!empty($activityLog->properties))
                <pre class="bg-slate-950 text-emerald-400 p-5 rounded-2xl border border-slate-800 font-mono text-xs overflow-x-auto leading-relaxed shadow-inner">{{ json_encode($activityLog->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            @else
                <div class="bg-slate-50 rounded-2xl p-6 border border-slate-100 text-center text-slate-400 text-xs">
                    Tidak ada atribut payload data tambahan yang disertakan pada aktivitas ini.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

