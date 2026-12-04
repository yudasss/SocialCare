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

    <!-- 4 Kartu Metrik Ringkasan Real-Time -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Terverifikasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200/60">
                <x-icon name="banknote" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Terverifikasi</p>
                <p class="text-base sm:text-xl font-black text-emerald-600 mt-0.5 truncate" title="Rp {{ number_format($stats['verified_amount'], 0, ',', '.') }}">
                    Rp {{ number_format($stats['verified_amount'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- 2. Menunggu Verifikasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200/60">
                <x-icon name="clock" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Perlu Verifikasi</p>
                <p class="text-xl sm:text-2xl font-black text-amber-600 mt-0.5">
                    {{ number_format($stats['pending_count']) }}
                    <span class="text-xs font-medium text-slate-500">transaksi</span>
                </p>
            </div>
        </div>

        <!-- 3. Masuk Hari Ini -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 border border-brand-200/60">
                <x-icon name="trending-up" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Masuk Hari Ini</p>
                <p class="text-base sm:text-xl font-black text-slate-900 mt-0.5 truncate" title="Rp {{ number_format($stats['today_verified_amount'], 0, ',', '.') }}">
                    Rp {{ number_format($stats['today_verified_amount'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- 4. Total Transaksi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0 border border-indigo-200/60">
                <x-icon name="file-text" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Donasi Uang</p>
                <p class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">
                    {{ number_format($stats['total_count']) }}
                    <span class="text-xs font-medium text-slate-500">transaksi</span>
                </p>
            </div>
        </div>
    </div>

    <!-- Toolbar Pencarian & Filter Multi-Kriteria -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Pencarian Real-Time Livewire -->
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari kode donasi (DON-...), nama donatur, email..."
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
            <!-- Filter Status -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Verifikasi</label>
                <select wire:model.live="statusFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu Verifikasi (Pending)</option>
                    <option value="verified">Terverifikasi (Verified)</option>
                    <option value="rejected">Ditolak (Rejected)</option>
                    <option value="cancelled">Dibatalkan (Cancelled)</option>
                </select>
            </div>

            <!-- Filter Program -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Program Donasi</label>
                <select wire:model.live="programFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500 truncate">
                    <option value="">Semua Program</option>
                    @foreach ($programs as $prog)
                        <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Metode Pembayaran -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Metode Pembayaran</label>
                <select wire:model.live="paymentMethodFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                    <option value="">Semua Metode</option>
                    <option value="manual_bank_transfer">Transfer Bank Manual</option>
                    <option value="qris">QRIS Standar</option>
                    <option value="midtrans">Payment Gateway (Midtrans)</option>
                    <option value="xendit">Payment Gateway (Xendit)</option>
                </select>
            </div>

            <!-- Filter Tanggal Mulai -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                <input type="date"
                       wire:model.live="dateFrom"
                       class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
            </div>

            <!-- Filter Tanggal Selesai -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input type="date"
                       wire:model.live="dateTo"
                       class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
            </div>

            @if ($isSuperAdmin)
                <!-- Filter Organisasi (Super Admin Only) -->
                <div class="sm:col-span-2 md:col-span-2 lg:col-span-5">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Filter Lembaga / Organisasi (Super Admin)</label>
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

    <!-- Tabel Data Donasi Uang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('donation_code')">
                            <div class="flex items-center space-x-1.5">
                                <span>Kode Transaksi</span>
                                @if ($sortField === 'donation_code')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('donor_name')">
                            <div class="flex items-center space-x-1.5">
                                <span>Donatur</span>
                                @if ($sortField === 'donor_name')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Program Tujuan</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('nominal_amount')">
                            <div class="flex items-center space-x-1.5">
                                <span>Nominal & Metode</span>
                                @if ($sortField === 'nominal_amount')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('created_at')">
                            <div class="flex items-center space-x-1.5">
                                <span>Tanggal Transaksi</span>
                                @if ($sortField === 'created_at')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('status')">
                            <div class="flex items-center space-x-1.5">
                                <span>Status</span>
                                @if ($sortField === 'status')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse ($donations as $donation)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Kode Transaksi -->
                            <td class="py-3.5 px-4 align-top">
                                <span class="font-mono font-bold text-brand-700 bg-brand-50/80 px-2 py-0.5 rounded-lg border border-brand-200/60 inline-block">
                                    {{ $donation->donation_code }}
                                </span>
                                @if ($isSuperAdmin)
                                    <p class="text-[11px] text-slate-500 font-medium mt-1 truncate max-w-[150px]" title="{{ $donation->organization->name ?? '' }}">
                                        {{ $donation->organization->name ?? '-' }}
                                    </p>
                                @endif
                            </td>

                            <!-- Donatur (dengan penanganan khusus anonim) -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($donation->is_anonymous)
                                    <div class="flex items-center space-x-1.5">
                                        <span class="font-bold text-slate-900">Hamba Allah</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0">
                                            Anonim
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        <span class="text-slate-400">Identitas:</span> {{ $donation->donor_name }}
                                    </p>
                                @else
                                    <p class="font-bold text-slate-900">{{ $donation->donor_name }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $donation->donor_email ?? $donation->donor_phone ?? '-' }}</p>
                                @endif
                            </td>

                            <!-- Program Kampanye -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($donation->program)
                                    <a href="/admin/programs/{{ $donation->program->id }}"
                                       class="font-semibold text-brand-600 hover:text-brand-800 hover:underline line-clamp-2"
                                       title="{{ $donation->program->title }}">
                                        {{ $donation->program->title }}
                                    </a>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-600">
                                        Donasi Umum Lembaga
                                    </span>
                                @endif
                            </td>

                            <!-- Nominal & Metode Pembayaran -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-black text-slate-900 text-sm">
                                    Rp {{ number_format($donation->payment?->nominal_amount ?? 0, 0, ',', '.') }}
                                </p>
                                @if ($donation->payment && $donation->payment->unique_code > 0)
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        + Unik: <span class="font-mono text-slate-700 font-bold">Rp {{ $donation->payment->unique_code }}</span>
                                        (Total: Rp {{ number_format($donation->payment->total_amount, 0, ',', '.') }})
                                    </p>
                                @endif
                                <div class="mt-1">
                                    @php
                                        $method = $donation->payment?->payment_method ?? 'manual_bank_transfer';
                                        $methodLabel = match($method) {
                                            'manual_bank_transfer' => 'Transfer Bank',
                                            'qris' => 'QRIS',
                                            'midtrans' => 'Midtrans Gateway',
                                            'xendit' => 'Xendit Gateway',
                                            default => strtoupper($method),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $methodLabel }}
                                    </span>
                                </div>
                            </td>

                            <!-- Tanggal Transaksi -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-semibold text-slate-800">{{ $donation->created_at?->format('d M Y, H:i') }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $donation->created_at?->diffForHumans() }}</p>
                            </td>

                            <!-- Status & Petugas Verifikator -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($donation->status === 'verified')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                        <span>Terverifikasi</span>
                                    </span>
                                    @if ($donation->verifiedByUser)
                                        <p class="text-[10px] text-slate-500 mt-1">
                                            Oleh: <span class="font-medium text-slate-700">{{ $donation->verifiedByUser->name }}</span>
                                        </p>
                                    @endif
                                @elseif ($donation->status === 'pending')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <x-icon name="clock" class="w-3.5 h-3.5" />
                                        <span>Menunggu Verifikasi</span>
                                    </span>
                                @elseif ($donation->status === 'rejected')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        <x-icon name="alert-circle" class="w-3.5 h-3.5" />
                                        <span>Ditolak</span>
                                    </span>
                                    @if ($donation->verifiedByUser)
                                        <p class="text-[10px] text-slate-500 mt-1">
                                            Oleh: <span class="font-medium text-slate-700">{{ $donation->verifiedByUser->name }}</span>
                                        </p>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ ucfirst($donation->status) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Tombol Aksi -->
                            <td class="py-3.5 px-4 align-top text-right">
                                <div class="flex items-center justify-end space-x-2">
                                    <!-- Tombol Lihat Bukti Transfer -->
                                    <button type="button"
                                            wire:click="viewProof({{ $donation->id }})"
                                            title="Lihat Bukti Transfer & Rincian"
                                            class="p-1.5 rounded-lg text-slate-600 bg-slate-100 hover:bg-brand-50 hover:text-brand-600 transition-colors">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </button>

                                    <!-- Tombol Verifikasi Cepat (Jika Pending & Memiliki Hak) -->
                                    @if ($donation->status === 'pending')
                                        @can('donations.verify')
                                            <button type="button"
                                                    wire:click="confirmVerify({{ $donation->id }})"
                                                    wire:confirm="Konfirmasi: Anda yakin ingin memverifikasi transaksi donasi {{ $donation->donation_code }}?"
                                                    title="Verifikasi Pembayaran"
                                                    class="p-1.5 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-600 hover:text-white transition-colors">
                                                <x-icon name="check" class="w-4 h-4" />
                                            </button>
                                        @endcan

                                        @can('donations.reject')
                                            <button type="button"
                                                    wire:click="openRejectModal({{ $donation->id }})"
                                                    title="Tolak Pembayaran"
                                                    class="p-1.5 rounded-lg text-rose-700 bg-rose-50 hover:bg-rose-600 hover:text-white transition-colors">
                                                <x-icon name="x" class="w-4 h-4" />
                                            </button>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4 text-center">
                                <div class="max-w-xs mx-auto text-center space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                                        <x-icon name="inbox" class="w-6 h-6" />
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-800">Tidak Ada Transaksi Donasi</h4>
                                    <p class="text-xs text-slate-500">
                                        Tidak ditemukan data donasi yang cocok dengan kriteria pencarian dan filter aktif Anda.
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
        @if ($donations->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $donations->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: Pratinjau Bukti Transfer Pembayaran (Lightbox) -->
    @if ($showProofModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeProofModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-brand-600"></span>
                            <h3 class="text-base font-bold text-slate-900">Rincian & Bukti Pembayaran</h3>
                            <span class="font-mono text-xs font-bold text-brand-700 bg-brand-100/70 px-2 py-0.5 rounded-md">
                                {{ $selectedDonationCode }}
                            </span>
                        </div>
                        <button type="button" wire:click="closeProofModal" class="text-slate-400 hover:text-slate-600 p-1">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-6">
                        <!-- Gambar Bukti Transfer -->
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Berkas Bukti Transfer</p>
                            @if ($selectedProofUrl)
                                <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-slate-900/5 group text-center">
                                    <img src="{{ $selectedProofUrl }}"
                                         alt="Bukti Transfer {{ $selectedDonationCode }}"
                                         class="max-h-80 mx-auto object-contain rounded-xl shadow-xs">
                                    <div class="p-2 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                                        <span>Pratinjau Berkas Gambar</span>
                                        <a href="{{ $selectedProofUrl }}" target="_blank" class="inline-flex items-center space-x-1 font-bold text-brand-600 hover:underline">
                                            <span>Buka Ukuran Asli</span>
                                            <x-icon name="external-link" class="w-3.5 h-3.5" />
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="p-8 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50 text-center space-y-2">
                                    <x-icon name="image" class="w-8 h-8 text-slate-400 mx-auto" />
                                    <p class="text-xs font-bold text-slate-700">Belum Ada Bukti Transfer</p>
                                    <p class="text-[11px] text-slate-500 max-w-sm mx-auto">
                                        Donatur belum mengunggah gambar bukti transfer untuk transaksi donasi ini.
                                    </p>
                                </div>
                            @endif
                        </div>

                        <!-- Rincian Transaksi -->
                        <div class="grid grid-cols-2 gap-4 bg-slate-50/70 p-4 rounded-2xl border border-slate-200/80 text-xs">
                            <div>
                                <p class="text-slate-400 font-semibold text-[11px]">Donatur</p>
                                <p class="font-bold text-slate-900 mt-0.5">
                                    {{ $selectedDonorName }}
                                    @if ($selectedIsAnonymous)
                                        <span class="text-[10px] text-amber-700 font-bold bg-amber-100 px-1.5 py-0.2 rounded ml-1">Anonim</span>
                                    @endif
                                </p>
                                <p class="text-slate-500 text-[11px] mt-0.5">{{ $selectedDonorEmail ?? $selectedDonorPhone ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-slate-400 font-semibold text-[11px]">Program Tujuan</p>
                                <p class="font-bold text-slate-900 mt-0.5">{{ $selectedProgramTitle }}</p>
                            </div>

                            <div>
                                <p class="text-slate-400 font-semibold text-[11px]">Nominal Donasi</p>
                                <p class="font-black text-slate-900 text-sm mt-0.5">Rp {{ number_format($selectedNominal ?? 0, 0, ',', '.') }}</p>
                                @if ($selectedUniqueCode > 0)
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        Kode Unik: <span class="font-mono font-bold">{{ $selectedUniqueCode }}</span>
                                    </p>
                                    <p class="text-[11px] text-brand-700 font-bold">
                                        Total Bayar: Rp {{ number_format($selectedTotalAmount ?? 0, 0, ',', '.') }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <p class="text-slate-400 font-semibold text-[11px]">Metode Pembayaran</p>
                                <p class="font-bold text-slate-800 mt-0.5">{{ strtoupper($selectedPaymentMethod ?? '-') }}</p>
                                <p class="text-slate-400 text-[11px] mt-0.5">Waktu: {{ $selectedCreatedAt }}</p>
                            </div>

                            @if ($selectedDonorNotes)
                                <div class="col-span-2 pt-2 border-t border-slate-200">
                                    <p class="text-slate-400 font-semibold text-[11px]">Pesan / Doa Donatur:</p>
                                    <p class="text-slate-700 italic mt-0.5">"{{ $selectedDonorNotes }}"</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Modal Footer Actions -->
                    <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                        <button type="button"
                                wire:click="closeProofModal"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Tutup
                        </button>

                        @if ($selectedStatus === 'pending')
                            <div class="flex items-center space-x-2">
                                @can('donations.reject')
                                    <button type="button"
                                            wire:click="openRejectModal({{ $selectedDonationId }})"
                                            class="inline-flex items-center space-x-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 transition-colors">
                                        <x-icon name="x" class="w-3.5 h-3.5" />
                                        <span>Tolak Donasi</span>
                                    </button>
                                @endcan

                                @can('donations.verify')
                                    <button type="button"
                                            wire:click="confirmVerify({{ $selectedDonationId }})"
                                            class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition-colors shadow-xs">
                                        <x-icon name="check" class="w-4 h-4" />
                                        <span>Verifikasi Pembayaran</span>
                                    </button>
                                @endcan
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 2: Alasan Penolakan Donasi -->
    @if ($showRejectModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeRejectModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <div class="px-6 py-4 bg-rose-50/80 border-b border-rose-100 flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-rose-800">
                            <x-icon name="alert-triangle" class="w-5 h-5 text-rose-600" />
                            <h3 class="text-sm font-bold">Tolak Transaksi Donasi</h3>
                        </div>
                        <button type="button" wire:click="closeRejectModal" class="text-slate-400 hover:text-slate-600">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <p class="text-xs text-slate-600">
                            Anda akan menolak donasi dengan kode <span class="font-mono font-bold text-rose-700">{{ $rejectDonationCode }}</span>. Mohon tuliskan alasan penolakan secara jelas.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea wire:model="rejectionReason"
                                      rows="3"
                                      placeholder="Contoh: Bukti transfer palsu / tidak terdaftar di mutasi bank..."
                                      class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-rose-500 focus:border-rose-500"></textarea>
                            @error('rejectionReason')
                                <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-3">
                        <button type="button"
                                wire:click="closeRejectModal"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Batal
                        </button>
                        <button type="button"
                                wire:click="confirmReject"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 transition-colors shadow-xs">
                            <x-icon name="x-circle" class="w-4 h-4" />
                            <span>Konfirmasi Tolak</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

