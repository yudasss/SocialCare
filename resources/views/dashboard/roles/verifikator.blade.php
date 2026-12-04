<!-- DASHBOARD VERIFIKATOR DONASI -->
@php
    $ver = $roleData['verifikator'] ?? [];
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Verification Hero (Bersih tanpa pengulangan menu Sidebar) -->
    <x-dashboard-hero
        eyebrow="Verifikator Donasi"
        context="Inspeksi Logistik &amp; Mutasi Manual"
        title="Antrean Verifikasi"
        accent="Donasi Uang &amp; Barang"
        subtitle="Pemeriksaan bukti transfer bank manual dan uji fisik penerimaan barang sumbangan. Pembayaran instan via gateway terverifikasi otomatis oleh sistem." />

    <!-- 2. Grid 3 Kartu Metrik Verifikasi -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-stat-card title="Antrean Transfer Manual"
                     :value="$ver['pending_manual_money_count'] ?? 0"
                     subtext="Butuh Pemeriksaan Rekening"
                     :isHero="true"
                     icon="credit-card" />

        <x-stat-card title="Antrean Donasi Barang"
                     :value="$ver['pending_goods_count'] ?? 0"
                     subtext="Butuh Inspeksi Fisik"
                     color="amber"
                     icon="package" />

        <x-stat-card title="Terverifikasi Hari Ini"
                     :value="$ver['verified_today_count'] ?? 0"
                     subtext="Donasi Sah Masuk"
                     color="emerald"
                     icon="check-circle" />
    </div>

    <!-- 3. Dua Kolom Antrean: Transfer Manual & Donasi Barang (Satu tombol aksi per antrean, tidak diulang per baris) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Kolom 1: Antrean Bukti Transfer Bank Manual -->
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-[#fef3c7] text-[#92400e] border border-[#fde68a] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="file-text" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Antrean Transfer Bank Manual</h2>
                            <p class="text-xs text-[#57534e]">{{ count($ver['pending_manual_list'] ?? []) }} bukti transfer menunggu cek mutasi</p>
                        </div>
                    </div>
                    <a href="/admin/donations/money?status=pending"
                       class="inline-flex items-center space-x-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors">
                        <span>Cek Transfer Pending</span>
                        <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                    </a>
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($ver['pending_manual_list'] ?? [] as $donation)
                        <div class="py-3.5 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0f172a] truncate">{{ $donation->donor_name }}</p>
                                <p class="text-[#57534e] truncate mt-0.5">
                                    {{ $donation->program->title ?? 'Donasi Umum' }} &bull;
                                    <span class="text-[#0f172a] font-semibold">{{ $donation->donation_code }}</span>
                                </p>
                                <span class="text-[11px] text-[#57534e]">{{ $donation->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-[#0f172a] text-sm tabular-nums">
                                    Rp {{ number_format($donation->payment->total_amount ?? $donation->payment->nominal_amount ?? 0, 0, ',', '.') }}
                                </div>
                                <x-badge variant="warning" size="sm" class="mt-1">Transfer Manual</x-badge>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                                <x-icon name="check-check" class="w-5 h-5" />
                            </div>
                            <p class="text-xs font-bold text-[#0f172a]">Tidak Ada Antrean Transfer Manual</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Semua transfer manual telah diverifikasi.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Kolom 2: Antrean Donasi Barang Masuk -->
        <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7] flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="boxes" class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#0f172a]">Antrean Pemeriksaan Donasi Barang</h2>
                            <p class="text-xs text-[#57534e]">{{ count($ver['pending_goods_list'] ?? []) }} paket barang menunggu inspeksi fisik</p>
                        </div>
                    </div>
                    <a href="/admin/donations/goods?status=pending"
                       class="inline-flex items-center space-x-1.5 min-h-[36px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] text-[#b83606] hover:bg-[#cf3e09] hover:text-white border border-[#e2d8c7] transition-colors">
                        <span>Cek Barang Pending</span>
                        <x-icon name="arrow-right" class="w-3 h-3" aria-hidden="true" />
                    </a>
                </div>

                <div class="mt-3 divide-y divide-[#ebe4d9]">
                    @forelse ($ver['pending_goods_list'] ?? [] as $goods)
                        <div class="py-3.5 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0f172a] truncate">{{ $goods->donor_name }}</p>
                                <p class="text-[#57534e] truncate mt-0.5">
                                    {{ $goods->items->count() }} Jenis Item &bull;
                                    <span class="text-[#0f172a] font-semibold">{{ $goods->donation_code }}</span>
                                </p>
                                <span class="text-[11px] text-[#57534e]">{{ $goods->created_at->diffForHumans() }}</span>
                            </div>
                            <x-badge variant="orange" size="sm" class="shrink-0">{{ $goods->items->count() }} Item</x-badge>
                        </div>
                    @empty
                        <div class="py-8 text-center">
                            <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                                <x-icon name="package-check" class="w-5 h-5" />
                            </div>
                            <p class="text-xs font-bold text-[#0f172a]">Semua Donasi Barang Terinspeksi</p>
                            <p class="text-xs text-[#57534e] mt-0.5">Tidak ada paket barang masuk yang menunggu pemeriksaan fisik.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
