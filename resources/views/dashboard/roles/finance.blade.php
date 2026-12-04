<!-- DASHBOARD FINANCE / BENDAHARA -->
@php
    $fin = $roleData['finance'] ?? [];
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Finance Hero (Aksi unik: Export Arus Kas CSV, tanpa duplikat Sidebar Buku Kas & Pengeluaran) -->
    <x-dashboard-hero
        eyebrow="Finance &amp; Bendahara"
        context="Maker-Checker Control Active"
        title="Pusat Keuangan &amp;"
        accent="Buku Kas Operasional"
        subtitle="Pemantauan arus kas likuid, validasi mutasi kredit dan debit buku besar, serta peninjauan persetujuan pencairan dana sesuai kewenangan bendahara.">
        <x-slot:actions>
            <a href="/admin/finances/export/cash-flow"
               class="inline-flex items-center space-x-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                <x-icon name="download" class="w-4 h-4" aria-hidden="true" />
                <span>Unduh Arus Kas (CSV)</span>
            </a>
        </x-slot:actions>
    </x-dashboard-hero>

    <!-- 2. Grid 4 Kartu Metrik Keuangan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card title="Saldo Kas Berjalan"
                     :value="'Rp ' . number_format($fin['running_balance'] ?? 0, 0, ',', '.')"
                     subtext="Saldo Likuid Tersedia"
                     :isHero="true"
                     icon="wallet" />

        <x-stat-card title="Total Pemasukan"
                     :value="'Rp ' . number_format($fin['total_income'] ?? 0, 0, ',', '.')"
                     subtext="Donasi Terverifikasi"
                     color="emerald"
                     icon="trending-up" />

        <x-stat-card title="Total Pengeluaran"
                     :value="'Rp ' . number_format($fin['total_expense'] ?? 0, 0, ',', '.')"
                     subtext="Bansos &amp; Operasional"
                     color="rose"
                     icon="trending-down" />

        <x-stat-card title="Antrean Pencairan"
                     :value="$fin['pending_disbursements_count'] ?? 0"
                     subtext="Menunggu Persetujuan"
                     color="amber"
                     icon="clock" />
    </div>

    <!-- 3. Antrean Persetujuan Pengeluaran Kas (Maker-Checker Queue) -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-[#fef3c7] text-[#92400e] border border-[#fde68a] flex items-center justify-center shrink-0" aria-hidden="true">
                    <x-icon name="stamp" class="w-4 h-4" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-[#0f172a]">Antrean Persetujuan Pengeluaran Kas (Maker-Checker)</h2>
                    <p class="text-xs text-[#57534e]">Pengajuan dana yang membutuhkan penelaahan bendahara sebelum didebit</p>
                </div>
            </div>
            <x-badge variant="warning" size="sm">{{ count($fin['pending_expenses_list'] ?? []) }} Tertunda</x-badge>
        </div>

        <div class="mt-3 divide-y divide-[#ebe4d9]">
            @forelse ($fin['pending_expenses_list'] ?? [] as $expense)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-black text-[#0f172a] text-sm tabular-nums">Rp {{ number_format($expense->amount, 0, ',', '.') }}</span>
                            <x-badge variant="warning" size="sm">Menunggu Persetujuan</x-badge>
                        </div>
                        <p class="text-[#0f172a] font-medium mt-1">{{ $expense->description }}</p>
                        <p class="text-[11px] text-[#57534e] mt-0.5">
                            Kategori: {{ $expense->category->name ?? 'Operasional' }} &bull;
                            Diajukan oleh: <span class="font-semibold text-[#0f172a]">{{ $expense->creator->name ?? 'Staf' }}</span> &bull;
                            {{ $expense->created_at->diffForHumans() }}
                        </p>
                    </div>

                    <div class="flex items-center space-x-2 shrink-0">
                        <a href="/admin/expenses/{{ $expense->id }}"
                           class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-xs">
                            <x-icon name="check" class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Tinjau &amp; Setujui</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center">
                    <div class="w-11 h-11 rounded-2xl bg-[#ecfdf5] text-[#047857] flex items-center justify-center mx-auto mb-2.5" aria-hidden="true">
                        <x-icon name="check-check" class="w-5 h-5" />
                    </div>
                    <p class="text-xs font-bold text-[#0f172a]">Semua Permintaan Pencairan Telah Ditindaklanjuti</p>
                    <p class="text-xs text-[#57534e] mt-0.5">Tidak ada antrean persetujuan pengeluaran yang tertunda saat ini.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- 4. Rincian Mutasi Buku Besar Kas Terbaru -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                <x-icon name="file-spreadsheet" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Mutasi Kas Terakhir (General Ledger)</span>
            </h2>
            <span class="text-xs font-semibold text-[#57534e]">6 Mutasi Terbaru</span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs text-[#0f172a]">
                <thead class="bg-[#fdfbf7] border-b border-[#e5dfd4] text-[#57534e] uppercase tracking-wider font-bold">
                    <tr>
                        <th class="py-3 px-3">Kode Transaksi</th>
                        <th class="py-3 px-3">Tipe</th>
                        <th class="py-3 px-3">Deskripsi</th>
                        <th class="py-3 px-3 text-right">Nominal (Rp)</th>
                        <th class="py-3 px-3">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebe4d9]">
                    @forelse ($fin['recent_transactions'] ?? [] as $trx)
                        <tr class="hover:bg-[#fdfbf7] transition-colors">
                            <td class="py-3 px-3 font-bold text-[#0f172a] font-mono">{{ $trx->transaction_code }}</td>
                            <td class="py-3 px-3">
                                @if (str_starts_with($trx->type, 'credit'))
                                    <x-badge variant="success" size="sm">Kredit (Masuk)</x-badge>
                                @else
                                    <x-badge variant="danger" size="sm">Debit (Keluar)</x-badge>
                                @endif
                            </td>
                            <td class="py-3 px-3 max-w-xs truncate text-[#57534e]">{{ $trx->description }}</td>
                            <td class="py-3 px-3 text-right font-black tabular-nums {{ str_starts_with($trx->type, 'credit') ? 'text-[#047857]' : 'text-[#b91c1c]' }}">
                                {{ str_starts_with($trx->type, 'credit') ? '+' : '-' }} Rp {{ number_format($trx->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-[#57534e] whitespace-nowrap">{{ $trx->created_at->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-[#57534e]">Belum ada mutasi buku besar tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
