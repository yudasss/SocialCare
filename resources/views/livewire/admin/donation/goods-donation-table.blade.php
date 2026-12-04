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

    <!-- 4 Kartu Metrik Ringkasan Real-Time (Logistik & Gudang) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Transaksi Donasi Barang -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 border border-brand-200/60">
                <x-icon name="package" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Donasi Barang</p>
                <p class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">
                    {{ number_format($stats['total_count']) }}
                    <span class="text-xs font-medium text-slate-500">paket</span>
                </p>
            </div>
        </div>

        <!-- 2. Menunggu Verifikasi / Kedatangan -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200/60">
                <x-icon name="truck" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Perlu Verifikasi</p>
                <p class="text-xl sm:text-2xl font-black text-amber-600 mt-0.5">
                    {{ number_format($stats['pending_count']) }}
                    <span class="text-xs font-medium text-slate-500">paket</span>
                </p>
            </div>
        </div>

        <!-- 3. Total Kuantitas Barang di Gudang -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0 border border-indigo-200/60">
                <x-icon name="layers" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Barang di Gudang</p>
                <p class="text-xl sm:text-2xl font-black text-indigo-600 mt-0.5">
                    {{ number_format($stats['in_storage_items'], 0, ',', '.') }}
                    <span class="text-xs font-medium text-slate-500">unit</span>
                </p>
            </div>
        </div>

        <!-- 4. Estimasi Nilai Logistik (Rp) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200/60">
                <x-icon name="wallet" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Estimasi Nilai Barang</p>
                <p class="text-base sm:text-xl font-black text-emerald-600 mt-0.5 truncate" title="Rp {{ number_format($stats['estimated_total_value'], 0, ',', '.') }}">
                    Rp {{ number_format($stats['estimated_total_value'], 0, ',', '.') }}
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
                       placeholder="Cari kode (DON-BRG-...), donatur, resi kurir, nama barang..."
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
                    <option value="verified">Terverifikasi / Di Gudang</option>
                    <option value="rejected">Ditolak (Rejected)</option>
                    <option value="cancelled">Dibatalkan (Cancelled)</option>
                </select>
            </div>

            <!-- Filter Metode Pengiriman -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Metode Pengiriman</label>
                <select wire:model.live="deliveryMethodFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                    <option value="">Semua Metode</option>
                    <option value="courier">Ekspedisi Kurir</option>
                    <option value="dropoff">Diantar Langsung (Dropoff)</option>
                    <option value="pickup">Penjemputan Donasi (Pickup)</option>
                </select>
            </div>

            <!-- Filter Kategori Barang -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kategori Barang</label>
                <select wire:model.live="categoryFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500 truncate">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Program Tujuan -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Program Kampanye</label>
                <select wire:model.live="programFilter"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500 truncate">
                    <option value="">Semua Program</option>
                    @foreach ($programs as $prog)
                        <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                    @endforeach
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
            <div class="sm:col-span-2 md:col-span-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input type="date"
                       wire:model.live="dateTo"
                       class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
            </div>

            @if ($isSuperAdmin)
                <!-- Filter Organisasi (Super Admin Only) -->
                <div class="sm:col-span-2 md:col-span-3 lg:col-span-4">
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

    <!-- Tabel Data Donasi Barang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('donation_code')">
                            <div class="flex items-center space-x-1.5">
                                <span>Kode & Ekspedisi</span>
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
                        <th class="py-3.5 px-4">Rincian Barang & Kuantitas</th>
                        <th class="py-3.5 px-4">Estimasi Nilai</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:bg-slate-100 transition-colors" wire:click="sortBy('status')">
                            <div class="flex items-center space-x-1.5">
                                <span>Status & Penerimaan</span>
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
                            <!-- Kode Transaksi & Ekspedisi -->
                            <td class="py-3.5 px-4 align-top">
                                <span class="font-mono font-bold text-indigo-700 bg-indigo-50/80 px-2 py-0.5 rounded-lg border border-indigo-200/60 inline-block">
                                    {{ $donation->donation_code }}
                                </span>

                                <div class="mt-1.5 space-y-0.5">
                                    @if ($donation->delivery_method === 'courier')
                                        <div class="flex items-center space-x-1 text-[11px] text-slate-600">
                                            <x-icon name="truck" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                            <span class="font-bold text-slate-800">{{ $donation->courier_name ?? 'Kurir Ekspedisi' }}</span>
                                        </div>
                                        @if ($donation->tracking_number)
                                            <p class="text-[11px] text-slate-500 font-mono font-semibold" title="Nomor Resi">
                                                Resi: <span class="text-brand-600">{{ $donation->tracking_number }}</span>
                                            </p>
                                        @else
                                            <span class="text-[10px] text-amber-600 italic">Belum ada resi</span>
                                        @endif
                                    @elseif ($donation->delivery_method === 'dropoff')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                            Antar Langsung (Dropoff)
                                        </span>
                                    @elseif ($donation->delivery_method === 'pickup')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            Penjemputan Donasi
                                        </span>
                                    @endif
                                </div>

                                @if ($isSuperAdmin)
                                    <p class="text-[11px] text-slate-400 font-medium mt-1 truncate max-w-[150px]" title="{{ $donation->organization->name ?? '' }}">
                                        {{ $donation->organization->name ?? '-' }}
                                    </p>
                                @endif
                            </td>

                            <!-- Donatur -->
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

                            <!-- Program Tujuan -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($donation->program)
                                    <a href="/admin/programs/{{ $donation->program->id }}"
                                       class="font-semibold text-brand-600 hover:text-brand-800 hover:underline line-clamp-2"
                                       title="{{ $donation->program->title }}">
                                        {{ $donation->program->title }}
                                    </a>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-600">
                                        Logistik Umum Lembaga
                                    </span>
                                @endif
                            </td>

                            <!-- Rincian Barang & Kuantitas -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-bold text-slate-800 text-xs">
                                    {{ $donation->items->count() }} jenis barang
                                </p>
                                <div class="mt-1 space-y-1">
                                    @foreach ($donation->items->take(2) as $item)
                                        <div class="flex items-center space-x-1 text-[11px] text-slate-600">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                                            <span class="font-semibold text-slate-900 truncate max-w-[130px]">{{ $item->item_name }}</span>
                                            <span class="text-slate-500">({{ (float) $item->quantity }} {{ $item->unit }})</span>
                                        </div>
                                    @endforeach
                                    @if ($donation->items->count() > 2)
                                        <p class="text-[10px] text-slate-400 italic">
                                            + {{ $donation->items->count() - 2 }} barang lainnya
                                        </p>
                                    @endif
                                </div>
                            </td>

                            <!-- Estimasi Nilai Logistik -->
                            <td class="py-3.5 px-4 align-top">
                                @php
                                    $totalValue = (float) $donation->items->sum('estimated_value');
                                @endphp
                                <p class="font-bold text-slate-900 text-xs">
                                    Rp {{ number_format($totalValue, 0, ',', '.') }}
                                </p>
                                <p class="text-[10px] text-slate-400 mt-0.5">Estimasi total nilai</p>
                            </td>

                            <!-- Tanggal & Status Verifikasi -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($donation->status === 'verified')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                        <span>Di Gudang</span>
                                    </span>
                                    @if ($donation->verifiedByUser)
                                        <p class="text-[10px] text-slate-500 mt-1">
                                            Oleh: <span class="font-medium text-slate-700">{{ $donation->verifiedByUser->name }}</span>
                                        </p>
                                    @endif
                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ $donation->received_at?->format('d M Y, H:i') ?? $donation->verified_at?->format('d M Y, H:i') }}</p>
                                @elseif ($donation->status === 'pending')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <x-icon name="clock" class="w-3.5 h-3.5" />
                                        <span>Menunggu Kedatangan</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400 mt-1">{{ $donation->created_at?->format('d M Y, H:i') }}</p>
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
                                <div class="flex items-center justify-end space-x-1.5">
                                    <!-- Tombol Rincian & Lokasi Rak Gudang -->
                                    <button type="button"
                                            wire:click="viewDetails({{ $donation->id }})"
                                            title="Lihat Rincian Barang & Gudang"
                                            class="p-1.5 rounded-lg text-slate-600 bg-slate-100 hover:bg-brand-50 hover:text-brand-600 transition-colors">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </button>

                                    <!-- Tombol Pembaruan Resi (Jika Pending & Metode Kurir) -->
                                    @if ($donation->status === 'pending')
                                        <button type="button"
                                                wire:click="openDeliveryModal('{{ $donation->donation_code }}')"
                                                title="Perbarui Resi / Ekspedisi"
                                                class="p-1.5 rounded-lg text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white transition-colors">
                                            <x-icon name="truck" class="w-4 h-4" />
                                        </button>

                                        <!-- Tombol Konfirmasi Penerimaan Langsung -->
                                        @can('donations.verify')
                                            <button type="button"
                                                    wire:click="confirmReceive({{ $donation->id }})"
                                                    wire:confirm="Konfirmasi fisik: Anda yakin barang donasi {{ $donation->donation_code }} telah diterima di gudang?"
                                                    title="Konfirmasi Penerimaan Fisik"
                                                    class="p-1.5 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-600 hover:text-white transition-colors">
                                                <x-icon name="check" class="w-4 h-4" />
                                            </button>
                                        @endcan

                                        <!-- Tombol Tolak Donasi Barang -->
                                        @can('donations.reject')
                                            <button type="button"
                                                    wire:click="openRejectModal({{ $donation->id }})"
                                                    title="Tolak Donasi Barang"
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
                                        <x-icon name="package" class="w-6 h-6" />
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-800">Tidak Ada Donasi Barang</h4>
                                    <p class="text-xs text-slate-500">
                                        Tidak ditemukan transaksi donasi barang yang sesuai dengan filter atau kata kunci pencarian Anda.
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

    <!-- MODAL 1: Rincian Donasi & Konfirmasi Penerimaan Fisik di Gudang -->
    @if ($showDetailModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeDetailModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-3xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                            <h3 class="text-base font-bold text-slate-900">Rincian Barang & Inventaris Gudang</h3>
                            <span class="font-mono text-xs font-bold text-indigo-700 bg-indigo-100/70 px-2 py-0.5 rounded-md">
                                {{ $selectedDonationCode }}
                            </span>
                        </div>
                        <button type="button" wire:click="closeDetailModal" class="text-slate-400 hover:text-slate-600 p-1">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-6">
                        <!-- Informasi Pengiriman & Donatur -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 bg-slate-50/70 p-4 rounded-2xl border border-slate-200/80 text-xs">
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
                                <p class="text-slate-400 font-semibold text-[11px]">Metode Pengiriman</p>
                                <p class="font-bold text-slate-900 mt-0.5">
                                    {{ match($selectedDeliveryMethod) {
                                        'courier' => 'Ekspedisi Kurir',
                                        'dropoff' => 'Antar Langsung',
                                        'pickup' => 'Jemput Donasi',
                                        default => ucfirst($selectedDeliveryMethod ?? '-'),
                                    } }}
                                </p>
                                @if ($selectedCourierName)
                                    <p class="text-[11px] text-slate-600 font-medium">{{ $selectedCourierName }}</p>
                                @endif
                                @if ($selectedTrackingNumber)
                                    <p class="text-[10px] text-brand-600 font-mono font-bold">Resi: {{ $selectedTrackingNumber }}</p>
                                @endif
                            </div>

                            <div>
                                <p class="text-slate-400 font-semibold text-[11px]">Program Tujuan</p>
                                <p class="font-bold text-slate-900 mt-0.5">{{ $selectedProgramTitle }}</p>
                                <p class="text-slate-400 text-[10px] mt-0.5">Waktu: {{ $selectedCreatedAt }}</p>
                            </div>

                            <div>
                                <p class="text-slate-400 font-semibold text-[11px]">Status Saat Ini</p>
                                <p class="font-bold mt-0.5 {{ $selectedStatus === 'verified' ? 'text-emerald-600' : ($selectedStatus === 'pending' ? 'text-amber-600' : 'text-slate-700') }}">
                                    {{ match($selectedStatus) {
                                        'verified' => 'Di Gudang (Terverifikasi)',
                                        'pending' => 'Menunggu Kedatangan',
                                        'rejected' => 'Ditolak',
                                        default => ucfirst($selectedStatus ?? '-'),
                                    } }}
                                </p>
                                @if ($selectedVerifiedBy)
                                    <p class="text-[10px] text-slate-500 mt-0.5">Petugas: {{ $selectedVerifiedBy }}</p>
                                @endif
                            </div>

                            @if ($selectedDonorNotes)
                                <div class="col-span-2 md:col-span-4 pt-2 border-t border-slate-200">
                                    <p class="text-slate-400 font-semibold text-[11px]">Pesan / Doa Donatur:</p>
                                    <p class="text-slate-700 italic mt-0.5">"{{ $selectedDonorNotes }}"</p>
                                </div>
                            @endif
                        </div>

                        <!-- Daftar Item Barang Donasi & Penentuan Lokasi Rak Gudang -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Item Barang Masuk</h4>
                                    <p class="text-[11px] text-slate-500">Tentukan lokasi rak gudang untuk setiap barang sebelum mengonfirmasi penerimaan.</p>
                                </div>
                                <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-200/60">
                                    {{ count($selectedItems) }} Macam Barang
                                </span>
                            </div>

                            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                            <th class="py-2.5 px-3">Nama Barang</th>
                                            <th class="py-2.5 px-3">Kategori</th>
                                            <th class="py-2.5 px-3">Kuantitas</th>
                                            <th class="py-2.5 px-3">Kondisi</th>
                                            <th class="py-2.5 px-3">Estimasi Nilai</th>
                                            <th class="py-2.5 px-3">Lokasi Rak Gudang</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($selectedItems as $index => $item)
                                            <tr class="hover:bg-slate-50/50">
                                                <td class="py-2.5 px-3 font-bold text-slate-900">
                                                    {{ $item['item_name'] }}
                                                </td>
                                                <td class="py-2.5 px-3 text-slate-600">
                                                    {{ $item['category_name'] }}
                                                </td>
                                                <td class="py-2.5 px-3 font-semibold text-slate-800">
                                                    {{ $item['quantity'] }} {{ $item['unit'] }}
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-bold {{ $item['condition'] === 'new' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                                        {{ match($item['condition']) {
                                                            'new' => 'Baru',
                                                            'like_new' => 'Seperti Baru',
                                                            'good' => 'Bagus',
                                                            'fair' => 'Cukup',
                                                            default => ucfirst($item['condition']),
                                                        } }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 font-medium text-slate-700">
                                                    Rp {{ number_format($item['estimated_value'], 0, ',', '.') }}
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    @if ($selectedStatus === 'pending')
                                                        <input type="text"
                                                               wire:model="selectedItems.{{ $index }}.storage_location"
                                                               placeholder="Contoh: Rak A-2, Gudang Barat"
                                                               class="w-full px-2 py-1 text-xs rounded-lg border border-slate-300 focus:ring-1 focus:ring-indigo-500">
                                                    @else
                                                        <span class="font-semibold text-slate-800 bg-slate-100 px-2 py-0.5 rounded">
                                                            {{ $item['storage_location'] ?? 'Gudang Utama' }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer Actions -->
                    <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                        <button type="button"
                                wire:click="closeDetailModal"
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
                                        <span>Tolak Barang</span>
                                    </button>
                                @endcan

                                <button type="button"
                                        wire:click="confirmReceive({{ $selectedDonationId }})"
                                        class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 transition-colors shadow-xs">
                                    <x-icon name="check" class="w-4 h-4" />
                                    <span>Konfirmasi Masuk Gudang</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 2: Alasan Penolakan Donasi Barang -->
    @if ($showRejectModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeRejectModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <div class="px-6 py-4 bg-rose-50/80 border-b border-rose-100 flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-rose-800">
                            <x-icon name="alert-triangle" class="w-5 h-5 text-rose-600" />
                            <h3 class="text-sm font-bold">Tolak Donasi Barang</h3>
                        </div>
                        <button type="button" wire:click="closeRejectModal" class="text-slate-400 hover:text-slate-600">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <p class="text-xs text-slate-600">
                            Anda akan menolak paket barang donasi <span class="font-mono font-bold text-rose-700">{{ $rejectDonationCode }}</span>. Mohon cantumkan alasan penolakan secara jelas (misal: barang rusak atau tidak layak konsumsi).
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea wire:model="rejectionReason"
                                      rows="3"
                                      placeholder="Contoh: Barang kadaluwarsa / rusak berat dalam perjalanan ekspedisi..."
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

    <!-- MODAL 3: Pembaruan Ekspedisi & Nomor Resi Pengiriman -->
    @if ($showDeliveryModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeDeliveryModal"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
                    <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center space-x-2 text-slate-900">
                            <x-icon name="truck" class="w-5 h-5 text-indigo-600" />
                            <h3 class="text-sm font-bold">Pembaruan Pengiriman / Ekspedisi</h3>
                        </div>
                        <button type="button" wire:click="closeDeliveryModal" class="text-slate-400 hover:text-slate-600">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <p class="text-xs text-slate-600">
                            Perbarui informasi kurir dan nomor resi paket donasi <span class="font-mono font-bold text-indigo-700">{{ $deliveryDonationCode }}</span>.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pengiriman</label>
                            <select wire:model.live="deliveryMethod"
                                    class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                                <option value="courier">Ekspedisi Kurir</option>
                                <option value="dropoff">Antar Langsung ke Gudang (Dropoff)</option>
                                <option value="pickup">Penjemputan Donasi (Pickup)</option>
                            </select>
                        </div>

                        @if ($deliveryMethod === 'courier')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ekspedisi / Kurir</label>
                                <input type="text"
                                       wire:model="courierName"
                                       placeholder="Contoh: JNE, J&T, SiCepat, AnterAja"
                                       class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs text-slate-800 focus:ring-1 focus:ring-brand-500">
                                @error('courierName')
                                    <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Resi Pengiriman</label>
                                <input type="text"
                                       wire:model="trackingNumber"
                                       placeholder="Contoh: 001234567890"
                                       class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs font-mono text-slate-800 focus:ring-1 focus:ring-brand-500">
                                @error('trackingNumber')
                                    <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-3">
                        <button type="button"
                                wire:click="closeDeliveryModal"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Batal
                        </button>
                        <button type="button"
                                wire:click="saveDeliveryInfo"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 transition-colors shadow-xs">
                            <x-icon name="check" class="w-4 h-4" />
                            <span>Simpan Pengiriman</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

