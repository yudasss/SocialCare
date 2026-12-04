@extends('layouts.app')

@php
    $pageTitle = 'Daftarkan Organisasi Baru';
    $pageSubtitle = 'Tambahkan tenant lembaga yayasan atau organisasi sosial baru ke dalam ekosistem platform SocialCare.';
    $breadcrumbs = [
        ['label' => 'Organisasi', 'url' => route('admin.organizations.index')],
        ['label' => 'Daftar Baru', 'url' => route('admin.organizations.create')]
    ];
@endphp

@section('dashboard-content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header Context Card -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 to-slate-800 p-6 text-white shadow-md relative overflow-hidden">
        <div class="relative z-10">
            <div class="inline-flex items-center space-x-2 px-2.5 py-1 rounded-lg bg-white/10 text-brand-300 text-xs font-semibold mb-2">
                <x-icon name="building-2" class="w-3.5 h-3.5" />
                <span>Multi-Tenant Enterprise SaaS</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight">Formulir Pendaftaran Organisasi Baru</h2>
            <p class="text-slate-300 text-xs sm:text-sm mt-1 max-w-2xl leading-relaxed">
                Setiap organisasi yang didaftarkan akan memiliki ruang isolasi data terpisah (multi-tenant), rekening buku kas sendiri, dan dapat menampung staf serta mustahik secara mandiri.
            </p>
        </div>
    </div>

    <!-- Form Card Container -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form action="{{ route('admin.organizations.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Bagian 1: Data Utama Lembaga -->
            <div>
                <div class="flex items-center space-x-2 pb-3 border-b border-slate-100">
                    <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-xs">
                        1
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Identitas & Legalitas Lembaga</h3>
                        <p class="text-xs text-slate-400">Nama resmi organisasi dan nomor perizinan</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Nama Lembaga -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nama Resmi Yayasan / Organisasi <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Yayasan Peduli Kasih Nusantara"
                               required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('name') border-rose-500 @enderror">
                        @error('name') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Email Resmi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Alamat Email Resmi Lembaga <span class="text-rose-500">*</span>
                        </label>
                        <input type="email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="kontak@pedulikasih.org"
                               required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('email') border-rose-500 @enderror">
                        @error('email') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Nomor Telepon -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon Kantor / Layanan</label>
                        <input type="text"
                               name="phone"
                               value="{{ old('phone') }}"
                               placeholder="Contoh: 021-7890123"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- Nomor Legalitas / SK Kemenkumham -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SK Kemenkumham / Izin PUB</label>
                        <input type="text"
                               name="legal_number"
                               value="{{ old('legal_number') }}"
                               placeholder="Contoh: AHU-0012345.AH.01.04.Tahun 2020"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                </div>
            </div>

            <!-- Bagian 2: Alamat & Wilayah Operasional -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center space-x-2 pb-3 border-b border-slate-100">
                    <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-xs">
                        2
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Alamat Kantor & Wilayah Operasional</h3>
                        <p class="text-xs text-slate-400">Lokasi domisili sekretariat yayasan</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Alamat Lengkap -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap</label>
                        <textarea name="address"
                                  rows="2"
                                  placeholder="Nama jalan, nomor gedung, kelurahan, kecamatan..."
                                  class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">{{ old('address') }}</textarea>
                    </div>

                    <!-- Kota / Kabupaten -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                        <input type="text"
                               name="city"
                               value="{{ old('city') }}"
                               placeholder="Contoh: Jakarta Selatan"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- Provinsi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi</label>
                        <input type="text"
                               name="province"
                               value="{{ old('province') }}"
                               placeholder="Contoh: DKI Jakarta"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- Kode Pos -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                        <input type="text"
                               name="postal_code"
                               value="{{ old('postal_code') }}"
                               placeholder="Contoh: 12730"
                               maxlength="10"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- Status Organisasi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Keaktifan Tenant</label>
                        <select name="status"
                                class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Aktif (Active)</option>
                            <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi (Pending)</option>
                            <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Ditangguhkan (Suspended)</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Non-aktif (Inactive)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('admin.organizations.index') }}"
                   class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors">
                    Kembali
                </a>
                <button type="submit"
                        class="inline-flex items-center space-x-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Daftarkan Organisasi</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

