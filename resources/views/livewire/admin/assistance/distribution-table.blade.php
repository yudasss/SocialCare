<div class="space-y-6">
    <!-- 1. FEEDBACK ALERT MESSAGE -->
    @if ($feedbackMessage)
        <div class="p-4 rounded-2xl flex items-center justify-between border {{ $feedbackType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
            <div class="flex items-center space-x-3">
                <x-icon name="{{ $feedbackType === 'success' ? 'check-circle' : 'alert-circle' }}" class="w-5 h-5 shrink-0" />
                <span class="text-sm font-semibold">{{ $feedbackMessage }}</span>
            </div>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="text-slate-400 hover:text-slate-600 transition-colors">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- 2. SUMMARY KPI STATS -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <!-- Total Penyaluran -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Penyaluran</p>
                <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <x-icon name="truck" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-slate-900 mt-2">{{ number_format($stats['total']) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Seluruh transaksi distribusi</p>
        </div>

        <!-- Terjadwal -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Terjadwal</p>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="calendar" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-2">{{ number_format($stats['planned']) }}</p>
            <p class="text-[11px] text-amber-700/70 mt-1">Menunggu eksekusi lapangan</p>
        </div>

        <!-- Dalam Pengiriman -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">Dalam Proses</p>
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <x-icon name="navigation" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-blue-600 mt-2">{{ number_format($stats['in_transit']) }}</p>
            <p class="text-[11px] text-blue-700/70 mt-1">Perjalanan / pengiriman</p>
        </div>

        <!-- Selesai Tersalurkan -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Selesai</p>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="check-circle" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-emerald-600 mt-2">{{ number_format($stats['completed']) }}</p>
            <p class="text-[11px] text-emerald-700/70 mt-1">Diterima lengkap oleh mustahik</p>
        </div>

        <!-- Akumulasi Dana Disalurkan -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-teal-600 uppercase tracking-wider">Dana Disalurkan</p>
                <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <x-icon name="banknote" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-xl font-black text-teal-700 mt-2 truncate" title="Rp {{ number_format($stats['total_funds'], 0, ',', '.') }}">
                Rp {{ number_format($stats['total_funds'] / 1000000, 1) }}M
            </p>
            <p class="text-[11px] text-teal-800/70 mt-1">Pencairan dana langsung</p>
        </div>
    </div>

    <!-- 3. HEADER AKSI & FILTER TOOLBAR -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Transaksi Distribusi & Penyaluran Bantuan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pantau realisasi serah terima bantuan langsung kepada penerima manfaat.</p>
            </div>

            @if (auth()->check() && (auth()->user()->can('distributions.create') || auth()->user()->isSuperAdmin()))
                <button type="button"
                        wire:click="openCreateModal()"
                        class="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all shrink-0">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Jadwalkan Penyaluran Baru</span>
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search Input -->
            <div class="lg:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari kode distribusi, nama mustahik, NIK, petugas, catatan..."
                       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                @if ($search)
                    <button type="button" wire:click="$set('search', '')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <x-icon name="x" class="w-3.5 h-3.5" />
                    </button>
                @endif
            </div>

            <!-- Filter Status -->
            <div>
                <select wire:model.live="statusFilter"
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all">
                    <option value="">Semua Status Penyaluran</option>
                    <option value="planned">Dijadwalkan (Planned)</option>
                    <option value="in_transit">Dalam Pengiriman (In Transit)</option>
                    <option value="completed">Selesai Tersalurkan (Completed)</option>
                    <option value="failed">Gagal / Tertunda (Failed)</option>
                </select>
            </div>

            <!-- Filter Kanal Penyaluran -->
            <div>
                <select wire:model.live="channelFilter"
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all">
                    <option value="">Semua Kanal Distribusi</option>
                    <option value="direct_goods">Serah Terima Barang Langsung</option>
                    <option value="cash">Tunai Langsung (Cash)</option>
                    <option value="bank_transfer">Transfer Rekening Bank</option>
                    <option value="courier">Jasa Ekspedisi / Kurir</option>
                </select>
            </div>

            <!-- Filter Organisasi (Super Admin) -->
            @if ($isSuperAdmin && $organizations->isNotEmpty())
                <div>
                    <select wire:model.live="organizationFilter"
                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all">
                        <option value="">Semua Lembaga Yayasan</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        @if ($search || $statusFilter || $channelFilter || $dateFrom || $dateTo || $organizationFilter)
            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <button type="button"
                        wire:click="resetFilters"
                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </button>
            </div>
        @endif
    </div>

    <!-- 4. TABEL DAFTAR PENYALURAN BANTUAN -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 border-b border-slate-200 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('distribution_code')">
                            <div class="flex items-center space-x-1">
                                <span>Kode & Tgl</span>
                                @if ($sortField === 'distribution_code')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Penerima Bantuan & Pengajuan</th>
                        <th class="py-3.5 px-4">Petugas Lapangan</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('channel')">
                            <div class="flex items-center space-x-1">
                                <span>Kanal</span>
                                @if ($sortField === 'channel')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Rincian Bantuan</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('status')">
                            <div class="flex items-center space-x-1">
                                <span>Status</span>
                                @if ($sortField === 'status')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Bukti & BAST</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($distributions as $dist)
                        <tr class="hover:bg-slate-50/70 transition-colors group">
                            <!-- Kode & Tanggal -->
                            <td class="py-3.5 px-4 align-top">
                                <a href="{{ route('admin.distributions.show', $dist) }}" class="font-mono font-bold text-brand-600 hover:underline">
                                    {{ $dist->distribution_code }}
                                </a>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $dist->distribution_date ? $dist->distribution_date->translatedFormat('d M Y') : '-' }}
                                </p>
                            </td>

                            <!-- Penerima Bantuan & Pengajuan -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($dist->application && $dist->application->beneficiary)
                                    <a href="{{ route('admin.beneficiaries.show', $dist->application->beneficiary) }}" class="font-bold text-slate-800 hover:text-brand-600 hover:underline">
                                        {{ $dist->application->beneficiary->full_name }}
                                    </a>
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        Ref: <a href="{{ route('admin.applications.show', $dist->application) }}" class="font-mono font-semibold text-slate-600 hover:underline">{{ $dist->application->application_code }}</a>
                                    </p>
                                @else
                                    <span class="text-slate-400 italic">Data terhapus</span>
                                @endif
                            </td>

                            <!-- Petugas Lapangan -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="font-semibold text-slate-800">{{ $dist->officer?->name ?? 'Petugas Penyalur' }}</p>
                                <p class="text-[10px] text-slate-400">{{ $dist->officer?->email ?? '-' }}</p>
                            </td>

                            <!-- Kanal Penyaluran -->
                            <td class="py-3.5 px-4 align-top">
                                @php
                                    $channelBadge = match ($dist->channel) {
                                        'cash' => ['bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'label' => 'Tunai Langsung'],
                                        'bank_transfer' => ['bg' => 'bg-blue-50 text-blue-800 border-blue-200', 'label' => 'Transfer Bank'],
                                        'direct_goods' => ['bg' => 'bg-amber-50 text-amber-800 border-amber-200', 'label' => 'Barang Langsung'],
                                        'courier' => ['bg' => 'bg-purple-50 text-purple-800 border-purple-200', 'label' => 'Ekspedisi Kurir'],
                                        default => ['bg' => 'bg-slate-50 text-slate-800 border-slate-200', 'label' => ucfirst($dist->channel)],
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $channelBadge['bg'] }}">
                                    {{ $channelBadge['label'] }}
                                </span>
                            </td>

                            <!-- Rincian Bantuan -->
                            <td class="py-3.5 px-4 align-top max-w-[200px]">
                                @if ($dist->items->isNotEmpty())
                                    <div class="space-y-0.5">
                                        @foreach ($dist->items->take(2) as $item)
                                            <p class="text-[11px] font-bold text-slate-700 truncate">
                                                &bull; {{ $item->item_name }} ({{ number_format((float) $item->quantity, 0) }} {{ $item->unit }})
                                            </p>
                                        @endforeach
                                        @if ($dist->items->count() > 2)
                                            <span class="text-[10px] text-slate-400 italic">+{{ $dist->items->count() - 2 }} item lainnya</span>
                                        @endif
                                    </div>
                                @endif

                                @if ($dist->funds->isNotEmpty())
                                    @foreach ($dist->funds as $fund)
                                        <p class="text-[11px] font-black text-emerald-700 mt-0.5">
                                            Rp {{ number_format((float) $fund->amount, 0, ',', '.') }}
                                        </p>
                                    @endforeach
                                @endif

                                @if ($dist->items->isEmpty() && $dist->funds->isEmpty())
                                    <span class="text-slate-400 text-[11px] italic">Bantuan Umum</span>
                                @endif
                            </td>

                            <!-- Status Alur -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($dist->status === 'planned')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        Dijadwalkan
                                    </span>
                                @elseif ($dist->status === 'in_transit')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                        Dalam Pengiriman
                                    </span>
                                @elseif ($dist->status === 'completed')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        Gagal
                                    </span>
                                @endif
                            </td>

                            <!-- Bukti Serah Terima -->
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-center space-x-1">
                                    @if ($dist->handover_proof_url)
                                        <a href="{{ $dist->handover_proof_url }}" target="_blank" class="p-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100" title="Foto Serah Terima">
                                            <x-icon name="camera" class="w-4 h-4" />
                                        </a>
                                    @endif
                                    @if ($dist->recipient_signature_url)
                                        <a href="{{ $dist->recipient_signature_url }}" target="_blank" class="p-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100" title="Tanda Tangan / BAST">
                                            <x-icon name="pen-tool" class="w-4 h-4" />
                                        </a>
                                    @endif
                                    @if (! $dist->handover_proof_url && ! $dist->recipient_signature_url)
                                        <span class="text-slate-400 text-[10px] italic">Belum diunggah</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 align-top text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openQuickView({{ $dist->id }})"
                                        title="Pratinjau Ringkas"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </button>

                                @if (auth()->check() && (auth()->user()->can('distributions.confirm') || auth()->user()->can('distributions.proof_upload') || auth()->user()->isSuperAdmin()))
                                    <button type="button"
                                            wire:click="openUpdateStatusModal({{ $dist->id }})"
                                            title="Update Status / Upload Bukti"
                                            class="p-1.5 rounded-lg text-brand-600 hover:text-brand-800 hover:bg-brand-50 transition-colors">
                                        <x-icon name="edit-3" class="w-4 h-4" />
                                    </button>
                                @endif

                                <a href="{{ route('admin.distributions.show', $dist) }}"
                                   title="Buka Lembar Detail"
                                   class="inline-flex items-center p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors">
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <x-icon name="truck" class="w-8 h-8 mx-auto text-slate-300 mb-1" />
                                <p class="text-xs">Tidak ada data transaksi penyaluran bantuan sosial.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $distributions->links() }}
        </div>
    </div>

    <!-- 5. MODAL JADWALKAN PENYALURAN BARU -->
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="create-dist-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeCreateModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                    <form wire:submit="submitCreateDistribution">
                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">Logistik Lapangan</span>
                                <h3 class="text-base font-black text-slate-900">Jadwalkan Penyaluran Bantuan Sosial</h3>
                            </div>
                            <button type="button" wire:click="closeCreateModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                            <!-- Pilihan Berkas Pengajuan Disetujui -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Berkas Pengajuan Bantuan (Approved) <span class="text-rose-500">*</span>
                                </label>
                                @if ($selectedAppId && $selectedAppCode)
                                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                                        <div>
                                            <span class="font-mono font-bold text-brand-600 text-xs">{{ $selectedAppCode }}</span>
                                            <p class="font-bold text-slate-900 text-xs mt-0.5">{{ $selectedBeneficiaryName }}</p>
                                            @if ($selectedApprovedAmount)
                                                <p class="text-[11px] text-slate-500">Plafon: Rp {{ number_format($selectedApprovedAmount, 0, ',', '.') }}</p>
                                            @endif
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Siap Salur</span>
                                            <button type="button"
                                                    wire:click="clearSelectedApp"
                                                    class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold text-rose-600 hover:text-rose-800 hover:bg-rose-50 transition-colors">
                                                Ganti Pilihan
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <select wire:model.live="selectedAppId"
                                            class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="">-- Pilih Pengajuan Bantuan yang Disetujui --</option>
                                        @foreach ($approvedApplications as $appItem)
                                            <option value="{{ $appItem->id }}">
                                                {{ $appItem->application_code }} - {{ $appItem->beneficiary?->full_name }} (Rp {{ number_format((float) ($appItem->approved_amount ?? $appItem->requested_amount), 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                                @error('selectedAppId') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Tanggal Penyaluran -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Tanggal Penyaluran <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date"
                                           wire:model="distributionDate"
                                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                    @error('distributionDate') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <!-- Kanal Distribusi -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Kanal Distribusi <span class="text-rose-500">*</span>
                                    </label>
                                    <select wire:model.live="channel"
                                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="direct_goods">Serah Terima Barang Langsung</option>
                                        <option value="cash">Pemberian Tunai (Cash Handover)</option>
                                        <option value="bank_transfer">Transfer Rekening Bank</option>
                                        <option value="courier">Pengiriman Kurir / Ekspedisi</option>
                                    </select>
                                    @error('channel') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Petugas Penyalur Lapangan -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Petugas Lapangan Penanggung Jawab
                                    </label>
                                    <select wire:model="officerId"
                                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="">-- Pilih Petugas Penyalur --</option>
                                        @foreach ($staffOfficers as $staff)
                                            <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->email }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Status Awal -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Status Penyaluran
                                    </label>
                                    <select wire:model="status"
                                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        <option value="planned">Dijadwalkan (Planned)</option>
                                        <option value="in_transit">Dalam Pengiriman (In Transit)</option>
                                        <option value="completed">Langsung Selesai (Completed)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Repeater Item Barang Bantuan (jika direct_goods atau courier) -->
                            <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200 space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-amber-900 uppercase tracking-wider">
                                        Rincian Barang Bantuan (Logistik)
                                    </label>
                                    <button type="button"
                                            wire:click="addItemRow"
                                            class="text-[11px] font-bold text-amber-800 hover:text-amber-950 flex items-center space-x-1">
                                        <x-icon name="plus" class="w-3.5 h-3.5" />
                                        <span>Tambah Item</span>
                                    </button>
                                </div>

                                @foreach ($items as $index => $itemRow)
                                    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-amber-200">
                                        <div class="col-span-5">
                                            <input type="text"
                                                   wire:model="items.{{ $index }}.item_name"
                                                   placeholder="Nama barang (mis: Paket Beras 10kg)..."
                                                   class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white">
                                        </div>
                                        <div class="col-span-3">
                                            <input type="number"
                                                   step="0.01"
                                                   wire:model="items.{{ $index }}.quantity"
                                                   placeholder="Jumlah"
                                                   class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 focus:bg-white">
                                        </div>
                                        <div class="col-span-3">
                                            <input type="text"
                                                   wire:model="items.{{ $index }}.unit"
                                                   placeholder="Satuan (Pcs/Paket)"
                                                   class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white">
                                        </div>
                                        <div class="col-span-1 text-right">
                                            <button type="button" wire:click="removeItemRow({{ $index }})" class="p-1 rounded text-rose-500 hover:bg-rose-50">
                                                <x-icon name="trash-2" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Repeater Dana Bantuan (jika cash atau bank_transfer) -->
                            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200 space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-emerald-900 uppercase tracking-wider">
                                        Rincian Pencairan Dana Bantuan (Tunai / Rekening)
                                    </label>
                                    <button type="button"
                                            wire:click="addFundRow"
                                            class="text-[11px] font-bold text-emerald-800 hover:text-emerald-950 flex items-center space-x-1">
                                        <x-icon name="plus" class="w-3.5 h-3.5" />
                                        <span>Tambah Alokasi Dana</span>
                                    </button>
                                </div>

                                @foreach ($funds as $fIndex => $fundRow)
                                    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-emerald-200">
                                        <div class="col-span-5">
                                            <input type="number"
                                                   step="1000"
                                                   wire:model="funds.{{ $fIndex }}.amount"
                                                   placeholder="Nominal (Rp)..."
                                                   class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 focus:bg-white">
                                        </div>
                                        <div class="col-span-3">
                                            <select wire:model="funds.{{ $fIndex }}.payment_method"
                                                    class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-800">
                                                <option value="cash">Tunai</option>
                                                <option value="bank_transfer">Transfer Bank</option>
                                            </select>
                                        </div>
                                        <div class="col-span-3">
                                            <input type="text"
                                                   wire:model="funds.{{ $fIndex }}.disbursement_reference"
                                                   placeholder="No. Referensi / Resi"
                                                   class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white">
                                        </div>
                                        <div class="col-span-1 text-right">
                                            <button type="button" wire:click="removeFundRow({{ $fIndex }})" class="p-1 rounded text-rose-500 hover:bg-rose-50">
                                                <x-icon name="trash-2" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Catatan Penyaluran -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Catatan / Instruksi Khusus Penyaluran
                                </label>
                                <textarea wire:model="notes"
                                          rows="2"
                                          placeholder="Titik kumpul serah terima, rute pengiriman, atau catatan penerima..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                            </div>

                            <!-- Upload Berkas Foto & Tanda Tangan (Opsional saat buat jadwal) -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Foto Bukti Serah Terima (Opsional)
                                    </label>
                                    <input type="file"
                                           wire:model="handoverProof"
                                           accept="image/*,.pdf"
                                           class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-brand-50 file:text-brand-700">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Tanda Tangan / BAST Penerima (Opsional)
                                    </label>
                                    <input type="file"
                                           wire:model="recipientSignature"
                                           accept="image/*"
                                           class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-brand-50 file:text-brand-700">
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" wire:click="closeCreateModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all disabled:opacity-50">
                                <span wire:loading.remove>Simpan Jadwal Penyaluran</span>
                                <span wire:loading class="flex items-center space-x-1.5">
                                    <x-icon name="loader" class="w-3.5 h-3.5 animate-spin" />
                                    <span>Menyimpan...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- 6. MODAL UPDATE STATUS & UPLOAD BUKTI SERAH TERIMA -->
    @if ($showUpdateStatusModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="update-status-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeUpdateStatusModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
                    <form wire:submit="submitUpdateStatus">
                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">{{ $updateDistributionCode }}</span>
                                <h3 class="text-base font-black text-slate-900">Perbarui Status Penyaluran</h3>
                            </div>
                            <button type="button" wire:click="closeUpdateStatusModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Penerima Bantuan</p>
                                <p class="text-xs font-black text-slate-900 mt-0.5">{{ $updateBeneficiaryName }}</p>
                            </div>

                            <!-- Pilihan Status Target -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Status Penyaluran Terkini <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2 {{ $newStatus === 'planned' ? 'border-amber-500 bg-amber-50 text-amber-900 ring-2 ring-amber-500/20' : 'border-slate-200 bg-white text-slate-700' }}">
                                        <input type="radio" wire:model.live="newStatus" value="planned" class="sr-only">
                                        <span>Dijadwalkan</span>
                                    </label>
                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2 {{ $newStatus === 'in_transit' ? 'border-blue-500 bg-blue-50 text-blue-900 ring-2 ring-blue-500/20' : 'border-slate-200 bg-white text-slate-700' }}">
                                        <input type="radio" wire:model.live="newStatus" value="in_transit" class="sr-only">
                                        <span>Dalam Pengiriman</span>
                                    </label>
                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2 {{ $newStatus === 'completed' ? 'border-emerald-500 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white text-slate-700' }}">
                                        <input type="radio" wire:model.live="newStatus" value="completed" class="sr-only">
                                        <span class="text-emerald-700">Selesai (Diterima)</span>
                                    </label>
                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2 {{ $newStatus === 'failed' ? 'border-rose-500 bg-rose-50 text-rose-900 ring-2 ring-rose-500/20' : 'border-slate-200 bg-white text-slate-700' }}">
                                        <input type="radio" wire:model.live="newStatus" value="failed" class="sr-only">
                                        <span class="text-rose-700">Gagal / Tertunda</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Upload Foto Bukti Serah Terima -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Foto Bukti Serah Terima Lapangan
                                </label>
                                <input type="file"
                                       wire:model="updateHandoverProof"
                                       accept="image/*,.pdf"
                                       class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-brand-50 file:text-brand-700">
                                @error('updateHandoverProof') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Upload Tanda Tangan / BAST Digital -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Tanda Tangan / Berita Acara (BAST)
                                </label>
                                <input type="file"
                                       wire:model="updateRecipientSignature"
                                       accept="image/*"
                                       class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-brand-50 file:text-brand-700">
                                @error('updateRecipientSignature') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Catatan Penyaluran -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Catatan Tambahan
                                </label>
                                <textarea wire:model="updateNotes"
                                          rows="2"
                                          placeholder="Keterangan kondisi serah terima..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" wire:click="closeUpdateStatusModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all disabled:opacity-50">
                                <span wire:loading.remove>Simpan Pembaruan</span>
                                <span wire:loading class="flex items-center space-x-1.5">
                                    <x-icon name="loader" class="w-3.5 h-3.5 animate-spin" />
                                    <span>Menyimpan...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- 7. MODAL QUICK VIEW RINGKASAN PENYALURAN -->
    @if ($showQuickViewModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="quick-view-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeQuickView"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">{{ $quickDistCode }}</span>
                            <h3 class="text-base font-black text-slate-900">Rincian Penyaluran Bantuan</h3>
                        </div>
                        <button type="button" wire:click="closeQuickView" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Penerima Bantuan</p>
                                <p class="text-sm font-black text-slate-900">{{ $quickBeneficiaryName }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Petugas: {{ $quickOfficerName }} &bull; Tgl: {{ $quickDistDate }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $quickStatus === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $quickStatus }}
                                </span>
                            </div>
                        </div>

                        <!-- Item Barang -->
                        @if (!empty($quickItems))
                            <div>
                                <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Barang Logistik yang Disalurkan</p>
                                <div class="space-y-1.5">
                                    @foreach ($quickItems as $it)
                                        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between text-xs">
                                            <span class="font-semibold text-slate-800">{{ $it['item_name'] }}</span>
                                            <span class="font-black text-slate-900">{{ number_format($it['quantity'], 0) }} {{ $it['unit'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Dana Bantuan -->
                        @if (!empty($quickFunds))
                            <div>
                                <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pencairan Dana Bantuan</p>
                                <div class="space-y-1.5">
                                    @foreach ($quickFunds as $f)
                                        <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-xs">
                                            <span class="font-semibold text-emerald-900">Metode: {{ ucfirst($f['payment_method']) }}</span>
                                            <span class="font-black text-emerald-800">Rp {{ number_format($f['amount'], 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Foto Bukti Serah Terima & Tanda Tangan -->
                        @if ($quickHandoverProofUrl || $quickRecipientSignatureUrl)
                            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                                @if ($quickHandoverProofUrl)
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Bukti Serah Terima</p>
                                        <a href="{{ $quickHandoverProofUrl }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 hover:opacity-85">
                                            <img src="{{ $quickHandoverProofUrl }}" alt="Bukti Serah Terima" class="w-full h-full object-cover">
                                        </a>
                                    </div>
                                @endif
                                @if ($quickRecipientSignatureUrl)
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tanda Tangan / BAST</p>
                                        <a href="{{ $quickRecipientSignatureUrl }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-slate-200 hover:opacity-85">
                                            <img src="{{ $quickRecipientSignatureUrl }}" alt="Tanda Tangan Penerima" class="w-full h-full object-cover">
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                        <button type="button" wire:click="closeQuickView" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

