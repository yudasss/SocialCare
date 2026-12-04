@extends('layouts.app')

@php
    $pageTitle = $organization->name;
    $pageSubtitle = 'Profil detail lembaga, legalitas operasional, performa donasi, dan manajemen staf.';
    $hidePageHeader = true;
    $breadcrumbs = [
        ['label' => 'Organisasi', 'url' => route('admin.organizations.index')],
        ['label' => $organization->name, 'url' => ''],
    ];
@endphp

@section('dashboard-content')
<div class="max-w-7xl mx-auto space-y-7" x-data="{ activeTab: 'overview' }">
    {{-- 1. EDITORIAL WARM IVORY ORGANIZATION PROFILE HEADER --}}
    <section class="relative overflow-hidden bg-[#fdfbf7] rounded-[28px] border border-[#e5dfd4] p-6 sm:p-8 shadow-sm space-y-6">
        <div class="pointer-events-none absolute -top-24 -right-20 w-72 h-72 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.organizations.index') }}"
               class="inline-flex items-center space-x-2 min-h-[40px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Kembali ke Direktori Organisasi</span>
            </a>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($organization->status === 'active' || $organization->status === 'verified')
                    <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                        <span class="capitalize">{{ $organization->status === 'verified' ? 'Terverifikasi' : 'Aktif' }}</span>
                    </span>
                @elseif ($organization->status === 'pending')
                    <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Tertunda</span>
                    </span>
                @elseif ($organization->status === 'suspended')
                    <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        <span>Ditangguhkan</span>
                    </span>
                @else
                    <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#0f172a] border border-[#e2d8c7]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#78716c]"></span>
                        <span class="capitalize">{{ $organization->status }}</span>
                    </span>
                @endif

                @can('organizations.manage')
                    <a href="{{ route('admin.organizations.settings', $organization) }}"
                       class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full text-xs font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] shadow-sm transition-colors">
                        <x-icon name="settings" class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Pengaturan Tenant</span>
                    </a>
                @endcan
            </div>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center space-x-4 min-w-0">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#cf3e09] text-white font-black text-2xl sm:text-3xl flex items-center justify-center shrink-0 shadow-lg shadow-[#cf3e09]/25">
                    {{ strtoupper(substr($organization->name, 0, 2)) }}
                </div>
                <div class="min-w-0 space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07] block">Profil Lembaga Mitra SocialCare</span>
                    <h1 class="text-2xl sm:text-3xl font-black text-[#0f172a] tracking-tight leading-tight truncate">{{ $organization->name }}</h1>
                    <p class="text-xs sm:text-sm text-[#57534e]">
                        <span class="font-mono font-semibold text-[#0f172a]">/{{ $organization->slug }}</span>
                        &bull; SK Legalitas: <strong class="text-[#0f172a]">{{ $organization->legal_number ?? 'Belum Diisi' }}</strong>
                        &bull; Bergabung {{ $organization->created_at->format('d M Y') }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Summary Stat Cards Row --}}
        <div class="relative z-10 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 pt-2 border-t border-[#ebe4d9]">
            <div class="p-4 rounded-2xl bg-[#cf3e09] text-white shadow-md shadow-[#cf3e09]/15">
                <p class="text-[10px] font-bold text-white/90 uppercase tracking-wider">Donasi Terverifikasi</p>
                <p class="text-base sm:text-lg font-black text-white mt-1 truncate" title="Rp {{ number_format($verifiedDonationsTotal, 0, ',', '.') }}">
                    Rp {{ number_format($verifiedDonationsTotal, 0, ',', '.') }}
                </p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-[#e2d8c7]">
                <p class="text-[10px] font-bold text-[#57534e] uppercase tracking-wider">Program Donasi</p>
                <p class="text-base sm:text-lg font-black text-[#cf3e09] mt-1">
                    {{ $organization->programs_count }} <span class="text-xs font-medium text-[#57534e]">Kampanye</span>
                </p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-[#e2d8c7]">
                <p class="text-[10px] font-bold text-[#57534e] uppercase tracking-wider">Mustahik Binaan</p>
                <p class="text-base sm:text-lg font-black text-[#0f172a] mt-1">
                    {{ $organization->beneficiaries_count }} <span class="text-xs font-medium text-[#57534e]">Penerima</span>
                </p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-[#e2d8c7]">
                <p class="text-[10px] font-bold text-[#57534e] uppercase tracking-wider">Staf Pengelola</p>
                <p class="text-base sm:text-lg font-black text-[#0f172a] mt-1">
                    {{ $organization->users_count }} <span class="text-xs font-medium text-[#57534e]">Akun</span>
                </p>
            </div>
        </div>
    </section>

    {{-- Tab Pill Switcher --}}
    <div class="flex flex-wrap items-center gap-2 bg-[#fdfbf7] p-2 rounded-full border border-[#e5dfd4] w-fit max-w-full overflow-x-auto">
        <button type="button"
                @click="activeTab = 'overview'"
                :class="activeTab === 'overview' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70'"
                class="min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all inline-flex items-center space-x-2 shrink-0 cursor-pointer">
            <x-icon name="info" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Ringkasan &amp; Legalitas</span>
        </button>

        <button type="button"
                @click="activeTab = 'programs'"
                :class="activeTab === 'programs' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70'"
                class="min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all inline-flex items-center space-x-2 shrink-0 cursor-pointer">
            <x-icon name="layers" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Program Donasi ({{ $programs->count() }})</span>
        </button>

        <button type="button"
                @click="activeTab = 'staff'"
                :class="activeTab === 'staff' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70'"
                class="min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all inline-flex items-center space-x-2 shrink-0 cursor-pointer">
            <x-icon name="users" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Staf &amp; Pengelola ({{ $staff->count() }})</span>
        </button>

        <button type="button"
                @click="activeTab = 'audit'"
                :class="activeTab === 'audit' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70'"
                class="min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all inline-flex items-center space-x-2 shrink-0 cursor-pointer">
            <x-icon name="file-text" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>Riwayat Audit Trail</span>
        </button>
    </div>

    {{-- Tab 1: Overview --}}
    <div x-show="activeTab === 'overview'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-[28px] p-6 sm:p-7 border border-[#e5dfd4] shadow-sm">
                <h2 class="text-sm font-black text-[#0f172a] pb-3 border-b border-[#ebe4d9] flex items-center space-x-2.5 uppercase tracking-wider">
                    <span class="w-7 h-7 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon name="shield-check" class="w-3.5 h-3.5" />
                    </span>
                    <span>Identitas Legalitas &amp; Perizinan</span>
                </h2>

                <dl class="mt-4 divide-y divide-[#ebe4d9] text-xs sm:text-sm">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Nama Resmi Lembaga</dt>
                        <dd class="font-bold text-[#0f172a] text-right">{{ $organization->name }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">No. SK Kemenkumham / Legalitas</dt>
                        <dd class="font-bold text-[#b83606] bg-[#efe6d6] px-2.5 py-0.5 rounded-full border border-[#e2d8c7] text-right text-xs">
                            {{ $organization->legal_number ?? 'Belum Terdaftar' }}
                        </dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Status Keabsahan</dt>
                        <dd class="font-bold text-[#065f46] capitalize text-right">{{ $organization->status }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Tanggal Terdaftar Sistem</dt>
                        <dd class="font-semibold text-[#0f172a] text-right">{{ $organization->created_at->format('d F Y, H:i') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded-[28px] p-6 sm:p-7 border border-[#e5dfd4] shadow-sm">
                <h2 class="text-sm font-black text-[#0f172a] pb-3 border-b border-[#ebe4d9] flex items-center space-x-2.5 uppercase tracking-wider">
                    <span class="w-7 h-7 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon name="map-pin" class="w-3.5 h-3.5" />
                    </span>
                    <span>Domisili &amp; Kontak Kantor</span>
                </h2>

                <dl class="mt-4 divide-y divide-[#ebe4d9] text-xs sm:text-sm">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Email Korespondensi</dt>
                        <dd class="font-bold text-[#0f172a] text-right">{{ $organization->email }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">No. Telepon / Hotline</dt>
                        <dd class="font-semibold text-[#0f172a] text-right">{{ $organization->phone ?? 'Tidak Ada' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Alamat Kantor</dt>
                        <dd class="font-semibold text-[#0f172a] text-right max-w-xs">{{ $organization->address ?? 'Belum Diisi' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Kota / Provinsi</dt>
                        <dd class="font-semibold text-[#0f172a] text-right">
                            {{ $organization->city ?? '-' }}{{ $organization->province ? ', ' . $organization->province : '' }}
                        </dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-[#57534e]">Kode Pos</dt>
                        <dd class="font-mono font-semibold text-[#0f172a] text-right">{{ $organization->postal_code ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="bg-white rounded-[28px] p-6 sm:p-7 border border-[#e5dfd4] shadow-sm">
            <h2 class="text-sm font-black text-[#0f172a] pb-3 border-b border-[#ebe4d9] flex items-center space-x-2.5 uppercase tracking-wider">
                <span class="w-7 h-7 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                    <x-icon name="wallet" class="w-3.5 h-3.5" />
                </span>
                <span>Pengaturan Rekening &amp; Kas Lembaga</span>
            </h2>

            @php
                $bankAccounts = $organization->getSetting('bank_accounts', []);
            @endphp

            @if (! empty($bankAccounts) && is_array($bankAccounts))
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach ($bankAccounts as $bank)
                        <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7]">
                            <p class="text-xs font-bold text-[#0f172a]">{{ $bank['bank_name'] ?? 'Bank' }}</p>
                            <p class="text-base font-black text-[#cf3e09] mt-1 font-mono">{{ $bank['account_number'] ?? '-' }}</p>
                            <p class="text-[11px] text-[#57534e] mt-0.5">a.n. {{ $bank['account_holder'] ?? $organization->name }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4 p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] text-[#57534e] text-xs flex flex-wrap items-center justify-between gap-3">
                    <span>Rekening kas lembaga terintegrasi dengan modul keuangan SocialCare.</span>
                    @can('organizations.manage')
                        <a href="{{ route('admin.organizations.settings', $organization) }}" class="text-[#cf3e09] font-extrabold hover:underline">
                            Konfigurasi Rekening &rarr;
                        </a>
                    @endcan
                </div>
            @endif
        </div>
    </div>

    {{-- Tab 2: Programs --}}
    <div x-show="activeTab === 'programs'" class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-sm overflow-hidden" style="display: none;">
        <div class="p-6 border-b border-[#ebe4d9] flex flex-wrap items-center justify-between gap-3 bg-[#fdfbf7]">
            <div>
                <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Program Donasi Terselenggara</h2>
                <p class="text-xs text-[#57534e] mt-0.5">Daftar kampanye penggalangan dana yang dikelola oleh {{ $organization->name }}</p>
            </div>
            @can('programs.create')
                <a href="/admin/programs/create" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full text-xs font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] transition-colors shadow-xs">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    <span>Tambah Program</span>
                </a>
            @endcan
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase tracking-wider">
                        <th class="py-3 px-4 sm:px-6">Nama Program</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4 text-right">Target Dana</th>
                        <th class="py-3 px-4 text-right">Terkumpul</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebe4d9] text-[#0f172a]">
                    @forelse ($programs as $prog)
                        <tr class="hover:bg-[#fdfbf7]/80 transition-colors">
                            <td class="py-3.5 px-4 sm:px-6">
                                <p class="font-bold text-[#0f172a] truncate max-w-xs">{{ $prog->title }}</p>
                                <span class="text-[11px] font-mono text-[#57534e]">/{{ $prog->slug }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-[#57534e]">
                                {{ $prog->category->name ?? 'Umum' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-[#0f172a]">
                                Rp {{ number_format($prog->target_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-black text-[#cf3e09]">
                                Rp {{ number_format($prog->collected_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $prog->status === 'active' ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : 'bg-[#efe6d6] text-[#57534e]' }} capitalize">
                                    {{ $prog->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-[#78716c]">
                                <x-icon name="layers" class="w-8 h-8 mx-auto text-[#d6c9b4] mb-2" />
                                <p class="text-xs font-bold text-[#0f172a]">Belum Ada Program Donasi</p>
                                <p class="text-[11px] text-[#57534e] mt-0.5">Organisasi ini belum memiliki program penggalangan donasi terdaftar.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 3: Staff --}}
    <div x-show="activeTab === 'staff'" class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-sm overflow-hidden" style="display: none;">
        <div class="p-6 border-b border-[#ebe4d9] flex flex-wrap items-center justify-between gap-3 bg-[#fdfbf7]">
            <div>
                <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Staf &amp; Pengelola Organisasi</h2>
                <p class="text-xs text-[#57534e] mt-0.5">Daftar pengguna dengan hak akses operasional pada {{ $organization->name }}</p>
            </div>
            @can('users.create')
                <a href="/admin/users/create?organization_id={{ $organization->id }}" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full text-xs font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] transition-colors shadow-xs">
                    <x-icon name="user-plus" class="w-3.5 h-3.5" />
                    <span>Tambah Staf</span>
                </a>
            @endcan
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase tracking-wider">
                        <th class="py-3 px-4 sm:px-6">Nama Staf</th>
                        <th class="py-3 px-4">Alamat Email</th>
                        <th class="py-3 px-4">Role / Peran</th>
                        <th class="py-3 px-4 text-center">Status Verifikasi</th>
                        <th class="py-3 px-4 text-right">Terdaftar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebe4d9] text-[#0f172a]">
                    @forelse ($staff as $member)
                        <tr class="hover:bg-[#fdfbf7]/80 transition-colors">
                            <td class="py-3.5 px-4 sm:px-6">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 rounded-full bg-[#cf3e09] text-white font-bold flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </div>
                                    <span class="font-bold text-[#0f172a]">{{ $member->name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-[#57534e]">{{ $member->email }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7]">
                                    {{ $member->getRoleNames()->first() ?? 'Member' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($member->email_verified_at)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">Terverifikasi</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#efe6d6] text-[#57534e]">Belum Verifikasi</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right text-[#57534e] text-xs">
                                {{ $member->created_at->format('d M Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-[#78716c]">
                                <x-icon name="users" class="w-8 h-8 mx-auto text-[#d6c9b4] mb-2" />
                                <p class="text-xs font-bold text-[#0f172a]">Belum Ada Staf Terdaftar</p>
                                <p class="text-[11px] text-[#57534e] mt-0.5">Belum ada akun pengguna yang ditugaskan ke organisasi ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 4: Audit Logs --}}
    <div x-show="activeTab === 'audit'" class="bg-white rounded-[28px] border border-[#e5dfd4] shadow-sm overflow-hidden" style="display: none;">
        <div class="p-6 border-b border-[#ebe4d9] flex flex-wrap items-center justify-between gap-3 bg-[#fdfbf7]">
            <div>
                <h2 class="text-sm font-black text-[#0f172a] uppercase tracking-wider">Riwayat Audit Trail Lembaga</h2>
                <p class="text-xs text-[#57534e] mt-0.5">Catatan aktivitas penting dan perubahan status data pada organisasi ini</p>
            </div>
            @can('audit.view')
                <a href="/admin/audit-logs?organization_id={{ $organization->id }}" class="text-xs font-extrabold text-[#cf3e09] hover:underline">
                    Buka Log Lengkap &rarr;
                </a>
            @endcan
        </div>

        <div class="p-6 divide-y divide-[#ebe4d9]">
            @forelse ($activityLogs as $log)
                <div class="py-3.5 flex items-start justify-between gap-4 text-xs">
                    <div class="flex items-start space-x-3 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0 mt-0.5">
                            <x-icon name="clock" class="w-3.5 h-3.5" />
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-[#0f172a]">
                                {{ $log->user->name ?? 'Sistem' }}
                                <span class="font-bold text-[#cf3e09]">&bull; {{ $log->action }}</span>
                            </p>
                            <p class="text-[#57534e] mt-0.5">{{ $log->description }}</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-[#78716c] shrink-0">{{ $log->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <div class="py-10 text-center text-[#78716c]">
                    <x-icon name="file-text" class="w-8 h-8 mx-auto text-[#d6c9b4] mb-2" />
                    <p class="text-xs font-bold text-[#0f172a]">Belum Ada Rekaman Aktivitas</p>
                    <p class="text-[11px] text-[#57534e] mt-0.5">Setiap mutasi donasi, perubahan profil, dan distribusi bantuan akan terekam otomatis.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
