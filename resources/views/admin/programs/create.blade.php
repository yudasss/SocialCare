@extends('layouts.app')

@php
    $pageTitle = 'Buat Program Donasi Baru';
    $pageSubtitle = 'Daftarkan kampanye penggalangan dana sosial, tentukan target dana, dan tetapkan jadwal penyaluran.';
    $breadcrumbs = [
        ['label' => 'Program Donasi', 'url' => route('admin.programs.index')],
        ['label' => 'Buat Program', 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6"
     x-data="{
         imagePreview: null,
         previewImage(event) {
             const file = event.target.files[0];
             if (file) {
                 const reader = new FileReader();
                 reader.onload = (e) => { this.imagePreview = e.target.result; };
                 reader.readAsDataURL(file);
             }
         }
     }">

    <!-- Alert Kesalahan Validasi -->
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

    <form method="POST"
          action="{{ route('admin.programs.store') }}"
          enctype="multipart/form-data"
          class="space-y-6">
        @csrf

        <!-- KARTU 1: INFORMASI UTAMA PROGRAM -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Identitas Utama Program Donasi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Informasi pokok kampanye yang akan tampil di halaman direktori dan portal publik.</p>
            </div>

            <div class="space-y-4">
                <!-- Judul Program -->
                <div class="space-y-1.5">
                    <label for="title" class="block text-xs font-bold text-slate-700">Judul Kampanye Donasi <span class="text-rose-500">*</span></label>
                    <input type="text"
                           id="title"
                           name="title"
                           value="{{ old('title') }}"
                           required
                           placeholder="Contoh: Bantuan Sembako & Nutrisi Yatim Dhuafa 2026"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    @error('title')
                        <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Pemilihan Organisasi (Khusus Super Admin) -->
                    @if ($user->isSuperAdmin())
                        <div class="space-y-1.5">
                            <label for="organization_id" class="block text-xs font-bold text-slate-700">Yayasan / Lembaga Pengampu <span class="text-rose-500">*</span></label>
                            <select id="organization_id"
                                    name="organization_id"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                                <option value="">-- Pilih Lembaga Pengampu --</option>
                                @foreach ($organizations as $org)
                                    <option value="{{ $org->id }}" {{ old('organization_id') == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('organization_id')
                                <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <!-- Kategori Donasi -->
                    <div class="space-y-1.5 {{ !$user->isSuperAdmin() ? 'md:col-span-2' : '' }}">
                        <label for="donation_category_id" class="block text-xs font-bold text-slate-700">Kategori Program <span class="text-rose-500">*</span></label>
                        <select id="donation_category_id"
                                name="donation_category_id"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                            <option value="">-- Pilih Kategori Donasi --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('donation_category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('donation_category_id')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Target Penggalangan Dana -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="target_amount" class="block text-xs font-bold text-slate-700">Target Dana Donasi (Rp) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rp</span>
                            <input type="number"
                                   id="target_amount"
                                   name="target_amount"
                                   value="{{ old('target_amount', 10000000) }}"
                                   min="0"
                                   step="1000"
                                   required
                                   placeholder="Contoh: 50000000"
                                   class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 font-mono focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                        </div>
                        @error('target_amount')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="status" class="block text-xs font-bold text-slate-700">Status Awal Program</label>
                        <select id="status"
                                name="status"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Aktif (Siap Menerima Donasi)</option>
                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draf (Penyusunan Internal)</option>
                            <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Ditangguhkan</option>
                        </select>
                        @error('status')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Ringkasan Singkat -->
                <div class="space-y-1.5">
                    <label for="summary" class="block text-xs font-bold text-slate-700">Ringkasan Singkat Program</label>
                    <textarea id="summary"
                              name="summary"
                              rows="2"
                              maxlength="500"
                              placeholder="Deskripsi singkat 1-2 kalimat yang tampil pada kartu pratinjau kampanye..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">{{ old('summary') }}</textarea>
                    <p class="text-[10px] text-slate-400">Maksimal 500 karakter.</p>
                    @error('summary')
                        <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Deskripsi Cerita Lengkap -->
                <div class="space-y-1.5">
                    <label for="description" class="block text-xs font-bold text-slate-700">Deskripsi Lengkap Kampanye <span class="text-rose-500">*</span></label>
                    <textarea id="description"
                              name="description"
                              rows="6"
                              required
                              placeholder="Ceritakan latar belakang, kondisi penerima manfaat, dan bagaimana donasi akan disalurkan secara rinci..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- KARTU 2: JADWAL & FOTO UNGGULAN -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Periode Waktu & Gambar Kampanye</h3>
                <p class="text-xs text-slate-500 mt-0.5">Atur durasi penggalangan dana dan unggah poster visual program.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Tanggal Mulai -->
                <div class="space-y-1.5">
                    <label for="start_date" class="block text-xs font-bold text-slate-700">Tanggal Mulai <span class="text-rose-500">*</span></label>
                    <input type="date"
                           id="start_date"
                           name="start_date"
                           value="{{ old('start_date', date('Y-m-d')) }}"
                           required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    @error('start_date')
                        <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Selesai -->
                <div class="space-y-1.5">
                    <label for="end_date" class="block text-xs font-bold text-slate-700">Tanggal Berakhir (Batas Waktu)</label>
                    <input type="date"
                           id="end_date"
                           name="end_date"
                           value="{{ old('end_date') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                    <p class="text-[10px] text-slate-400">Kosongkan jika program berkelanjutan tanpa batas waktu.</p>
                    @error('end_date')
                        <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Upload Gambar Unggulan -->
            <div class="pt-6 border-t border-slate-100">
                <label class="block text-xs font-bold text-slate-700 mb-2">Foto / Poster Unggulan Kampanye</label>
                <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                    <div class="w-36 h-24 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-300 flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
                        <template x-if="imagePreview">
                            <img :src="imagePreview" alt="Pratinjau Foto" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!imagePreview">
                            <div class="text-center p-2 text-slate-400">
                                <x-icon name="image" class="w-6 h-6 mx-auto mb-1 text-slate-300" />
                                <span class="text-[10px]">Pilih Foto</span>
                            </div>
                        </template>
                    </div>

                    <div class="flex-1 space-y-2">
                        <input type="file"
                               id="featured_image"
                               name="featured_image"
                               accept="image/jpeg,image/png,image/jpg,image/webp"
                               @change="previewImage($event)"
                               class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 transition-colors cursor-pointer">
                        <p class="text-[11px] text-slate-500">
                            Format yang didukung: <strong>JPG, JPEG, PNG, WEBP</strong>. Ukuran maksimum: <strong>2 MB</strong>.
                        </p>
                        @error('featured_image')
                            <p class="text-rose-500 text-[11px] font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- KARTU 3: PENGATURAN PUBLIKASI & TINGKAT KEDARURATAN -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Visibilitas & Kedaruratan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Tentukan bagaimana program donasi ditampilkan kepada masyarakat publik.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <!-- Checkbox Terbitkan Langsung -->
                <label class="flex items-start space-x-3 p-4 rounded-xl border border-slate-200 hover:bg-slate-50/60 transition-colors cursor-pointer">
                    <input type="checkbox"
                           name="is_published"
                           value="1"
                           {{ old('is_published', '1') ? 'checked' : '' }}
                           class="w-4 h-4 mt-0.5 rounded text-brand-600 focus:ring-brand-500 border-slate-300">
                    <div>
                        <span class="text-xs font-bold text-slate-900 block">Publikasikan Langsung ke Portal</span>
                        <span class="text-[11px] text-slate-500 block mt-0.5">
                            Program langsung dapat diakses dan menerima donasi dari masyarakat donatur di portal web publik.
                        </span>
                    </div>
                </label>

                <!-- Checkbox Status Darurat (Urgent) -->
                <label class="flex items-start space-x-3 p-4 rounded-xl border border-slate-200 hover:bg-slate-50/60 transition-colors cursor-pointer">
                    <input type="checkbox"
                           name="is_urgent"
                           value="1"
                           {{ old('is_urgent') ? 'checked' : '' }}
                           class="w-4 h-4 mt-0.5 rounded text-rose-600 focus:ring-rose-500 border-slate-300">
                    <div>
                        <span class="text-xs font-bold text-rose-700 block">Tandai Sebagai Program Darurat / Mendesak</span>
                        <span class="text-[11px] text-slate-500 block mt-0.5">
                            Menampilkan lencana khusus kedaruratan (bencana, operasi medis darurat) dan memprioritaskan posisi di beranda.
                        </span>
                    </div>
                </label>
            </div>
        </div>

        <!-- FOOTER AKSI SIMPAN -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <a href="{{ route('admin.programs.index') }}"
               class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                Batal
            </a>

            <button type="submit"
                    class="inline-flex items-center space-x-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 active:bg-brand-700 transition-colors shadow-xs">
                <x-icon name="check" class="w-4 h-4" />
                <span>Simpan & Terbitkan Program</span>
            </button>
        </div>
    </form>
</div>
@endsection

