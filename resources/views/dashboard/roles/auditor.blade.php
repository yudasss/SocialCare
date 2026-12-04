<!-- DASHBOARD AUDITOR INDEPENDEN (STRICTLY READ-ONLY) -->
@php
    $aud = $roleData['auditor'] ?? [];
@endphp

<div class="space-y-6">
    <!-- 1. Editorial Read-Only Audit Hero (Aksi unik: Cetak Lembar Laporan Resmi) -->
    <x-dashboard-hero
        eyebrow="Auditor Independen"
        context="Akses Baca Saja (Read-Only)"
        title="Portal Kepatuhan &amp;"
        accent="Transparansi Akuntabilitas"
        subtitle="Penelaahan independen atas transaksi keuangan, bukti serah terima bantuan (BAST), inventaris logistik, dan jejak audit append-only. Seluruh aksi perubahan data dinonaktifkan.">
        <x-slot:actions>
            <a href="/admin/reports/print"
               class="inline-flex items-center space-x-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs font-bold bg-[#cf3e09] hover:bg-[#b83606] text-white transition-colors shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#cf3e09]">
                <x-icon name="printer" class="w-4 h-4" aria-hidden="true" />
                <span>Cetak Laporan Audit</span>
            </a>
        </x-slot:actions>
    </x-dashboard-hero>

    <!-- 2. Grid 4 Kartu Metrik Audit Transparansi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card title="Log Audit Trail"
                     :value="$aud['audit_logs_count'] ?? 0"
                     subtext="Catatan Append-Only"
                     :isHero="true"
                     icon="shield" />

        <x-stat-card title="Audit Donasi Masuk"
                     :value="$aud['audit_donations_count'] ?? 0"
                     subtext="Transaksi Tercatat"
                     icon="banknote" />

        <x-stat-card title="Audit Pengeluaran"
                     :value="$aud['audit_expenses_count'] ?? 0"
                     subtext="Catatan Kas Keluar"
                     color="rose"
                     icon="receipt" />

        <x-stat-card title="Penyaluran BAST"
                     :value="$aud['audit_distributions_count'] ?? 0"
                     subtext="Berita Acara Selesai"
                     color="emerald"
                     icon="package-check" />
    </div>

    <!-- 3. Tabel Sampling Jejak Audit Trail Terkini -->
    <div class="bg-white rounded-[24px] p-5 sm:p-6 border border-[#e5dfd4] shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#ebe4d9]">
            <h2 class="text-sm font-bold text-[#0f172a] flex items-center space-x-2">
                <x-icon name="list-ordered" class="w-4 h-4 text-[#cf3e09]" aria-hidden="true" />
                <span>Sampel Aktivitas Sistem (Activity Log Audit Trail)</span>
            </h2>
            <x-badge variant="orange" size="sm">Terproteksi Append-Only</x-badge>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs text-[#0f172a]">
                <thead class="bg-[#fdfbf7] border-b border-[#e5dfd4] text-[#57534e] uppercase tracking-wider font-bold">
                    <tr>
                        <th class="py-3 px-3">Waktu</th>
                        <th class="py-3 px-3">Pengguna</th>
                        <th class="py-3 px-3">Aksi</th>
                        <th class="py-3 px-3">Deskripsi Audit</th>
                        <th class="py-3 px-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebe4d9]">
                    @forelse ($aud['recent_audit_trail'] ?? [] as $log)
                        <tr class="hover:bg-[#fdfbf7] transition-colors">
                            <td class="py-3 px-3 text-[#57534e] whitespace-nowrap tabular-nums">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                            <td class="py-3 px-3 font-bold text-[#0f172a]">{{ $log->user->name ?? 'Sistem' }}</td>
                            <td class="py-3 px-3">
                                <x-badge size="sm" class="capitalize">{{ $log->action }}</x-badge>
                            </td>
                            <td class="py-3 px-3 max-w-md truncate text-[#57534e]">{{ $log->description }}</td>
                            <td class="py-3 px-3 text-[#57534e] font-mono text-[11px]">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-[#57534e]">Belum ada jejak audit log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
