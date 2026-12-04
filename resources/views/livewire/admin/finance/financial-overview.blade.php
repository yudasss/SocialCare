<div class="space-y-6">
    <!-- Flash Notification Messages -->
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-xs font-bold shadow-xs">
            <div class="flex items-center space-x-2">
                <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-xs font-bold shadow-xs">
            <div class="flex items-center space-x-2">
                <x-icon name="alert-triangle" class="w-4 h-4 text-rose-600 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- Top Action & Organization Filter Bar -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
                    Akuntabilitas &amp; Transparansi Keuangan
                </span>
                <span class="text-slate-400 text-xs font-mono">Buku Besar Kas</span>
            </div>
            <h2 class="text-xl font-black text-slate-900 mt-1">
                Ringkasan Keuangan, Arus Kas &amp; Alokasi Dana
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Pantau likuiditas kas, pergerakan debit/kredit donasi, dan komitmen alokasi program bantuan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if ($isSuperAdmin && $organizations->isNotEmpty())
                <div class="min-w-[200px]">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Lembaga / Tenant</label>
                    <select wire:model.live="selectedOrgId"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex items-center space-x-2 pt-2 md:pt-4">
                <a href="{{ route('admin.finances.export.cashflow', ['organization_id' => $targetOrgId, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                   class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 transition-colors shadow-xs">
                    <x-icon name="download" class="w-4 h-4 text-slate-500" />
                    <span>Ekspor CSV Arus Kas</span>
                </a>

                @if (auth()->check() && (auth()->user()->can('finance.create') || auth()->user()->can('finance.approve') || auth()->user()->isSuperAdmin()))
                    <button type="button"
                            wire:click="openAllocationModal"
                            class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                        <x-icon name="plus-circle" class="w-4 h-4" />
                        <span>Alokasikan Dana Program</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- 4 Executive KPI Financial Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Saldo Kas Berjalan -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-3xl p-5 text-white shadow-md shadow-emerald-600/10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-3 -bottom-3 text-white/10 pointer-events-none">
                <x-icon name="wallet" class="w-24 h-24" />
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Saldo Kas Kumulatif</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/20 text-white backdrop-blur-xs">Berjalan</span>
                </div>
                <h3 class="text-2xl font-black text-white mt-2 truncate" title="Rp {{ number_format((float) $summary['current_balance'], 0, ',', '.') }}">
                    Rp {{ number_format((float) $summary['current_balance'], 0, ',', '.') }}
                </h3>
            </div>
            <p class="text-[11px] text-emerald-100/90 mt-3 font-medium">
                Posisi kas riil organisasi saat ini
            </p>
        </div>

        <!-- Card 2: Total Kas Masuk (Inflow / Kredit) -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kas Masuk (Inflow)</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="trending-up" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-slate-900 truncate" title="Rp {{ number_format((float) $summary['total_credit'], 0, ',', '.') }}">
                    Rp {{ number_format((float) $summary['total_credit'], 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    Donasi terverifikasi &amp; reversi kredit
                </p>
            </div>
        </div>

        <!-- Card 3: Total Kas Keluar (Outflow / Debit) -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kas Keluar (Outflow)</span>
                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <x-icon name="trending-down" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-slate-900 truncate" title="Rp {{ number_format((float) $summary['total_debit'], 0, ',', '.') }}">
                    Rp {{ number_format((float) $summary['total_debit'], 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    Penyaluran bantuan &amp; beban operasional
                </p>
            </div>
        </div>

        <!-- Card 4: Total Alokasi Dana Program -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Komitmen Alokasi Dana</span>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="pie-chart" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-amber-800 truncate" title="Rp {{ number_format((float) $summary['total_allocations'], 0, ',', '.') }}">
                    Rp {{ number_format((float) $summary['total_allocations'], 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    Dana program dialokasikan untuk pelaksanaan
                </p>
            </div>
        </div>
    </div>

    <!-- Tab Bar Navigasi Modul Keuangan -->
    <div class="bg-white rounded-3xl p-2 border border-slate-200/80 shadow-xs flex flex-wrap items-center gap-1">
        <button type="button"
                wire:click="switchTab('summary')"
                class="px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center space-x-2
                {{ $activeTab === 'summary' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <x-icon name="bar-chart-2" class="w-4 h-4" />
            <span>Ringkasan &amp; Analitik Arus Kas</span>
        </button>

        <button type="button"
                wire:click="switchTab('cash_flow')"
                class="px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center space-x-2
                {{ $activeTab === 'cash_flow' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <x-icon name="list" class="w-4 h-4" />
            <span>Buku Besar Arus Kas ({{ $transactions->total() }})</span>
        </button>

        <button type="button"
                wire:click="switchTab('allocations')"
                class="px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center space-x-2
                {{ $activeTab === 'allocations' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <x-icon name="layers" class="w-4 h-4" />
            <span>Alokasi Dana Program ({{ $allocations->total() }})</span>
        </button>

        <button type="button"
                wire:click="switchTab('categories')"
                class="px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center space-x-2
                {{ $activeTab === 'categories' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <x-icon name="tag" class="w-4 h-4" />
            <span>Pos Beban &amp; Kategori Anggaran</span>
        </button>

        <button type="button"
                wire:click="switchTab('reconciliation')"
                class="px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer flex items-center space-x-2
                {{ $activeTab === 'reconciliation' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
            <x-icon name="check-circle" class="w-4 h-4" />
            <span>Rekonsiliasi Gateway</span>
        </button>
    </div>

    <!-- TAB 1: RINGKASAN & GRAFIK TREN (CHART.JS) -->
    @if ($activeTab === 'summary')
        <div class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Grafik Tren Arus Kas 6 Bulan (Bar Inflow vs Outflow) -->
                <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4"
                     x-data='cashFlowChart({
                        labels: @json($monthlyTrend["labels"]),
                        inflow: @json($monthlyTrend["inflow"]),
                        outflow: @json($monthlyTrend["outflow"])
                     })'
                     x-init="initChart()">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center space-x-2">
                            <x-icon name="trending-up" class="w-4 h-4 text-brand-600" />
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Tren Arus Kas 6 Bulan Terakhir</h3>
                        </div>
                        <span class="text-xs font-mono text-slate-400">Masuk (Kredit) vs Keluar (Debit)</span>
                    </div>

                    <div class="h-64 relative">
                        <canvas x-ref="cashFlowCanvas"></canvas>
                    </div>

                    <div class="flex items-center justify-center space-x-6 text-xs pt-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <span class="text-slate-600 font-semibold">Kas Masuk (Inflow)</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                            <span class="text-slate-600 font-semibold">Kas Keluar (Outflow)</span>
                        </div>
                    </div>
                </div>

                <!-- Kartu Arus Kas Bersih & Ringkasan Anggaran -->
                <div class="space-y-6">
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                            <x-icon name="shield-check" class="w-4 h-4 text-brand-600" />
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Arus Kas Bersih (Net)</h3>
                        </div>

                        <div class="p-4 rounded-2xl {{ $netCashFlow >= 0 ? 'bg-emerald-50 border border-emerald-200 text-emerald-900' : 'bg-rose-50 border border-rose-200 text-rose-900' }}">
                            <span class="text-[10px] font-bold uppercase tracking-wider block">Surplus / Defisit Berjalan</span>
                            <p class="text-2xl font-black mt-1">
                                {{ $netCashFlow >= 0 ? '+' : '' }} Rp {{ number_format($netCashFlow, 0, ',', '.') }}
                            </p>
                            <span class="text-[11px] block mt-1 font-medium">
                                {{ $netCashFlow >= 0 ? 'Surplus kas: Inflow melampaui seluruh biaya dan distribusi.' : 'Defisit kas: Outflow melampaui kas masuk.' }}
                            </span>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Beban Operasional Disetujui</span>
                                <span class="font-bold text-slate-800">Rp {{ number_format((float) $summary['total_expenses'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Total Komitmen Alokasi</span>
                                <span class="font-bold text-slate-800">Rp {{ number_format((float) $summary['total_allocations'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-slate-500">Kategori Beban Tercatat</span>
                                <span class="font-bold text-slate-800">{{ count($summary['category_breakdown']) }} Kategori</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 2: BUKU BESAR ARUS KAS (CASH FLOW LEDGER) -->
    @if ($activeTab === 'cash_flow')
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Filter Bar Buku Kas -->
            <div class="p-6 border-b border-slate-100 space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex-1 max-w-md relative">
                        <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                        <input type="text"
                               wire:model.live.debounce.300ms="searchTx"
                               placeholder="Cari kode transaksi TXN, deskripsi..."
                               class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Filter Tipe Transaksi -->
                        <select wire:model.live="typeFilter"
                                class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="">Semua Tipe Transaksi</option>
                            <option value="credit_donation">Donasi Masuk (Kredit)</option>
                            <option value="debit_distribution">Penyaluran Bantuan (Debit)</option>
                            <option value="debit_expense">Beban Operasional (Debit)</option>
                            <option value="reversal">Koreksi / Reversal</option>
                        </select>

                        <!-- Filter Program Donasi -->
                        @if ($programs->isNotEmpty())
                            <select wire:model.live="programFilter"
                                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500 max-w-[200px] truncate">
                                <option value="">Semua Program</option>
                                @foreach ($programs as $prog)
                                    <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                                @endforeach
                            </select>
                        @endif

                        <!-- Filter Tanggal -->
                        <input type="date"
                               wire:model.live="dateFrom"
                               class="px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500"
                               title="Dari Tanggal">
                        <span class="text-slate-400 text-xs">-</span>
                        <input type="date"
                               wire:model.live="dateTo"
                               class="px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500"
                               title="Sampai Tanggal">

                        @if ($typeFilter || $programFilter || $dateFrom || $dateTo || $searchTx)
                            <button type="button"
                                    wire:click="resetFilters"
                                    class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors">
                                Reset
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tabel Transaksi Buku Kas -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                            <th class="py-3 px-4">Tanggal &amp; Waktu</th>
                            <th class="py-3 px-4">Kode Transaksi</th>
                            <th class="py-3 px-4">Tipe Mutasi</th>
                            <th class="py-3 px-4">Program Donasi</th>
                            <th class="py-3 px-4">Uraian / Deskripsi</th>
                            <th class="py-3 px-4 text-right">Nominal (Rp)</th>
                            <th class="py-3 px-4 text-right">Saldo Berjalan (Rp)</th>
                            <th class="py-3 px-4">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($transactions as $tx)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap">
                                    {{ $tx->transaction_date ? $tx->transaction_date->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-800">
                                    {{ $tx->transaction_code }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($tx->type === 'credit_donation')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            + Donasi Masuk
                                        </span>
                                    @elseif ($tx->type === 'debit_distribution')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                            - Penyaluran Bantuan
                                        </span>
                                    @elseif ($tx->type === 'debit_expense')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                            - Beban Operasional
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                            Koreksi Reversal
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-700">
                                    @if ($tx->program)
                                        <span class="font-semibold text-slate-900 block truncate max-w-[180px]" title="{{ $tx->program->title }}">
                                            {{ $tx->program->title }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">Umum / Yayasan</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-600 max-w-xs truncate" title="{{ $tx->description }}">
                                    {{ $tx->description }}
                                </td>
                                <td class="py-3 px-4 text-right font-black whitespace-nowrap
                                    @if (in_array($tx->type, ['credit_donation', 'reversal'])) text-emerald-700 @else text-rose-700 @endif">
                                    {{ in_array($tx->type, ['credit_donation', 'reversal']) ? '+' : '-' }} Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    Rp {{ number_format((float) $tx->balance_after, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-slate-500 text-[11px] whitespace-nowrap">
                                    {{ $tx->creator?->name ?? 'Sistem' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <x-icon name="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                                    <p class="font-bold text-sm text-slate-600">Belum ada transaksi buku kas</p>
                                    <p class="text-xs text-slate-400 mt-1">Transaksi mutasi kas masuk dan keluar akan tercatat secara otomatis di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            @if ($transactions->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 3: ALOKASI DANA PROGRAM (FUND ALLOCATIONS) -->
    @if ($activeTab === 'allocations')
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Filter Bar Alokasi -->
            <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex-1 max-w-md relative">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                    <input type="text"
                           wire:model.live.debounce.300ms="searchAllocation"
                           placeholder="Cari kode alokasi ALC, tujuan penggunaan..."
                           class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <div class="flex items-center space-x-3">
                    @if ($programs->isNotEmpty())
                        <select wire:model.live="allocationProgramFilter"
                                class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500 max-w-[220px] truncate">
                            <option value="">Semua Program Donasi</option>
                            @foreach ($programs as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if (auth()->check() && (auth()->user()->can('finance.create') || auth()->user()->can('finance.approve') || auth()->user()->isSuperAdmin()))
                        <button type="button"
                                wire:click="openAllocationModal"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 transition-all cursor-pointer shadow-xs">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Buat Alokasi Baru</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Tabel Alokasi Dana -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                            <th class="py-3 px-4">Tanggal Alokasi</th>
                            <th class="py-3 px-4">Kode Alokasi</th>
                            <th class="py-3 px-4">Program Donasi Sumber</th>
                            <th class="py-3 px-4 text-right">Dana Terkumpul</th>
                            <th class="py-3 px-4 text-right">Nominal Alokasi (Rp)</th>
                            <th class="py-3 px-4">Tujuan / Peruntukan</th>
                            <th class="py-3 px-4">Disetujui Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($allocations as $alloc)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap">
                                    {{ $alloc->allocation_date ? $alloc->allocation_date->translatedFormat('d F Y') : '-' }}
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-brand-700">
                                    {{ $alloc->allocation_code }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    {{ $alloc->program?->title ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-slate-600">
                                    Rp {{ number_format((float) ($alloc->program?->collected_amount ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-black text-amber-700 text-sm whitespace-nowrap">
                                    Rp {{ number_format((float) $alloc->allocated_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-slate-700 font-medium">
                                    {{ $alloc->purpose }}
                                </td>
                                <td class="py-3 px-4 text-slate-600 text-[11px] whitespace-nowrap">
                                    {{ $alloc->approver?->name ?? 'Admin Keuangan' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <x-icon name="layers" class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                                    <p class="font-bold text-sm text-slate-600">Belum ada alokasi dana program</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Buat Alokasi Baru" untuk mencatat peruntukan dana dari program donasi.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($allocations->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $allocations->links() }}
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 4: POS BEBAN & KATEGORI ANGGARAN -->
    @if ($activeTab === 'categories')
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                <x-icon name="tag" class="w-4 h-4 text-brand-600" />
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Breakdown Pos Pengeluaran per Kategori</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                            <th class="py-3 px-4">Nama Pos Beban</th>
                            <th class="py-3 px-4">Kode Kategori</th>
                            <th class="py-3 px-4 text-right">Total Realisasi Pengeluaran (Rp)</th>
                            <th class="py-3 px-4 text-right">Persentase dari Total Beban</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php
                            $totalExp = (float) $summary['total_expenses'];
                        @endphp
                        @forelse ($summary['category_breakdown'] as $cat)
                            @php
                                $percent = $totalExp > 0 ? (($cat['total_expense'] / $totalExp) * 100) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $cat['name'] }}</td>
                                <td class="py-3 px-4 font-mono font-semibold text-slate-600">{{ $cat['code'] }}</td>
                                <td class="py-3 px-4 text-right font-black text-slate-900">
                                    Rp {{ number_format((float) $cat['total_expense'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-brand-700">
                                    {{ number_format($percent, 1) }}%
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">
                                    Belum ada kategori beban pengeluaran tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- TAB 5: REKONSILIASI PAYMENT GATEWAY & BUKU KAS -->
    @if ($activeTab === 'reconciliation')
        <div class="space-y-6">
            <!-- Filter Periode & Trigger Rekonsiliasi -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-mono font-bold text-indigo-600 uppercase tracking-wider">Settlement & Audit Matcher</span>
                        <h3 class="text-base font-black text-slate-900">Pencocokan Transaksi Gateway & Buku Besar Kas</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Membandingkan total donasi lunas pada Payment Gateway (QRIS, VA, E-Wallet) dengan mutasi kredit buku kas.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Periode Awal</label>
                        <input type="date" wire:model="reconPeriodStart" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Periode Akhir</label>
                        <input type="date" wire:model="reconPeriodEnd" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div class="flex items-end">
                        <button type="button" wire:click="calculateReconciliationPreview" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-600/20 transition-all flex items-center justify-center space-x-2">
                            <x-icon name="refresh-cw" class="w-4 h-4" />
                            <span>Kalkulasi Rekonsiliasi</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kartu Hasil Preview Rekonsiliasi -->
            @if ($reconPreview)
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Gateway Settle (Gross)</span>
                        <div class="mt-2 text-xl font-black text-slate-900">
                            Rp {{ number_format($reconPreview['total_gateway_amount'], 0, ',', '.') }}
                        </div>
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ $reconPreview['total_gateway_transactions'] }} transaksi gateway</span>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Mutasi Kas Kredit (Ledger)</span>
                        <div class="mt-2 text-xl font-black text-indigo-700">
                            Rp {{ number_format($reconPreview['total_ledger_amount'], 0, ',', '.') }}
                        </div>
                        <span class="text-[10px] text-indigo-600 mt-1 block">Tercatat di Buku Kas</span>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Biaya Layanan Gateway</span>
                        <div class="mt-2 text-xl font-black text-amber-600">
                            Rp {{ number_format($reconPreview['total_gateway_fee'], 0, ',', '.') }}
                        </div>
                        <span class="text-[10px] text-slate-400 mt-1 block">Fee MDR / Transaksi</span>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs {{ $reconPreview['status'] === 'matched' ? 'border-emerald-300 bg-emerald-50/30' : 'border-rose-300 bg-rose-50/30' }}">
                        <span class="text-[11px] font-bold uppercase tracking-wider {{ $reconPreview['status'] === 'matched' ? 'text-emerald-700' : 'text-rose-700' }}">Status Selisih</span>
                        <div class="mt-2 text-xl font-black {{ $reconPreview['status'] === 'matched' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $reconPreview['status'] === 'matched' ? 'Rp 0 (100% Cocok)' : 'Rp ' . number_format($reconPreview['discrepancy_amount'], 0, ',', '.') }}
                        </div>
                        <span class="text-[10px] font-bold mt-1 block {{ $reconPreview['status'] === 'matched' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $reconPreview['status'] === 'matched' ? 'Status: MATCHED' : 'Status: DISCREPANCY DETECTED' }}
                        </span>
                    </div>
                </div>

                <!-- Form Finalisasi Berita Acara Rekonsiliasi -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Finalisasi Berita Acara Rekonsiliasi Resmi</h4>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Catatan Auditor / Bendahara (Opsional)</label>
                        <textarea wire:model="reconNotes" rows="2" placeholder="Catatan hasil verifikasi saldo mutasi gateway vs buku kas..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="button" wire:click="commitReconciliation" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/20 transition-all">
                            Simpan &amp; Bukukan Berita Acara Rekonsiliasi &rarr;
                        </button>
                    </div>
                </div>
            @endif

            <!-- Riwayat Berita Acara Rekonsiliasi -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Riwayat Berita Acara Rekonsiliasi</h4>
                    <span class="text-xs text-slate-400">Total: {{ $reconciliations->total() }} Berita Acara</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-bold">
                            <tr>
                                <th class="px-5 py-3">Kode Berita Acara</th>
                                <th class="px-5 py-3">Periode</th>
                                <th class="px-5 py-3 text-right">Gateway Gross</th>
                                <th class="px-5 py-3 text-right">Buku Kas (Ledger)</th>
                                <th class="px-5 py-3 text-right">Selisih</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Rekonsiliator</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @forelse ($reconciliations as $recon)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3.5 font-mono font-bold text-indigo-600">{{ $recon->reconciliation_code }}</td>
                                    <td class="px-5 py-3.5">{{ $recon->period_start->format('d/m/Y') }} - {{ $recon->period_end->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3.5 text-right font-bold text-slate-900">Rp {{ number_format((float) $recon->total_gateway_amount, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 text-right font-bold text-indigo-700">Rp {{ number_format((float) $recon->total_ledger_amount, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 text-right font-bold {{ (float) $recon->discrepancy_amount == 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        Rp {{ number_format((float) $recon->discrepancy_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $recon->status === 'matched' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ strtoupper($recon->status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-500">{{ $recon->reconciler?->name }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                                        Belum ada riwayat berita acara rekonsiliasi yang difinalisasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL BUAT ALOKASI DANA PROGRAM BARU -->
    @if ($showAllocationModal)
        <div class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="relative max-w-lg w-full bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-2xl p-6 space-y-4"
                 @click.away="$wire.closeAllocationModal()">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="layers" class="w-5 h-5 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Alokasikan Dana Program Donasi</h3>
                    </div>
                    <button type="button" wire:click="closeAllocationModal" class="text-slate-400 hover:text-slate-700">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="saveAllocation" class="space-y-4">
                    <!-- Pilih Program Donasi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Program Donasi Sumber <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model.live="allocation_program_id"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="">-- Pilih Program Donasi --</option>
                            @foreach ($programs as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->title }} (Terkumpul: Rp {{ number_format((float) $prog->collected_amount, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                        @error('allocation_program_id') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Info Sisa Dana Tersedia Program -->
                    @if ($allocation_program_id)
                        <div class="p-3 rounded-2xl bg-indigo-50/70 border border-indigo-200/60 text-xs">
                            <span class="text-[10px] font-bold text-indigo-800 uppercase tracking-wider block">Sisa Dana Program Dapat Dialokasikan</span>
                            <span class="text-base font-black text-indigo-700 block mt-0.5">
                                Rp {{ number_format($availableProgramFunds, 0, ',', '.') }}
                            </span>
                        </div>
                    @endif

                    <!-- Nominal Alokasi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nominal yang Dialokasikan (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               step="1000"
                               wire:model="allocation_amount"
                               placeholder="Contoh: 5000000"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @error('allocation_amount') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Tanggal Alokasi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Tanggal Alokasi <span class="text-rose-500">*</span>
                        </label>
                        <input type="date"
                               wire:model="allocation_date"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @error('allocation_date') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Tujuan Alokasi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Tujuan Peruntukan / Penggunaan <span class="text-rose-500">*</span>
                        </label>
                        <textarea rows="2"
                                  wire:model="allocation_purpose"
                                  placeholder="Contoh: Pengadaan 300 paket sembako untuk penyaluran Mustahik di wilayah X..."
                                  class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                        @error('allocation_purpose') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                        <button type="button"
                                wire:click="closeAllocationModal"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                            <span wire:loading.remove>Simpan Alokasi</span>
                            <span wire:loading>Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function cashFlowChart(config) {
    return {
        chart: null,
        initChart() {
            this.$nextTick(() => {
                const canvas = this.$refs.cashFlowCanvas;
                if (!canvas) return;

                // Pastikan Chart.js tersedia dari bundling Vite
                if (typeof Chart !== 'undefined') {
                    const ctx = canvas.getContext('2d');
                    this.chart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: config.labels,
                            datasets: [
                                {
                                    label: 'Kas Masuk (Inflow)',
                                    data: config.inflow,
                                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                                    borderColor: '#10b981',
                                    borderRadius: 6,
                                    borderWidth: 1,
                                },
                                {
                                    label: 'Kas Keluar (Outflow)',
                                    data: config.outflow,
                                    backgroundColor: 'rgba(244, 63, 94, 0.85)',
                                    borderColor: '#f43f5e',
                                    borderRadius: 6,
                                    borderWidth: 1,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const val = context.parsed.y || 0;
                                            return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(val);
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function(value) {
                                            if (value >= 1000000) {
                                                return 'Rp ' + (value / 1000000) + ' Jt';
                                            }
                                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                                        },
                                        font: { size: 10 }
                                    },
                                    grid: {
                                        color: 'rgba(226, 232, 240, 0.6)'
                                    }
                                },
                                x: {
                                    ticks: { font: { size: 10 } },
                                    grid: { display: false }
                                }
                            }
                        }
                    });
                }
            });
        }
    }
}
</script>

