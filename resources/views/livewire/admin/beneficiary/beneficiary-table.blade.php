<div class="space-y-6">
    <!-- Pesan Flash Notification -->
    @if ($feedbackType === 'success' || session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start space-x-3 shadow-xs">
            <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
            <div class="flex-1">
                <p class="font-bold">Aksi Berhasil</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ $feedbackMessage ?? session('success') }}</p>
            </div>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="text-emerald-500 hover:text-emerald-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if ($feedbackType === 'error' || session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start space-x-3 shadow-xs">
            <x-icon name="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
            <div class="flex-1">
                <p class="font-bold">Aksi Ditolak / Gagal</p>
                <p class="text-xs text-rose-700 mt-0.5">{{ $feedbackMessage ?? session('error') }}</p>
            </div>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="text-rose-500 hover:text-rose-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- 4 Kartu Metrik Ringkasan Real-Time (Data Mustahik) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Mustahik Terdaftar -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 border border-brand-200/60">
                <x-icon name="users" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Mustahik</p>
                <p class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">
                    {{ number_format($stats['total_beneficiaries']) }}
                    <span class="text-xs font-medium text-slate-500">jiwa</span>
                </p>
            </div>
        </div>

        <!-- 2. Terverifikasi Layak Bantuan -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200/60">
                <x-icon name="check-circle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Terverifikasi (Layak)</p>
                <p class="text-xl sm:text-2xl font-black text-emerald-600 mt-0.5">
                    {{ number_format($stats['verified_beneficiaries']) }}
                    <span class="text-xs font-medium text-slate-500">jiwa</span>
                </p>
            </div>
        </div>

        <!-- 3. Menunggu Survei & Verifikasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200/60">
                <x-icon name="clock" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Menunggu Survei</p>
                <p class="text-xl sm:text-2xl font-black text-amber-600 mt-0.5">
                    {{ number_format($stats['pending_beneficiaries']) }}
                    <span class="text-xs font-medium text-slate-500">jiwa</span>
                </p>
            </div>
        </div>

        <!-- 4. Masuk Daftar Hitam (Blacklist) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center shrink-0 border border-rose-200/60">
                <x-icon name="alert-triangle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Daftar Hitam</p>
                <p class="text-xl sm:text-2xl font-black text-rose-600 mt-0.5">
                    {{ number_format($stats['blacklisted_beneficiaries']) }}
                    <span class="text-xs font-medium text-slate-500">jiwa</span>
                </p>
            </div>
        </div>
    </div>

    <!-- Toolbar Pencarian & Filter Direktori Mustahik -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Pencarian Real-Time Livewire -->
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama lengkap, NIK, No. KK, No. HP, kelurahan, kecamatan..."
                       class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                @if ($search)
                    <button type="button"
                            wire:click="$set('search', '')"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                @endif
            </div>

            <!-- Tombol Reset Filter & Info Paginasi -->
            <div class="flex items-center space-x-3 shrink-0">
                <button type="button"
                        wire:click="resetFilters"
                        class="inline-flex items-center space-x-1.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </button>

                <div class="flex items-center space-x-2 text-xs text-slate-500 font-medium">
                    <span>Tampilkan:</span>
                    <select wire:model.live="perPage"
                            class="py-1 px-2.5 rounded-lg border border-slate-300 text-xs text-slate-700 focus:ring-1 focus:ring-brand-500">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Filter Baris Kedua -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-100">
            <!-- Filter Status Kelayakan -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Kelayakan</label>
                <select wire:model.live="statusFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                    <option value="">Semua Status</option>
                    <option value="verified">Terverifikasi (Layak)</option>
                    <option value="pending">Menunggu Survei (Pending)</option>
                    <option value="blacklisted">Daftar Hitam (Blacklist)</option>
                </select>
            </div>

            <!-- Filter Jenis Kelamin -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Jenis Kelamin</label>
                <select wire:model.live="genderFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                    <option value="">Semua Gender</option>
                    <option value="male">Laki-laki</option>
                    <option value="female">Perempuan</option>
                </select>
            </div>

            <!-- Filter Status Hunian -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Hunian</label>
                <select wire:model.live="housingFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500 truncate">
                    <option value="">Semua Status Hunian</option>
                    <option value="rented">Sewa / Kontrak</option>
                    <option value="owned">Milik Sendiri</option>
                    <option value="staying_with_relatives">Menumpang Kerabat</option>
                    <option value="homeless">Tunawisma</option>
                </select>
            </div>

            <!-- Filter Petugas Pendamping -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Petugas Pendamping</label>
                <select wire:model.live="assignedFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500 truncate">
                    <option value="">Semua Petugas</option>
                    <option value="unassigned">Belum Ada Petugas</option>
                    @foreach ($workers as $worker)
                        <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                    @endforeach
                </select>
            </div>

            @if ($isSuperAdmin)
                <!-- Filter Organisasi (Super Admin Only) -->
                <div class="sm:col-span-2 md:col-span-4 lg:col-span-1">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Organisasi</label>
                    <select wire:model.live="organizationFilter"
                            class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500 truncate">
                        <option value="">Semua Lembaga</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    <!-- Tabel Data Penerima Manfaat (Mustahik) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('full_name')">
                            <div class="flex items-center space-x-1.5">
                                <span>Identitas Mustahik & NIK</span>
                                @if ($sortField === 'full_name')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Domisili & Wilayah</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('monthly_income')">
                            <div class="flex items-center space-x-1.5">
                                <span>Kondisi Ekonomi & Rumah</span>
                                @if ($sortField === 'monthly_income')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 text-center">Keluarga</th>
                        <th class="py-3.5 px-4">Petugas Pendamping</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('status')">
                            <div class="flex items-center space-x-1.5">
                                <span>Status Kelayakan</span>
                                @if ($sortField === 'status')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse ($beneficiaries as $beneficiary)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Identitas & NIK -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-bold text-slate-900 text-sm">{{ $beneficiary->full_name }}</p>
                                <div class="flex items-center space-x-2 mt-1">
                                    <span class="font-mono text-[11px] font-bold text-brand-700 bg-brand-50 px-2 py-0.5 rounded border border-brand-200/60">
                                        NIK: {{ $beneficiary->nik }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    {{ $beneficiary->gender === 'male' ? 'Laki-laki' : 'Perempuan' }} &bull; {{ $beneficiary->age ?? '-' }} tahun
                                </p>
                                @if ($isSuperAdmin)
                                    <p class="text-[10px] text-slate-400 mt-0.5" title="{{ $beneficiary->organization->name ?? '' }}">
                                        {{ $beneficiary->organization->name ?? '-' }}
                                    </p>
                                @endif
                            </td>

                            <!-- Domisili & Wilayah -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-medium text-slate-800 line-clamp-1" title="{{ $beneficiary->address }}">
                                    {{ $beneficiary->address }}
                                </p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $beneficiary->district ? "Kec. {$beneficiary->district}, " : '' }}{{ $beneficiary->city }}
                                </p>
                                <p class="text-[10px] text-slate-400 mt-0.5 font-mono">
                                    {{ $beneficiary->phone_number ?? 'Tidak ada kontak' }}
                                </p>
                            </td>

                            <!-- Kondisi Ekonomi & Rumah -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-black text-slate-900">
                                    Rp {{ number_format((float) $beneficiary->monthly_income, 0, ',', '.') }}
                                    <span class="text-[10px] font-normal text-slate-500">/bulan</span>
                                </p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Pekerjaan: <span class="font-semibold text-slate-700">{{ $beneficiary->occupation ?? '-' }}</span>
                                </p>
                                <div class="mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ match($beneficiary->housing_status) {
                                            'owned' => 'Rumah Sendiri',
                                            'rented' => 'Sewa / Kontrak',
                                            'staying_with_relatives' => 'Numpang Kerabat',
                                            'homeless' => 'Tunawisma',
                                            default => ucfirst($beneficiary->housing_status ?? '-'),
                                        } }}
                                    </span>
                                </div>
                            </td>

                            <!-- Anggota Keluarga -->
                            <td class="py-3.5 px-4 align-top text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $beneficiary->families->count() }} orang
                                </span>
                                <p class="text-[10px] text-slate-400 mt-1">Tanggungan: {{ $beneficiary->dependents_count }}</p>
                            </td>

                            <!-- Petugas Pendamping -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($beneficiary->assignedWorker)
                                    <div class="flex items-center space-x-1.5">
                                        <div class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></div>
                                        <span class="font-bold text-slate-800 text-xs">{{ $beneficiary->assignedWorker->name }}</span>
                                    </div>
                                    <p class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[120px]">{{ $beneficiary->assignedWorker->email }}</p>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Belum Ditugaskan
                                    </span>
                                @endif
                            </td>

                            <!-- Status Kelayakan -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($beneficiary->status === 'verified')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                        <span>Terverifikasi (Layak)</span>
                                    </span>
                                @elseif ($beneficiary->status === 'pending')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <x-icon name="clock" class="w-3.5 h-3.5" />
                                        <span>Menunggu Survei</span>
                                    </span>
                                @elseif ($beneficiary->status === 'blacklisted')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        <x-icon name="alert-triangle" class="w-3.5 h-3.5" />
                                        <span>Daftar Hitam</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ ucfirst($beneficiary->status) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Tombol Aksi -->
                            <td class="py-3.5 px-4 align-top text-right">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <!-- Modal Quick View -->
                                    <button type="button"
                                            wire:click="quickView({{ $beneficiary->id }})"
                                            title="Pratinjau Data Ringkas"
                                            class="p-1.5 rounded-lg text-brand-600 bg-brand-50 hover:bg-brand-600 hover:text-white transition-colors">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </button>

                                    <!-- Penugasan Petugas Lapangan -->
                                    <button type="button"
                                            wire:click="openAssignModal({{ $beneficiary->id }})"
                                            title="Tugaskan Petugas Sosial"
                                            class="p-1.5 rounded-lg text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white transition-colors">
                                        <x-icon name="user-check" class="w-4 h-4" />
                                    </button>

                                    <!-- Ubah Status Kelayakan / Blacklist -->
                                    <button type="button"
                                            wire:click="openStatusModal({{ $beneficiary->id }}, '{{ $beneficiary->status === 'verified' ? 'blacklisted' : 'verified' }}')"
                                            title="Perbarui Status Kelayakan"
                                            class="p-1.5 rounded-lg text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors">
                                        <x-icon name="shield" class="w-4 h-4" />
                                    </button>

                                    <!-- Buka Halaman Profil Lengkap -->
                                    <a href="/admin/beneficiaries/{{ $beneficiary->id }}"
                                       title="Buka Profil Lengkap Mustahik"
                                       class="p-1.5 rounded-lg text-slate-600 bg-slate-100 hover:bg-brand-600 hover:text-white transition-colors">
                                        <x-icon name="external-link" class="w-4 h-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4 text-center">
                                <div class="max-w-xs mx-auto text-center space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                                        <x-icon name="users" class="w-6 h-6" />
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-800">Tidak Ada Data Penerima Bantuan</h4>
                                    <p class="text-xs text-slate-500">
                                        Belum ada mustahik yang cocok dengan filter atau kata kunci pencarian Anda.
                                    </p>
                                    <button type="button"
                                            wire:click="resetFilters"
                                            class="inline-flex items-center space-x-1.5 px-3 py-2 rounded-xl text-xs font-bold text-brand-600 bg-brand-50 hover:bg-brand-100 transition-colors">
                                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                        <span>Reset Semua Filter</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginasi -->
        @if ($beneficiaries->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $beneficiaries->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: Pratinjau Cepat Mustahik -->
    @if ($showQuickViewModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#0f172a]/55 backdrop-blur-xs transition-opacity" wire:click="closeQuickViewModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl bg-white rounded-[28px] shadow-2xl border border-[#e5dfd4] overflow-hidden transform transition-all">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 bg-[#fdfbf7] border-b border-[#ebe4d9] flex items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#cf3e09]"></span>
                            <h3 class="text-base font-black text-[#0f172a]">{{ $quickFullName }}</h3>
                            <span class="font-mono text-xs font-bold text-[#b83606] bg-[#efe6d6] border border-[#e2d8c7] px-2.5 py-0.5 rounded-full">
                                NIK: {{ $quickNik }}
                            </span>
                        </div>
                        <button type="button" wire:click="closeQuickViewModal" class="text-[#57534e] hover:text-[#0f172a] p-1.5 rounded-full hover:bg-[#efe6d6] transition-colors cursor-pointer">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-6">
                        <!-- Informasi Utama -->
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 bg-[#fdfbf7] p-4 rounded-2xl border border-[#e2d8c7] text-xs">
                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Nomor KK</p>
                                <p class="font-mono font-bold text-[#0f172a] mt-0.5">{{ $quickFamilyCardNumber ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Gender &amp; Usia</p>
                                <p class="font-bold text-[#0f172a] mt-0.5">
                                    {{ $quickGender === 'male' ? 'Laki-laki' : 'Perempuan' }}, {{ $quickAge ?? '-' }} tahun
                                </p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Nomor Telepon / WA</p>
                                <p class="font-bold text-[#0f172a] mt-0.5">{{ $quickPhoneNumber ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Pekerjaan</p>
                                <p class="font-bold text-[#0f172a] mt-0.5">{{ $quickOccupation ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Penghasilan Bulanan</p>
                                <p class="font-black text-[#cf3e09] mt-0.5">Rp {{ number_format($quickMonthlyIncome ?? 0, 0, ',', '.') }}</p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Status Kelayakan</p>
                                <p class="font-bold mt-0.5 {{ $quickStatus === 'verified' ? 'text-[#065f46]' : ($quickStatus === 'pending' ? 'text-amber-700' : 'text-rose-700') }}">
                                    {{ match($quickStatus) {
                                        'verified' => 'Terverifikasi (Layak)',
                                        'pending' => 'Menunggu Survei',
                                        'blacklisted' => 'Daftar Hitam',
                                        default => ucfirst($quickStatus ?? '-'),
                                    } }}
                                </p>
                            </div>

                            <div class="col-span-2 md:col-span-3 pt-2 border-t border-[#ebe4d9]">
                                <p class="text-[#57534e] font-semibold text-[11px]">Alamat Lengkap:</p>
                                <p class="text-[#0f172a] font-medium mt-0.5">{{ $quickAddress }}</p>
                            </div>
                        </div>

                        <!-- Anggota Keluarga -->
                        <div>
                            <h4 class="text-xs font-black text-[#0f172a] uppercase tracking-wider mb-2">
                                Anggota Keluarga ({{ count($quickFamilies) }} Jiwa)
                            </h4>
                            <div class="border border-[#ebe4d9] rounded-2xl overflow-hidden">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase">
                                            <th class="py-2.5 px-3">Nama</th>
                                            <th class="py-2.5 px-3">Hubungan</th>
                                            <th class="py-2.5 px-3">Pekerjaan</th>
                                            <th class="py-2.5 px-3 text-right">Tanggungan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#ebe4d9]">
                                        @forelse ($quickFamilies as $fam)
                                            <tr class="hover:bg-[#fdfbf7]/80">
                                                <td class="py-2.5 px-3 font-bold text-[#0f172a]">{{ $fam['full_name'] }}</td>
                                                <td class="py-2.5 px-3 text-[#57534e]">{{ $fam['relationship'] }}</td>
                                                <td class="py-2.5 px-3 text-[#57534e]">{{ $fam['occupation'] }}</td>
                                                <td class="py-2.5 px-3 text-right">
                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $fam['is_dependent'] ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : 'bg-[#efe6d6] text-[#57534e]' }}">
                                                        {{ $fam['is_dependent'] ? 'Ya' : 'Tidak' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="py-5 px-3 text-center text-[#78716c] italic">
                                                    Belum ada data anggota keluarga.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-[#fdfbf7] border-t border-[#ebe4d9] flex items-center justify-between">
                        <button type="button" wire:click="closeQuickViewModal" class="px-5 py-2 rounded-full text-xs font-bold text-[#0f172a] bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] transition-colors cursor-pointer">
                            Tutup
                        </button>
                        <a href="/admin/beneficiaries/{{ $quickBeneficiaryId }}" class="inline-flex items-center space-x-1.5 px-5 py-2 rounded-full text-xs font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] transition-colors shadow-xs">
                            <span>Buka Profil Lengkap</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 2: Penugasan Petugas Sosial -->
    @if ($showAssignModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeAssignModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <div class="px-6 py-4 bg-indigo-50/80 border-b border-indigo-100 flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-indigo-900">
                            <x-icon name="user-check" class="w-5 h-5 text-indigo-600" />
                            <h3 class="text-sm font-bold">Penugasan Petugas Sosial</h3>
                        </div>
                        <button type="button" wire:click="closeAssignModal" class="text-slate-400 hover:text-slate-600">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <p class="text-xs text-slate-600">
                            Pilih petugas sosial lapangan yang akan mendampingi dan melakukan verifikasi survei mustahik <span class="font-bold text-slate-900">{{ $assignBeneficiaryName }}</span>.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Pilih Petugas Sosial <span class="text-rose-500">*</span>
                            </label>
                            <select wire:model="selectedWorkerId"
                                    class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-indigo-500">
                                <option value="">-- Pilih Petugas Sosial Lapangan --</option>
                                @foreach ($workers as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->email }})</option>
                                @endforeach
                            </select>
                            @error('selectedWorkerId')
                                <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-3">
                        <button type="button" wire:click="closeAssignModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Batal
                        </button>
                        <button type="button" wire:click="saveAssignWorker" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 transition-colors shadow-xs">
                            <x-icon name="check" class="w-4 h-4" />
                            <span>Simpan Penugasan</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 3: Pembaruan Status Kelayakan / Blacklist -->
    @if ($showStatusModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeStatusModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-slate-900">
                            <x-icon name="shield" class="w-5 h-5 text-brand-600" />
                            <h3 class="text-sm font-bold">Pembaruan Status Kelayakan</h3>
                        </div>
                        <button type="button" wire:click="closeStatusModal" class="text-slate-400 hover:text-slate-600">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <p class="text-xs text-slate-600">
                            Ubah status kelayakan bantuan mustahik <span class="font-bold text-slate-900">{{ $statusBeneficiaryName }}</span>.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Baru</label>
                            <select wire:model="newStatus"
                                    class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                                <option value="verified">Terverifikasi (Layak Bantuan)</option>
                                <option value="pending">Menunggu Survei (Pending)</option>
                                <option value="blacklisted">Masuk Daftar Hitam (Blacklist)</option>
                            </select>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-3">
                        <button type="button" wire:click="closeStatusModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Batal
                        </button>
                        <button type="button" wire:click="saveStatusUpdate" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 transition-colors shadow-xs">
                            <x-icon name="check" class="w-4 h-4" />
                            <span>Simpan Status</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

