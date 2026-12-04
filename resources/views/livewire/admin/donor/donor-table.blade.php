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

    <!-- 4 Kartu Metrik Ringkasan Real-Time (Basis Data Donatur) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Donatur -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 border border-brand-200/60">
                <x-icon name="heart-handshake" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Donatur</p>
                <p class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">
                    {{ number_format($stats['total_donors']) }}
                    <span class="text-xs font-medium text-slate-500">orang</span>
                </p>
            </div>
        </div>

        <!-- 2. Donatur Aktif Berdonasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200/60">
                <x-icon name="check-circle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Donatur Aktif</p>
                <p class="text-xl sm:text-2xl font-black text-emerald-600 mt-0.5">
                    {{ number_format($stats['active_donors']) }}
                    <span class="text-xs font-medium text-slate-500">orang</span>
                </p>
            </div>
        </div>

        <!-- 3. Total Akumulasi Donasi (Rp) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0 border border-indigo-200/60">
                <x-icon name="wallet" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Donasi Masuk</p>
                <p class="text-base sm:text-xl font-black text-slate-900 mt-0.5 truncate" title="Rp {{ number_format($stats['total_donated_amount'], 0, ',', '.') }}">
                    Rp {{ number_format($stats['total_donated_amount'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- 4. Rata-Rata Donasi per Donatur (Rp) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200/60">
                <x-icon name="trending-up" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Rerata Kontribusi</p>
                <p class="text-base sm:text-xl font-black text-amber-600 mt-0.5 truncate" title="Rp {{ number_format($stats['avg_per_donor'], 0, ',', '.') }}">
                    Rp {{ number_format($stats['avg_per_donor'], 0, ',', '.') }}
                </p>
            </div>
        </div>
    </div>

    <!-- Toolbar Pencarian & Filter Direktori Donatur -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Pencarian Real-Time Livewire -->
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama donatur, email, nomor HP, domisili kota..."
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
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 pt-3 border-t border-slate-100">
            <!-- Filter Preferensi Anonim -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Preferensi Tampilan Publik</label>
                <select wire:model.live="anonymousFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                    <option value="">Semua Preferensi</option>
                    <option value="anonymous_default">Pengaturan Anonim Default</option>
                    <option value="public">Tampil Publik Standar</option>
                </select>
            </div>

            @if ($isSuperAdmin)
                <!-- Filter Organisasi (Super Admin Only) -->
                <div class="sm:col-span-2 md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Filter Lembaga / Organisasi Penerima Donasi</label>
                    <select wire:model.live="organizationFilter"
                            class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                        <option value="">Seluruh Lembaga Terdaftar</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    <!-- Tabel Data Donatur Terdaftar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('name')">
                            <div class="flex items-center space-x-1.5">
                                <span>Profil Donatur</span>
                                @if ($sortField === 'name')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Kontak & Domisili</th>
                        <th class="py-3.5 px-4">Preferensi Anonim</th>
                        <th class="py-3.5 px-4 text-center">Frekuensi Donasi</th>
                        <th class="py-3.5 px-4">Akumulasi Kontribusi</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('created_at')">
                            <div class="flex items-center space-x-1.5">
                                <span>Terdaftar Sejak</span>
                                @if ($sortField === 'created_at')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse ($donors as $donor)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Profil Donatur -->
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-700 font-bold flex items-center justify-center shrink-0 border border-brand-200">
                                        {{ strtoupper(substr($donor->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $donor->name }}</p>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $donor->email }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Kontak & Domisili -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-semibold text-slate-800">{{ $donor->profile?->phone_number ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $donor->profile?->city ?? 'Domisili belum diisi' }}
                                    @if ($donor->profile?->province)
                                        , {{ $donor->profile->province }}
                                    @endif
                                </p>
                            </td>

                            <!-- Preferensi Anonim -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($donor->profile?->is_anonymous_default)
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <x-icon name="eye-off" class="w-3 h-3" />
                                        <span>Selalu Anonim</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        <x-icon name="eye" class="w-3 h-3 text-slate-400" />
                                        <span>Publik (Nama Terlihat)</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Frekuensi Donasi -->
                            <td class="py-3.5 px-4 align-top text-center">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-xl text-xs font-bold {{ $donor->total_donations_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-50 text-slate-400' }}">
                                    {{ number_format($donor->total_donations_count ?? 0) }} kali
                                </span>
                            </td>

                            <!-- Akumulasi Kontribusi -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-black text-slate-900 text-xs">
                                    Rp {{ number_format($donor->total_donated_amount ?? 0, 0, ',', '.') }}
                                </p>
                                @if ($donor->last_donation_date)
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        Terakhir: {{ \Carbon\Carbon::parse($donor->last_donation_date)->format('d M Y') }}
                                    </p>
                                @else
                                    <p class="text-[10px] text-slate-400 mt-0.5">Belum ada donasi terverifikasi</p>
                                @endif
                            </td>

                            <!-- Tanggal Pendaftaran -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-semibold text-slate-800">{{ $donor->created_at?->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $donor->created_at?->diffForHumans() }}</p>
                            </td>

                            <!-- Tombol Aksi -->
                            <td class="py-3.5 px-4 align-top text-right">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <!-- Modal Quick View -->
                                    <button type="button"
                                            wire:click="viewDonor({{ $donor->id }})"
                                            title="Lihat Profil Ringkas & Riwayat"
                                            class="p-1.5 rounded-lg text-brand-600 bg-brand-50 hover:bg-brand-600 hover:text-white transition-colors">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </button>

                                    <!-- Tautan ke Halaman Detail Penuh -->
                                    <a href="/admin/donors/{{ $donor->id }}"
                                       title="Buka Halaman Detail Donatur"
                                       class="p-1.5 rounded-lg text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors">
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
                                    <h4 class="text-sm font-bold text-slate-800">Tidak Ada Data Donatur</h4>
                                    <p class="text-xs text-slate-500">
                                        Belum ada data donatur yang cocok dengan filter atau kata kunci pencarian Anda.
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
        @if ($donors->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $donors->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: Profil Detail & Riwayat Kontribusi Donatur -->
    @if ($showDetailModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#0f172a]/55 backdrop-blur-xs transition-opacity" wire:click="closeDetailModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-3xl bg-white rounded-[28px] shadow-2xl border border-[#e5dfd4] overflow-hidden transform transition-all">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 bg-[#fdfbf7] border-b border-[#ebe4d9] flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 rounded-2xl bg-[#cf3e09] text-white font-black flex items-center justify-center shadow-sm shadow-[#cf3e09]/20">
                                {{ strtoupper(substr($selectedDonorName, 0, 2)) }}
                            </div>
                            <div>
                                <h3 class="text-base font-black text-[#0f172a]">{{ $selectedDonorName }}</h3>
                                <p class="text-xs text-[#57534e]">{{ $selectedDonorEmail }} &bull; Terdaftar: {{ $selectedRegisteredAt }}</p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeDetailModal" class="text-[#57534e] hover:text-[#0f172a] p-1.5 rounded-full hover:bg-[#efe6d6] transition-colors cursor-pointer">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-6">
                        <!-- Kartu Metrik Ringkas Donatur -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7] flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0">
                                    <x-icon name="check-circle" class="w-5 h-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold text-[#57534e] uppercase tracking-wider">Donasi Terverifikasi</p>
                                    <p class="text-lg font-black text-[#0f172a] mt-0.5">{{ number_format($selectedTotalVerifiedDonations) }} transaksi</p>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-[#cf3e09] text-white flex items-center space-x-3 shadow-md shadow-[#cf3e09]/15">
                                <div class="w-10 h-10 rounded-full bg-white/15 text-white flex items-center justify-center shrink-0">
                                    <x-icon name="wallet" class="w-5 h-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold text-white/90 uppercase tracking-wider">Total Donasi Uang</p>
                                    <p class="text-lg font-black text-white mt-0.5">Rp {{ number_format($selectedTotalDonatedAmount, 0, ',', '.') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Biodata Lengkap Kontak -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 bg-[#fdfbf7] p-4 rounded-2xl border border-[#e2d8c7] text-xs">
                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Nomor Telepon / WA</p>
                                <p class="font-bold text-[#0f172a] mt-0.5">{{ $selectedDonorPhone ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Jenis Kelamin</p>
                                <p class="font-bold text-[#0f172a] mt-0.5">
                                    {{ match($selectedDonorGender) {
                                        'male' => 'Laki-laki',
                                        'female' => 'Perempuan',
                                        default => 'Belum ditentukan',
                                    } }}
                                </p>
                            </div>

                            <div>
                                <p class="text-[#57534e] font-semibold text-[11px]">Preferensi Anonim</p>
                                <p class="font-bold mt-0.5 {{ $selectedIsAnonymousDefault ? 'text-[#cf3e09]' : 'text-[#0f172a]' }}">
                                    {{ $selectedIsAnonymousDefault ? 'Selalu Anonim (Hamba Allah)' : 'Publik (Nama Terbuka)' }}
                                </p>
                            </div>

                            <div class="col-span-2 sm:col-span-3 pt-2 border-t border-[#ebe4d9]">
                                <p class="text-[#57534e] font-semibold text-[11px]">Domisili &amp; Alamat:</p>
                                <p class="text-[#0f172a] font-medium mt-0.5">
                                    {{ $selectedDonorAddress ?? '-' }}
                                    @if ($selectedDonorCity)
                                        , {{ $selectedDonorCity }}
                                    @endif
                                    @if ($selectedDonorProvince)
                                        , {{ $selectedDonorProvince }}
                                    @endif
                                </p>
                            </div>

                            @if ($selectedDonorBio)
                                <div class="col-span-2 sm:col-span-3 pt-2 border-t border-[#ebe4d9]">
                                    <p class="text-[#57534e] font-semibold text-[11px]">Bio / Catatan Pribadi:</p>
                                    <p class="text-[#57534e] italic mt-0.5">"{{ $selectedDonorBio }}"</p>
                                </div>
                            @endif
                        </div>

                        <!-- Tabel Riwayat Kontribusi Terakhir -->
                        <div>
                            <h4 class="text-xs font-black text-[#0f172a] uppercase tracking-wider mb-2">Riwayat Donasi Terakhir</h4>
                            <div class="border border-[#ebe4d9] rounded-2xl overflow-hidden">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-[#fdfbf7] border-b border-[#ebe4d9] text-[10px] font-bold text-[#57534e] uppercase">
                                            <th class="py-2.5 px-3">Kode Transaksi</th>
                                            <th class="py-2.5 px-3">Program Tujuan</th>
                                            <th class="py-2.5 px-3">Tipe</th>
                                            <th class="py-2.5 px-3">Nominal / Nilai</th>
                                            <th class="py-2.5 px-3">Waktu</th>
                                            <th class="py-2.5 px-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#ebe4d9]">
                                        @forelse ($selectedRecentDonations as $donation)
                                            <tr class="hover:bg-[#fdfbf7]/80">
                                                <td class="py-2.5 px-3 font-mono font-bold text-[#cf3e09]">
                                                    {{ $donation['donation_code'] }}
                                                </td>
                                                <td class="py-2.5 px-3 text-[#0f172a] max-w-[150px] truncate font-medium">
                                                    {{ $donation['program_title'] }}
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $donation['type'] === 'money' ? 'bg-[#efe6d6] text-[#b83606]' : 'bg-amber-100 text-amber-900' }}">
                                                        {{ $donation['type'] === 'money' ? 'Uang' : 'Barang' }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 font-bold text-[#0f172a]">
                                                    {{ $donation['type'] === 'money' ? 'Rp ' . number_format($donation['nominal_amount'], 0, ',', '.') : '-' }}
                                                </td>
                                                <td class="py-2.5 px-3 text-[#57534e] text-[11px]">
                                                    {{ $donation['created_at'] }}
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $donation['status'] === 'verified' ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : ($donation['status'] === 'pending' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-rose-100 text-rose-800 border border-rose-200') }}">
                                                        {{ ucfirst($donation['status']) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="py-6 px-3 text-center text-[#78716c] italic">
                                                    Belum ada catatan riwayat donasi untuk lembaga ini.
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
                        <button type="button"
                                wire:click="closeDetailModal"
                                class="px-5 py-2 rounded-full text-xs font-bold text-[#0f172a] bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] transition-colors cursor-pointer">
                            Tutup
                        </button>

                        <a href="/admin/donors/{{ $selectedDonorId }}"
                           class="inline-flex items-center space-x-1.5 px-5 py-2 rounded-full text-xs font-extrabold text-white bg-[#cf3e09] hover:bg-[#b83606] transition-colors shadow-xs">
                            <span>Buka Halaman Lengkap Donatur</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

