<div class="space-y-6">
    <!-- Stat Summary Cards (Influency Style) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Hero Card 1: Electric Lime Total Donasi Uang -->
        <div class="rounded-[24px] p-5 bg-[#d6fa18] border border-[#c4e810] text-slate-950 shadow-xs flex flex-col justify-between group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-8 h-8 rounded-xl bg-black/10 flex items-center justify-center text-slate-950">
                    <x-icon name="banknote" class="w-4 h-4" />
                </div>
                <div class="w-8 h-8 rounded-full border border-slate-950/20 bg-black/5 flex items-center justify-center text-slate-950 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="7" y1="17" x2="17" y2="7"></line>
                        <polyline points="7 7 17 7 17 17"></polyline>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-slate-950 tracking-tight leading-tight">
                    Rp {{ number_format($totalMoneyDonated, 0, ',', '.') }}
                </div>
                <p class="text-xs text-slate-800 font-bold mt-1">Total Donasi Uang Terverifikasi</p>
            </div>
        </div>

        <!-- Card 2: Donasi Barang -->
        <div class="rounded-[24px] p-5 bg-white border border-slate-200/80 text-slate-900 shadow-2xs hover:shadow-xs transition-all flex flex-col justify-between group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700">
                    <x-icon name="package" class="w-4 h-4" />
                </div>
                <div class="w-8 h-8 rounded-full border border-slate-200 bg-white flex items-center justify-center text-slate-600 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="7" y1="17" x2="17" y2="7"></line>
                        <polyline points="7 7 17 7 17 17"></polyline>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    {{ $totalGoodsCount }} Paket
                </div>
                <p class="text-xs text-slate-400 font-medium mt-1">Logistik Diterima Gudang</p>
            </div>
        </div>

        <!-- Card 3: Donasi Terverifikasi -->
        <div class="rounded-[24px] p-5 bg-white border border-slate-200/80 text-slate-900 shadow-2xs hover:shadow-xs transition-all flex flex-col justify-between group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700">
                    <x-icon name="check-circle" class="w-4 h-4" />
                </div>
                <div class="w-8 h-8 rounded-full border border-slate-200 bg-white flex items-center justify-center text-slate-600 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="7" y1="17" x2="17" y2="7"></line>
                        <polyline points="7 7 17 7 17 17"></polyline>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    {{ $totalVerified }}
                </div>
                <p class="text-xs text-slate-400 font-medium mt-1">Donasi Sukses & Diaudit</p>
            </div>
        </div>

        <!-- Card 4: Menunggu Verifikasi -->
        <div class="rounded-[24px] p-5 bg-white border border-slate-200/80 text-slate-900 shadow-2xs hover:shadow-xs transition-all flex flex-col justify-between group">
            <div class="flex items-center justify-between mb-4">
                <div class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700">
                    <x-icon name="clock" class="w-4 h-4" />
                </div>
                <div class="w-8 h-8 rounded-full border border-slate-200 bg-white flex items-center justify-center text-slate-600 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="7" y1="17" x2="17" y2="7"></line>
                        <polyline points="7 7 17 7 17 17"></polyline>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    {{ $totalPending }}
                </div>
                <p class="text-xs text-slate-400 font-medium mt-1">Sedang Diaudit Petugas</p>
            </div>
        </div>
    </div>

    <!-- Table Container Card -->
    <div class="bg-white rounded-[28px] border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Filter & Search Bar -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-1 flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <!-- Search -->
                <div class="relative flex-1 max-w-md">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari kode donasi atau nama program..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-2xl text-xs sm:text-sm bg-slate-50 border border-slate-200 focus:outline-none focus:bg-white focus:ring-2 focus:ring-slate-900 transition-all">
                </div>

                <!-- Type Filter -->
                <select wire:model.live="typeFilter"
                        class="px-3.5 py-2.5 rounded-2xl text-xs sm:text-sm bg-slate-50 border border-slate-200 focus:outline-none focus:bg-white focus:ring-2 focus:ring-slate-900 font-medium transition-all">
                    <option value="">Semua Jenis Donasi</option>
                    <option value="money">Donasi Uang</option>
                    <option value="goods">Donasi Barang</option>
                </select>

                <!-- Status Filter -->
                <select wire:model.live="statusFilter"
                        class="px-3.5 py-2.5 rounded-2xl text-xs sm:text-sm bg-slate-50 border border-slate-200 focus:outline-none focus:bg-white focus:ring-2 focus:ring-slate-900 font-medium transition-all">
                    <option value="">Semua Status</option>
                    <option value="verified">Terverifikasi</option>
                    <option value="pending">Menunggu Verifikasi</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>

            <!-- CTA Buka Program -->
            <a href="/programs"
               class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-full text-xs font-black text-slate-950 bg-[#d6fa18] hover:bg-[#c6ea10] border border-[#c4e810] shadow-xs hover:shadow-sm transition-all shrink-0">
                <x-icon name="heart" class="w-4 h-4" />
                <span>Berdonasi Lagi</span>
            </a>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">Kode Donasi</th>
                        <th class="py-3.5 px-4">Program Tujuan</th>
                        <th class="py-3.5 px-4">Jenis & Nilai Donasi</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Tanggal Donasi</th>
                        <th class="py-3.5 px-4 text-right">Tanda Terima</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($donations as $donation)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-bold text-slate-900">{{ $donation->donation_code }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="max-w-xs">
                                    <p class="font-bold text-slate-800 truncate">{{ $donation->donationProgram->title ?? 'Program Umum' }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $donation->organization->name ?? 'SocialCare' }}</p>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($donation->type === 'money')
                                    <div class="font-bold text-emerald-700">
                                        Rp {{ number_format($donation->payment?->total_amount ?? 0, 0, ',', '.') }}
                                    </div>
                                    <p class="text-[11px] text-slate-400">{{ strtoupper($donation->payment?->payment_method ?? 'Transfer') }}</p>
                                @else
                                    <div class="font-bold text-blue-700">
                                        {{ $donation->items->count() }} Jenis Barang
                                    </div>
                                    <p class="text-[11px] text-slate-400">Pengiriman {{ $donation->delivery_method ?? 'Logistik' }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($donation->status === 'verified')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <x-icon name="check-circle" class="w-3 h-3" />
                                        <span>Terverifikasi</span>
                                    </span>
                                @elseif ($donation->status === 'pending')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                                        <x-icon name="clock" class="w-3 h-3" />
                                        <span>Menunggu Review</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <x-icon name="x-circle" class="w-3 h-3" />
                                        <span>Ditolak</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-xs whitespace-nowrap">
                                {{ $donation->created_at ? $donation->created_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <button type="button"
                                        wire:click="viewReceipt({{ $donation->id }})"
                                        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-brand-600 bg-brand-50 hover:bg-brand-100 transition-colors cursor-pointer">
                                    <x-icon name="receipt" class="w-3.5 h-3.5" />
                                    <span>Tanda Terima</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <x-icon name="heart" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                                <p class="text-sm font-semibold text-slate-600">Belum Ada Riwayat Donasi</p>
                                <p class="text-xs text-slate-400 mt-1">Donasi yang Anda salurkan akan tercatat transparan di halaman ini.</p>
                                <a href="/programs" class="inline-block mt-3 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 transition-colors">
                                    Mulai Berdonasi Sekarang
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @if ($donations->hasPages())
            <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-xs text-slate-500">
                    Menampilkan {{ $donations->firstItem() }} - {{ $donations->lastItem() }} dari {{ $donations->total() }} donasi
                </div>
                <div>
                    {{ $donations->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Tanda Terima / Bukti Donasi Resmi -->
    @if ($showReceiptModal && $selectedDonation)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-slate-100" @click.away="$wire.set('showReceiptModal', false)">
                <!-- Receipt Header -->
                <div class="text-center pb-5 border-b border-slate-100 relative">
                    <button type="button" wire:click="$set('showReceiptModal', false)" class="absolute right-0 top-0 text-slate-400 hover:text-slate-700">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                    <div class="w-12 h-12 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-2 font-bold shadow-xs">
                        <x-icon name="check-circle" class="w-6 h-6" />
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Tanda Terima Donasi Sah</h3>
                    <p class="text-xs text-slate-400">SocialCare Enterprise Donation Management Platform</p>
                </div>

                <!-- Receipt Body -->
                <div class="mt-5 space-y-3.5 text-xs">
                    <div class="flex items-center justify-between py-2 border-b border-dashed border-slate-200">
                        <span class="text-slate-500">Kode Bukti Donasi</span>
                        <span class="font-mono font-bold text-slate-900">{{ $selectedDonation->donation_code }}</span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-dashed border-slate-200">
                        <span class="text-slate-500">Nama Donatur</span>
                        <span class="font-semibold text-slate-900">{{ $selectedDonation->donor_name }}</span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-dashed border-slate-200">
                        <span class="text-slate-500">Program Penyaluran</span>
                        <span class="font-semibold text-slate-900 text-right">{{ $selectedDonation->donationProgram->title ?? 'Program Umum' }}</span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-dashed border-slate-200">
                        <span class="text-slate-500">Lembaga Penyelenggara</span>
                        <span class="font-semibold text-slate-900">{{ $selectedDonation->organization->name ?? 'SocialCare' }}</span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-dashed border-slate-200">
                        <span class="text-slate-500">Status Audit</span>
                        @if ($selectedDonation->status === 'verified')
                            <span class="font-bold text-emerald-600">Terverifikasi Sah (MySQL)</span>
                        @elseif ($selectedDonation->status === 'pending')
                            <span class="font-bold text-amber-600">Menunggu Review Bendahara</span>
                        @else
                            <span class="font-bold text-rose-600">Ditolak</span>
                        @endif
                    </div>

                    @if ($selectedDonation->type === 'money')
                        <div class="bg-slate-50 p-4 rounded-2xl flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-600 uppercase">Jumlah Donasi</span>
                            <span class="text-lg font-black text-emerald-700">
                                Rp {{ number_format($selectedDonation->payment?->total_amount ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    @else
                        <div class="bg-slate-50 p-4 rounded-2xl space-y-2">
                            <span class="text-xs font-bold text-slate-600 uppercase block">Rincian Barang</span>
                            @foreach ($selectedDonation->items as $item)
                                <div class="flex items-center justify-between text-xs text-slate-700">
                                    <span>{{ $item->item_name }} ({{ $item->itemCategory->name ?? 'Umum' }})</span>
                                    <span class="font-bold">{{ $item->quantity }} {{ $item->unit }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Receipt Actions -->
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button"
                            onclick="window.print()"
                            class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                        <x-icon name="printer" class="w-4 h-4" />
                        <span>Cetak Bukti</span>
                    </button>
                    <button type="button"
                            wire:click="$set('showReceiptModal', false)"
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

