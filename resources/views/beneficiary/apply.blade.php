@extends('layouts.app')

@php
    $pageTitle = 'Ajukan Permohonan Bantuan Sosial';
    $pageSubtitle = 'Sampaikan kebutuhan bantuan sosial Anda secara transparan. Setiap permohonan akan ditinjau dan disurvei oleh petugas berwenang.';
    $breadcrumbs = [
        ['label' => 'Layanan Pemohon', 'url' => ''],
        ['label' => 'Pengajuan Saya', 'url' => route('beneficiary.applications.index')],
        ['label' => 'Ajukan Bantuan Baru', 'url' => route('beneficiary.apply')]
    ];
@endphp

@section('dashboard-content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Notice Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-brand-900 to-slate-900 p-6 text-white shadow-md relative overflow-hidden">
        <div class="relative z-10">
            <div class="inline-flex items-center space-x-2 px-2.5 py-1 rounded-lg bg-white/10 text-brand-300 text-xs font-semibold mb-2">
                <x-icon name="shield-check" class="w-3.5 h-3.5" />
                <span>Verifikasi Berkas & Survei Faktual Lapangan</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight">Formulir Pengajuan Bantuan Sosial</h2>
            <p class="text-slate-300 text-xs sm:text-sm mt-1 max-w-2xl leading-relaxed">
                Pastikan data kependudukan (NIK) dan alamat domisili yang Anda masukkan sesuai dengan keadaan sebenarnya untuk mempermudah petugas dalam melakukan survei kelayakan.
            </p>
        </div>
        <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-brand-500/10 rounded-full blur-2xl pointer-events-none"></div>
    </div>

    <!-- Application Form Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form action="{{ route('beneficiary.apply.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Bagian 1: Data Identitas Pemohon -->
            <div>
                <div class="flex items-center space-x-2 pb-3 border-b border-slate-100">
                    <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-xs">
                        1
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Data Identitas Pemohon</h3>
                        <p class="text-xs text-slate-400">Pastikan NIK dan nomor kontak aktif untuk koordinasi survei</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Nama Lengkap (Read-only dari akun) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap (Sesuai Akun)</label>
                        <input type="text"
                               value="{{ $user->name }}"
                               disabled
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 bg-slate-50 text-slate-500 cursor-not-allowed">
                    </div>

                    <!-- NIK (Wajib 16 digit) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nomor Induk Kependudukan (NIK) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="nik"
                               value="{{ old('nik', $beneficiary->nik ?? '') }}"
                               placeholder="16 digit angka NIK KTP"
                               maxlength="16"
                               required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('nik') border-rose-500 @enderror">
                        @error('nik') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- No. Kartu Keluarga -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Kartu Keluarga (KK)</label>
                        <input type="text"
                               name="family_card_number"
                               value="{{ old('family_card_number', $beneficiary->family_card_number ?? '') }}"
                               placeholder="16 digit angka No. KK"
                               maxlength="16"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- No. Telepon / WhatsApp -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nomor WhatsApp / Telepon Aktif <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel"
                               name="phone_number"
                               value="{{ old('phone_number', $beneficiary->phone_number ?? '') }}"
                               placeholder="Contoh: 081234567890"
                               required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('phone_number') border-rose-500 @enderror">
                        @error('phone_number') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Alamat Domisili Lengkap -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Alamat Domisili Tempat Tinggal Saat Ini <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="address"
                                  rows="2"
                                  placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan, Kota..."
                                  required
                                  class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('address') border-rose-500 @enderror">{{ old('address', $beneficiary->address ?? '') }}</textarea>
                        @error('address') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Bagian 2: Rincian Kebutuhan Bantuan -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center space-x-2 pb-3 border-b border-slate-100">
                    <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-xs">
                        2
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Rincian Permohonan Bantuan</h3>
                        <p class="text-xs text-slate-400">Tentukan jenis bantuan yang dibutuhkan dan tingkat kegawatan</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Organisasi Tujuan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Lembaga / Organisasi Yayasan Penyalur <span class="text-rose-500">*</span>
                        </label>
                        <select name="organization_id"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('organization_id') border-rose-500 @enderror">
                            <option value="">Pilih Lembaga Penyalur</option>
                            @foreach ($organizations as $org)
                                <option value="{{ $org->id }}" {{ old('organization_id') == $org->id ? 'selected' : '' }}>
                                    {{ $org->name }} ({{ $org->city ?? 'Indonesia' }})
                                </option>
                            @endforeach
                        </select>
                        @error('organization_id') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Jenis Bantuan Sosial -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Jenis Bantuan Sosial <span class="text-rose-500">*</span>
                        </label>
                        <select name="assistance_type_id"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('assistance_type_id') border-rose-500 @enderror">
                            <option value="">Pilih Jenis Bantuan</option>
                            @foreach ($assistanceTypes as $type)
                                <option value="{{ $type->id }}" {{ old('assistance_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }} ({{ ucfirst($type->category) }})
                                </option>
                            @endforeach
                        </select>
                        @error('assistance_type_id') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Tingkat Urgensi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Tingkat Urgensi / Kegawatan <span class="text-rose-500">*</span>
                        </label>
                        <select name="urgency_level"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="medium" {{ old('urgency_level') == 'medium' ? 'selected' : '' }}>Sedang — Kebutuhan operasional hidup</option>
                            <option value="high" {{ old('urgency_level') == 'high' ? 'selected' : '' }}>Mendesak — Perlu penanganan segera</option>
                            <option value="critical" {{ old('urgency_level') == 'critical' ? 'selected' : '' }}>Darurat / Kritis — Memerlukan intervensi cepat</option>
                            <option value="low" {{ old('urgency_level') == 'low' ? 'selected' : '' }}>Rendah — Program bantuan terencana</option>
                        </select>
                    </div>

                    <!-- Perkiraan Nominal Dana Diminta (Jika uang) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Perkiraan Kebutuhan Dana (Rp, opsional)</label>
                        <input type="number"
                               name="requested_amount"
                               value="{{ old('requested_amount') }}"
                               placeholder="Contoh: 1500000 (Kosongkan jika sembako/barang)"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- Program Donasi Terkait (Opsional) -->
                    @if ($programs->isNotEmpty())
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Program Kampanye Terkait (Opsional)</label>
                            <select name="donation_program_id"
                                    class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="">Pengajuan Bantuan Umum (Tanpa Kampanye Khusus)</option>
                                @foreach ($programs as $prog)
                                    <option value="{{ $prog->id }}" {{ old('donation_program_id') == $prog->id ? 'selected' : '' }}>
                                        {{ $prog->title }} ({{ $prog->category?->name ?? 'Sosial' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Alasan Permohonan -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Alasan Permohonan & Kondisi Ekonomi Saat Ini <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="reason_of_need"
                                  rows="4"
                                  placeholder="Ceritakan dengan jujur kondisi ekonomi, tanggungan keluarga, musibah/sakit yang dialami, serta alasan mengapa memerlukan bantuan ini..."
                                  required
                                  class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 @error('reason_of_need') border-rose-500 @enderror">{{ old('reason_of_need') }}</textarea>
                        @error('reason_of_need') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <a href="{{ route('beneficiary.applications.index') }}"
                   class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 text-center transition-colors">
                    Kembali ke Pengajuan Saya
                </a>
                <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 px-6 py-3 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                    <x-icon name="send" class="w-4 h-4" />
                    <span>Kirim Permohonan Bantuan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

