@extends('layouts.app')

@php
    $pageTitle = 'Pengaturan Organisasi: ' . $organization->name;
    $pageSubtitle = 'Konfigurasi profil lembaga, legalitas resmi, rekening bank pencairan donasi, dan preferensi operasional.';
    $breadcrumbs = [
        ['label' => 'Organisasi', 'url' => route('admin.organizations.index')],
        ['label' => $organization->name, 'url' => route('admin.organizations.show', $organization)],
        ['label' => 'Pengaturan', 'url' => '']
    ];

    $bankAccountsData = !empty($bankAccounts) && is_array($bankAccounts) ? $bankAccounts : [
        [
            'bank_name' => '',
            'account_number' => '',
            'account_holder' => $organization->name,
            'branch' => ''
        ]
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6"
     x-data="{
         activeTab: 'profile',
         logoPreview: '{{ $organization->logo_url ?? '' }}',
         bankAccounts: {{ Js::from($bankAccountsData) }},
         addBankAccount() {
             this.bankAccounts.push({
                 bank_name: '',
                 account_number: '',
                 account_holder: '{{ addslashes($organization->name) }}',
                 branch: ''
             });
         },
         removeBankAccount(index) {
             if (this.bankAccounts.length > 1) {
                 this.bankAccounts.splice(index, 1);
             } else {
                 this.bankAccounts[0] = { bank_name: '', account_number: '', account_holder: '', branch: '' };
             }
         },
         previewLogo(event) {
             const file = event.target.files[0];
             if (file) {
                 const reader = new FileReader();
                 reader.onload = (e) => { this.logoPreview = e.target.result; };
                 reader.readAsDataURL(file);
             }
         }
     }">

    <!-- Alert Notifikasi Flash -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start space-x-3 shadow-xs">
            <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
            <div class="flex-1">
                <p class="font-bold">Berhasil Disimpan</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start space-x-3 shadow-xs">
            <x-icon name="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
            <div class="flex-1">
                <p class="font-bold">Terdapat Kesalahan Pengisian Formulir</p>
                <ul class="list-disc list-inside text-xs text-rose-700 mt-1 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Kartu Header Ringkas -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 rounded-2xl bg-brand-50 text-brand-700 font-extrabold flex items-center justify-center text-xl shrink-0 border border-brand-200/80 shadow-xs overflow-hidden">
                <template x-if="logoPreview">
                    <img :src="logoPreview" alt="Logo Organisasi" class="w-full h-full object-cover">
                </template>
                <template x-if="!logoPreview">
                    <span>{{ substr($organization->name, 0, 2) }}</span>
                </template>
            </div>
            <div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight">{{ $organization->name }}</h2>
                <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-500">
                    <span class="font-mono">/{{ $organization->slug }}</span>
                    <span>&bull;</span>
                    <span>SK: <strong class="text-slate-700">{{ $organization->legal_number ?? 'Belum ada' }}</strong></span>
                    <span>&bull;</span>
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $organization->status === 'active' || $organization->status === 'verified' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $organization->status === 'active' || $organization->status === 'verified' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        <span class="capitalize">{{ $organization->status }}</span>
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center space-x-3 shrink-0">
            <a href="{{ route('admin.organizations.show', $organization) }}"
               class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                <x-icon name="arrow-left" class="w-4 h-4 text-slate-500" />
                <span>Lihat Profil Detail</span>
            </a>
        </div>
    </div>

    <!-- Navigasi Tab Pengaturan -->
    <div class="border-b border-slate-200">
        <nav class="flex space-x-4 sm:space-x-8 text-xs sm:text-sm font-semibold overflow-x-auto">
            <button type="button"
                    @click="activeTab = 'profile'"
                    :class="activeTab === 'profile' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2 shrink-0">
                <x-icon name="home" class="w-4 h-4" />
                <span>Profil & Logo</span>
            </button>

            <button type="button"
                    @click="activeTab = 'legal'"
                    :class="activeTab === 'legal' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2 shrink-0">
                <x-icon name="shield-check" class="w-4 h-4" />
                <span>Legalitas & Perizinan</span>
            </button>

            <button type="button"
                    @click="activeTab = 'address'"
                    :class="activeTab === 'address' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2 shrink-0">
                <x-icon name="map-pin" class="w-4 h-4" />
                <span>Domisili & Kantor</span>
            </button>

            <button type="button"
                    @click="activeTab = 'bank'"
                    :class="activeTab === 'bank' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2 shrink-0">
                <x-icon name="wallet" class="w-4 h-4" />
                <span>Rekening Bank Kas</span>
            </button>

            <button type="button"
                    @click="activeTab = 'preferences'"
                    :class="activeTab === 'preferences' ? 'border-brand-500 text-brand-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    class="py-3 px-1 border-b-2 transition-colors flex items-center space-x-2 shrink-0">
                <x-icon name="settings" class="w-4 h-4" />
                <span>Preferensi Sistem</span>
            </button>
        </nav>
    </div>

    <!-- FORM UTAMA PENGATURAN ORGANISASI -->
    <form method="POST"
          action="{{ route('admin.organizations.update', $organization) }}"
          enctype="multipart/form-data"
          class="space-y-6">
        @csrf
        @method('PUT')

        <!-- TAB 1: PROFIL & LOGO -->
        <div x-show="activeTab === 'profile'" class="space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Identitas Utama Organisasi / Yayasan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Informasi dasar yang tampil pada portal publik donatur dan tanda terima resmi.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Nama Organisasi -->
                    <div class="space-y-1.5">
                        <label for="name" class="block text-xs font-bold text-slate-700">Nama Resmi Lembaga <span class="text-rose-500">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name', $organization->name) }}"
                               required
                               placeholder="Contoh: Yayasan Peduli Sesama"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        @error('name')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email Resmi -->
                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-bold text-slate-700">Email Resmi / Korespondensi <span class="text-rose-500">*</span></label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email', $organization->email) }}"
                               required
                               placeholder="kontak@lembaga.org"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        @error('email')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nomor Telepon -->
                    <div class="space-y-1.5">
                        <label for="phone" class="block text-xs font-bold text-slate-700">No. Telepon / Layanan Hotline</label>
                        <input type="text"
                               id="phone"
                               name="phone"
                               value="{{ old('phone', $organization->phone) }}"
                               placeholder="Contoh: 021-88997766 atau 081234567890"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        @error('phone')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status Lembaga (Super Admin Only / Read-only untuk Admin Org) -->
                    <div class="space-y-1.5">
                        <label for="status" class="block text-xs font-bold text-slate-700">Status Keabsahan Tenant</label>
                        @if ($user->isSuperAdmin())
                            <select id="status"
                                    name="status"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                                <option value="active" {{ old('status', $organization->status) === 'active' ? 'selected' : '' }}>Aktif (Active)</option>
                                <option value="pending" {{ old('status', $organization->status) === 'pending' ? 'selected' : '' }}>Tertunda (Pending)</option>
                                <option value="suspended" {{ old('status', $organization->status) === 'suspended' ? 'selected' : '' }}>Ditangguhkan (Suspended)</option>
                                <option value="inactive" {{ old('status', $organization->status) === 'inactive' ? 'selected' : '' }}>Non-aktif (Inactive)</option>
                            </select>
                        @else
                            <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-700 flex items-center justify-between">
                                <span class="capitalize font-bold">{{ $organization->status }}</span>
                                <span class="text-[10px] text-slate-400 font-medium">(Hanya Super Admin Platform yang berwenang mengubah status)</span>
                            </div>
                        @endif
                        @error('status')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Bagian Upload Logo Yayasan -->
                <div class="pt-6 border-t border-slate-100">
                    <label class="block text-xs font-bold text-slate-700 mb-2">Logo Resmi Lembaga</label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                        <div class="w-24 h-24 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-300 flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" alt="Logo Preview" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!logoPreview">
                                <div class="text-center p-2 text-slate-400">
                                    <x-icon name="image" class="w-6 h-6 mx-auto mb-1 text-slate-300" />
                                    <span class="text-[10px]">Belum ada</span>
                                </div>
                            </template>
                        </div>

                        <div class="flex-1 space-y-2">
                            <input type="file"
                                   id="logo"
                                   name="logo"
                                   accept="image/jpeg,image/png,image/jpg,image/webp,image/svg+xml"
                                   @change="previewLogo($event)"
                                   class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 transition-colors cursor-pointer">
                            <p class="text-[11px] text-slate-500">
                                Format yang didukung: <strong>PNG, JPG, JPEG, WEBP, SVG</strong>. Ukuran maksimum berkas: <strong>2 MB</strong>.
                            </p>
                            @error('logo')
                                <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: LEGALITAS & PERIZINAN -->
        <div x-show="activeTab === 'legal'" class="space-y-6" style="display: none;">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Legalitas & Izin Operasional Lembaga</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Dokumen hukum terdaftar untuk menjaga transparansi dan kepercayaan donatur publik.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- No. SK Kemenkumham -->
                    <div class="space-y-1.5">
                        <label for="legal_number" class="block text-xs font-bold text-slate-700">No. SK Kemenkumham / Izin PUB</label>
                        <input type="text"
                               id="legal_number"
                               name="legal_number"
                               value="{{ old('legal_number', $organization->legal_number) }}"
                               placeholder="Contoh: AHU-0012345.AH.01.04.Tahun 2021"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        @error('legal_number')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- NPWP Lembaga -->
                    <div class="space-y-1.5">
                        <label for="npwp" class="block text-xs font-bold text-slate-700">NPWP Resmi Lembaga</label>
                        <input type="text"
                               id="npwp"
                               name="settings[npwp]"
                               value="{{ old('settings.npwp', $organization->getSetting('npwp')) }}"
                               placeholder="Contoh: 01.234.567.8-012.000"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    </div>

                    <!-- Nomor Izin Operasional Dinsos -->
                    <div class="space-y-1.5">
                        <label for="license_number" class="block text-xs font-bold text-slate-700">Nomor Tanda Daftar Dinsos</label>
                        <input type="text"
                               id="license_number"
                               name="settings[license_number]"
                               value="{{ old('settings.license_number', $organization->getSetting('license_number')) }}"
                               placeholder="Contoh: 460/123/Dinsos/2023"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    </div>

                    <!-- Tanggal Berdiri Yayasan -->
                    <div class="space-y-1.5">
                        <label for="establishment_date" class="block text-xs font-bold text-slate-700">Tanggal Pendirian Akta</label>
                        <input type="date"
                               id="establishment_date"
                               name="settings[establishment_date]"
                               value="{{ old('settings.establishment_date', $organization->getSetting('establishment_date')) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: DOMISILI & KANTOR -->
        <div x-show="activeTab === 'address'" class="space-y-6" style="display: none;">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Alamat Kantor & Domisili Operasional</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Lokasi sekretariat atau kantor operasional yayasan untuk keperluan korespondensi.</p>
                </div>

                <div class="space-y-4">
                    <!-- Alamat Lengkap -->
                    <div class="space-y-1.5">
                        <label for="address" class="block text-xs font-bold text-slate-700">Alamat Kantor Lengkap</label>
                        <textarea id="address"
                                  name="address"
                                  rows="3"
                                  placeholder="Nama jalan, nomor gedung/rumah, RT/RW, kelurahan, kecamatan"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">{{ old('address', $organization->address) }}</textarea>
                        @error('address')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Kota / Kabupaten -->
                        <div class="space-y-1.5">
                            <label for="city" class="block text-xs font-bold text-slate-700">Kota / Kabupaten</label>
                            <input type="text"
                                   id="city"
                                   name="city"
                                   value="{{ old('city', $organization->city) }}"
                                   placeholder="Contoh: Jakarta Selatan"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                            @error('city')
                                <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Provinsi -->
                        <div class="space-y-1.5">
                            <label for="province" class="block text-xs font-bold text-slate-700">Provinsi</label>
                            <input type="text"
                                   id="province"
                                   name="province"
                                   value="{{ old('province', $organization->province) }}"
                                   placeholder="Contoh: DKI Jakarta"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                            @error('province')
                                <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Kode Pos -->
                        <div class="space-y-1.5">
                            <label for="postal_code" class="block text-xs font-bold text-slate-700">Kode Pos</label>
                            <input type="text"
                                   id="postal_code"
                                   name="postal_code"
                                   value="{{ old('postal_code', $organization->postal_code) }}"
                                   placeholder="Contoh: 12340"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                            @error('postal_code')
                                <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: REKENING BANK PENCAIRAN DONASI -->
        <div x-show="activeTab === 'bank'" class="space-y-6" style="display: none;">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Rekening Bank Kas & Penampungan Donasi</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar rekening bank resmi lembaga untuk menerima pencairan dana kampanye donasi.</p>
                    </div>

                    <button type="button"
                            @click="addBankAccount()"
                            class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-200 transition-colors shrink-0">
                        <x-icon name="plus" class="w-4 h-4 text-brand-600" />
                        <span>Tambah Rekening Bank</span>
                    </button>
                </div>

                <!-- Repeater Kartu Rekening Bank -->
                <div class="space-y-4">
                    <template x-for="(account, index) in bankAccounts" :key="index">
                        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 relative space-y-4 transition-all">
                            <div class="flex items-center justify-between border-b border-slate-200/60 pb-3">
                                <div class="flex items-center space-x-2">
                                    <span class="w-6 h-6 rounded-lg bg-brand-600 text-white font-black text-xs flex items-center justify-center" x-text="index + 1"></span>
                                    <h4 class="text-xs font-bold text-slate-800" x-text="account.bank_name || 'Rekening Bank Baru'"></h4>
                                </div>
                                <button type="button"
                                        @click="removeBankAccount(index)"
                                        class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center space-x-1 transition-colors">
                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                    <span>Hapus</span>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div class="space-y-1">
                                    <label class="block text-[11px] font-bold text-slate-600">Nama Bank <span class="text-rose-500">*</span></label>
                                    <input type="text"
                                           :name="'bank_accounts[' + index + '][bank_name]'"
                                           x-model="account.bank_name"
                                           placeholder="Contoh: Bank Mandiri / BCA / BSI"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                                </div>

                                <div class="space-y-1">
                                    <label class="block text-[11px] font-bold text-slate-600">Nomor Rekening <span class="text-rose-500">*</span></label>
                                    <input type="text"
                                           :name="'bank_accounts[' + index + '][account_number]'"
                                           x-model="account.account_number"
                                           placeholder="Contoh: 127-00-1928374-1"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 font-mono focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                                </div>

                                <div class="space-y-1">
                                    <label class="block text-[11px] font-bold text-slate-600">Atas Nama Rekening <span class="text-rose-500">*</span></label>
                                    <input type="text"
                                           :name="'bank_accounts[' + index + '][account_holder]'"
                                           x-model="account.account_holder"
                                           placeholder="Nama resmi yayasan"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                                </div>

                                <div class="space-y-1">
                                    <label class="block text-[11px] font-bold text-slate-600">Kantor Cabang</label>
                                    <input type="text"
                                           :name="'bank_accounts[' + index + '][branch]'"
                                           x-model="account.branch"
                                           placeholder="Contoh: KC Sudirman Jakarta"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- TAB 5: PREFERENSI SISTEM & NOTIFIKASI -->
        <div x-show="activeTab === 'preferences'" class="space-y-6" style="display: none;">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Format Kuitansi & Pengaturan Sistem</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Konfigurasi format dokumen tanda terima donasi dan preferensi notifikasi lembaga.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Prefix Kuitansi Donasi -->
                    <div class="space-y-1.5">
                        <label for="receipt_prefix" class="block text-xs font-bold text-slate-700">Prefix Kuitansi Donasi</label>
                        <input type="text"
                               id="receipt_prefix"
                               name="settings[receipt_prefix]"
                               value="{{ old('settings.receipt_prefix', $organization->getSetting('receipt_prefix', 'SC-REC/')) }}"
                               placeholder="Contoh: REC-YP/"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 font-mono focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        <p class="text-[11px] text-slate-400">Prefix unik di awal nomor tanda terima donasi resmi.</p>
                    </div>

                    <!-- Email Notifikasi Operasional -->
                    <div class="space-y-1.5">
                        <label for="notification_email" class="block text-xs font-bold text-slate-700">Email Notifikasi Transaksi Masuk</label>
                        <input type="email"
                               id="notification_email"
                               name="settings[notification_email]"
                               value="{{ old('settings.notification_email', $organization->getSetting('notification_email', $organization->email)) }}"
                               placeholder="notifikasi@lembaga.org"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        <p class="text-[11px] text-slate-400">Email penerima ringkasan donasi dan permohonan bansos baru.</p>
                    </div>

                    <!-- Header Catatan Kuitansi -->
                    <div class="space-y-1.5 md:col-span-2">
                        <label for="receipt_header" class="block text-xs font-bold text-slate-700">Catatan Header Tanda Terima Donasi</label>
                        <input type="text"
                               id="receipt_header"
                               name="settings[receipt_header]"
                               value="{{ old('settings.receipt_header', $organization->getSetting('receipt_header', 'Tanda Terima Donasi Sah & Terverifikasi')) }}"
                               placeholder="Contoh: Bukti Pembayaran Donasi Resmi Terdaftar Kemensos RI"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    </div>

                    <!-- Footer Catatan Kuitansi -->
                    <div class="space-y-1.5 md:col-span-2">
                        <label for="receipt_footer" class="block text-xs font-bold text-slate-700">Catatan Kaki (Footer) Tanda Terima</label>
                        <textarea id="receipt_footer"
                                  name="settings[receipt_footer]"
                                  rows="2"
                                  placeholder="Contoh: Terima kasih atas kepedulian Anda. Donasi Anda disalurkan secara amanah dan diaudit secara berkala."
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">{{ old('settings.receipt_footer', $organization->getSetting('receipt_footer', 'Terima kasih atas kebaikan Anda bersama kami.')) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- BILAH AKSI SIMPAN -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs text-slate-500 flex items-center space-x-2">
                <x-icon name="info" class="w-4 h-4 text-slate-400 shrink-0" />
                <span>Seluruh perubahan data akan langsung terekam pada linimasa <strong>Audit Trail</strong> lembaga.</span>
            </div>

            <div class="flex items-center space-x-3 w-full sm:w-auto justify-end">
                <a href="{{ route('admin.organizations.show', $organization) }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                    Batal
                </a>

                <button type="submit"
                        class="inline-flex items-center space-x-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 active:bg-brand-700 transition-colors shadow-xs">
                    <x-icon name="check" class="w-4 h-4" />
                    <span>Simpan Seluruh Pengaturan</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

