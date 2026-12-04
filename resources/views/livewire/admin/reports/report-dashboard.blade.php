<div class="space-y-6">
    <!-- Header Controls & Nav Tabs -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-6">
        <!-- Tab Navigation Buttons -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        wire:click="setTab('donations')"
                        class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'donations' ? 'bg-brand-600 text-white shadow-md shadow-brand-500/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                    <x-icon name="banknote" class="w-4 h-4" />
                    <span>Laporan Donasi Masuk</span>
                </button>

                <button type="button"
                        wire:click="setTab('distributions')"
                        class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'distributions' ? 'bg-brand-600 text-white shadow-md shadow-brand-500/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                    <x-icon name="truck" class="w-4 h-4" />
                    <span>Penyaluran Bantuan</span>
                </button>

                <button type="button"
                        wire:click="setTab('expenses')"
                        class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'expenses' ? 'bg-brand-600 text-white shadow-md shadow-brand-500/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                    <x-icon name="receipt" class="w-4 h-4" />
                    <span>Pengeluaran Kas</span>
                </button>

                <button type="button"
                        wire:click="setTab('transparency')"
                        class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'transparency' ? 'bg-brand-600 text-white shadow-md shadow-brand-500/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                    <x-icon name="eye" class="w-4 h-4" />
                    <span>Transparansi Publik</span>
                </button>
            </div>

            <!-- Action Buttons: Ekspor CSV & Cetak Lembar Akuntabilitas -->
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $exportRoute = match($activeTab) {
                        'donations' => route('admin.reports.export.donations', array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo, 'donation_program_id' => $donationProgramId, 'organization_id' => $selectedOrgId])),
                        'distributions' => route('admin.reports.export.distributions', array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo, 'donation_program_id' => $donationProgramId, 'organization_id' => $selectedOrgId])),
                        'expenses' => route('admin.reports.export.expenses', array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo, 'donation_program_id' => $donationProgramId, 'organization_id' => $selectedOrgId])),
                        default => route('admin.reports.export.donations', array_filter(['organization_id' => $selectedOrgId])),
                    };
                    $printUrl = route('admin.reports.print', array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo, 'donation_program_id' => $donationProgramId, 'organization_id' => $selectedOrgId]));
                @endphp

                @if (auth()->user()->can('reports.export') || auth()->user()->isSuperAdmin())
                    <a href="{{ $exportRoute }}"
                       title="Unduh Berkas Spreadsheet CSV"
                       class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-colors">
                        <x-icon name="download" class="w-4 h-4 text-emerald-600" />
                        <span>Ekspor CSV</span>
                    </a>
                @endif

                <a href="{{ $printUrl }}" target="_blank"
                   title="Buka Lembar Laporan Akuntabilitas Resmi Ramah Cetak (A4)"
                   class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-colors">
                    <x-icon name="printer" class="w-4 h-4 text-slate-600" />
                    <span>Cetak Lembar Resmi</span>
                </a>
            </div>
        </div>

        <!-- Filter Row -->
        <div class="flex flex-wrap items-center gap-3">
            @if ($isSuperAdmin && $organizations->isNotEmpty())
                <div class="flex items-center space-x-1.5">
                    <span class="text-xs font-bold text-slate-500">Lembaga:</span>
                    <select wire:model.live="selectedOrgId"
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Rentang Tanggal -->
            <div class="flex items-center space-x-1">
                <span class="text-xs font-bold text-slate-500">Periode:</span>
                <input type="date"
                       wire:model.live="dateFrom"
                       class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500"
                       title="Dari Tanggal">
                <span class="text-slate-400 text-xs">-</span>
                <input type="date"
                       wire:model.live="dateTo"
                       class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500"
                       title="Sampai Tanggal">
            </div>

            <!-- Filter Program Donasi -->
            @if ($programs->isNotEmpty())
                <div class="flex items-center space-x-1.5">
                    <select wire:model.live="donationProgramId"
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500 max-w-[220px] truncate">
                        <option value="">Semua Program Donasi</option>
                        @foreach ($programs as $prog)
                            <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($activeTab === 'donations')
                <select wire:model.live="typeFilter"
                        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Jenis Donasi</option>
                    <option value="money">Donasi Uang</option>
                    <option value="goods">Donasi Barang</option>
                </select>

                <select wire:model.live="statusFilter"
                        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Status</option>
                    <option value="verified">Terverifikasi</option>
                    <option value="pending">Menunggu Verifikasi</option>
                    <option value="rejected">Ditolak</option>
                </select>
            @endif

            @if ($activeTab === 'distributions')
                <select wire:model.live="channelFilter"
                        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Kanal Distribusi</option>
                    <option value="direct">Penyerahan Langsung (Door to Door)</option>
                    <option value="pickup">Pengambilan di Posko / Kantor</option>
                    <option value="partner">Distribusi via Lembaga Mitra</option>
                    <option value="expedition">Ekspedisi / Kurir Logistik</option>
                </select>
            @endif

            @if ($dateFrom || $dateTo || $donationProgramId || $typeFilter || $statusFilter || $channelFilter)
                <button type="button"
                        wire:click="resetFilters"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors">
                    Reset Filter
                </button>
            @endif
        </div>
    </div>

    <!-- TAB CONTENT 1: LAPORAN DONASI MASUK -->
    @if ($activeTab === 'donations')
        <div class="space-y-6">
            <!-- 4 Metrik Donasi Masuk -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Transaksi Donasi</span>
                        <div class="w-8 h-8 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                            <x-icon name="heart" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-slate-900">
                            {{ number_format($reportData['summary']['total_donations'] ?? 0) }} Transaksi
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Uang &amp; Logistik Terdaftar</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Uang Terverifikasi</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <x-icon name="banknote" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-emerald-700 truncate" title="Rp {{ number_format($reportData['summary']['verified_money_total'] ?? 0, 0, ',', '.') }}">
                            Rp {{ number_format($reportData['summary']['verified_money_total'] ?? 0, 0, ',', '.') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Dana Masuk ke Rekening</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Donasi Barang Masuk</span>
                        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <x-icon name="package" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-indigo-700">
                            {{ number_format($reportData['summary']['verified_goods_total'] ?? 0) }} Paket
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Logistik Sembako/Barang</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Donatur Berkontribusi</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <x-icon name="users" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-amber-800">
                            {{ number_format($reportData['summary']['unique_donors_count'] ?? 0) }} Donatur
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Partisipasi Aktif</p>
                    </div>
                </div>
            </div>

            <!-- Tabel Rincian Donasi Masuk -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Rincian Transaksi Donasi Masuk</h3>
                    <span class="text-xs text-slate-500 font-semibold">{{ count($reportData['donations'] ?? []) }} Catatan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                <th class="py-3 px-4">Kode Donasi</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Donatur</th>
                                <th class="py-3 px-4">Tipe</th>
                                <th class="py-3 px-4">Program</th>
                                <th class="py-3 px-4 text-right">Nominal / Barang</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($reportData['donations'] ?? [] as $don)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4 font-mono font-bold text-brand-600 whitespace-nowrap">{{ $don['donation_code'] }}</td>
                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ substr($don['created_at'], 0, 10) }}</td>
                                    <td class="py-3 px-4 font-bold text-slate-900">{{ $don['donor_name'] }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if ($don['type'] === 'money')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800">Uang</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-800">Barang</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-slate-700 max-w-xs truncate">{{ $don['program_title'] ?? 'Umum' }}</td>
                                    <td class="py-3 px-4 text-right font-black whitespace-nowrap">
                                        @if ($don['type'] === 'money')
                                            <span class="text-emerald-700">Rp {{ number_format((float) ($don['amount'] ?? 0), 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-indigo-700">{{ $don['items_count'] }} Pos Barang</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        @if ($don['status'] === 'verified')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">&check; Terverifikasi</span>
                                        @elseif ($don['status'] === 'pending')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">&bull; Pending</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">&times; Ditolak</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada catatan donasi pada filter periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB CONTENT 2: LAPORAN PENYALURAN BANTUAN -->
    @if ($activeTab === 'distributions')
        <div class="space-y-6">
            <!-- 4 Metrik Distribusi Bansos -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Distribusi</span>
                        <div class="w-8 h-8 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                            <x-icon name="truck" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-slate-900">
                            {{ number_format($reportData['summary']['total_distributions'] ?? 0) }} Kegiatan
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Penyaluran Lapangan</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Dana Disalurkan</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <x-icon name="banknote" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-emerald-700 truncate" title="Rp {{ number_format($reportData['summary']['total_funds_disbursed'] ?? 0, 0, ',', '.') }}">
                            Rp {{ number_format($reportData['summary']['total_funds_disbursed'] ?? 0, 0, ',', '.') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Bantuan Tunai / Santunan</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Barang Disalurkan</span>
                        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <x-icon name="box" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-indigo-700">
                            {{ number_format($reportData['summary']['total_items_count'] ?? 0) }} Unit
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Paket Sembako/Pangan</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Penerima Terlayani</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <x-icon name="user-check" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-amber-800">
                            {{ number_format($reportData['summary']['beneficiaries_served_count'] ?? 0) }} Mustahik
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Penerima Bantuan Unik</p>
                    </div>
                </div>
            </div>

            <!-- Tabel Penyaluran Bantuan -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Rincian Penyaluran Bantuan Sosial</h3>
                    <span class="text-xs text-slate-500 font-semibold">{{ count($reportData['distributions'] ?? []) }} Catatan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                <th class="py-3 px-4">Kode Distribusi</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Penerima Bantuan</th>
                                <th class="py-3 px-4">Jenis Bantuan</th>
                                <th class="py-3 px-4">Kanal</th>
                                <th class="py-3 px-4">Petugas</th>
                                <th class="py-3 px-4 text-right">Dana Diserahkan</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($reportData['distributions'] ?? [] as $dist)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4 font-mono font-bold text-brand-600 whitespace-nowrap">{{ $dist['distribution_code'] }}</td>
                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $dist['distribution_date'] }}</td>
                                    <td class="py-3 px-4 font-bold text-slate-900">{{ $dist['beneficiary_name'] ?? '-' }}</td>
                                    <td class="py-3 px-4 text-slate-700">{{ $dist['assistance_type'] ?? '-' }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">
                                            {{ strtoupper($dist['channel']) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600">{{ $dist['officer_name'] ?? '-' }}</td>
                                    <td class="py-3 px-4 text-right font-black text-emerald-700 whitespace-nowrap">
                                        Rp {{ number_format((float) ($dist['funds_amount'] ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $dist['status'] === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ ucfirst($dist['status']) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada catatan penyaluran bantuan pada filter periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB CONTENT 3: LAPORAN PENGELUARAN KAS -->
    @if ($activeTab === 'expenses')
        <div class="space-y-6">
            <!-- Metrik Pengeluaran Kas -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Beban Diajukan</span>
                        <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                            <x-icon name="receipt" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-slate-900 truncate" title="Rp {{ number_format($reportData['summary']['total_expense_amount'] ?? 0, 0, ',', '.') }}">
                            Rp {{ number_format($reportData['summary']['total_expense_amount'] ?? 0, 0, ',', '.') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $reportData['summary']['expense_count'] ?? 0 }} Dokumen Beban</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Beban Disetujui (Debit Kas)</span>
                        <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                            <x-icon name="trending-down" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-rose-600 truncate" title="Rp {{ number_format($reportData['summary']['approved_expense_amount'] ?? 0, 0, ',', '.') }}">
                            Rp {{ number_format($reportData['summary']['approved_expense_amount'] ?? 0, 0, ',', '.') }}
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Terbukukan di Mutasi Kas</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pos Kategori Anggaran</span>
                        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <x-icon name="layers" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-xl font-black text-indigo-700">
                            {{ count($reportData['summary']['category_breakdown'] ?? []) }} Pos
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Klasifikasi Biaya Operasional</p>
                    </div>
                </div>
            </div>

            <!-- Tabel Pengeluaran Kas -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Rincian Dokumen Pengeluaran Kas</h3>
                    <span class="text-xs text-slate-500 font-semibold">{{ count($reportData['expenses'] ?? []) }} Catatan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                                <th class="py-3 px-4">Kode Beban</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Pos Kategori</th>
                                <th class="py-3 px-4">Program</th>
                                <th class="py-3 px-4">Vendor / Rekanan</th>
                                <th class="py-3 px-4">Keterangan</th>
                                <th class="py-3 px-4 text-right">Nominal (Rp)</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($reportData['expenses'] ?? [] as $exp)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4 font-mono font-bold text-brand-600 whitespace-nowrap">{{ $exp['expense_code'] }}</td>
                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $exp['expense_date'] }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">
                                            {{ $exp['category_name'] ?? 'Umum' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-700 max-w-xs truncate">{{ $exp['program_title'] ?? 'Operasional Umum' }}</td>
                                    <td class="py-3 px-4 font-bold text-slate-900">{{ $exp['paid_to'] }}</td>
                                    <td class="py-3 px-4 text-slate-600 max-w-xs truncate" title="{{ $exp['description'] }}">{{ $exp['description'] }}</td>
                                    <td class="py-3 px-4 text-right font-black text-rose-600 whitespace-nowrap">
                                        Rp {{ number_format((float) ($exp['amount'] ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $exp['status'] === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ ucfirst($exp['status']) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada catatan pengeluaran pada filter periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB CONTENT 4: TRANSPARANSI PUBLIK & MASKING PRIVASI -->
    @if ($activeTab === 'transparency')
        <div class="space-y-6">
            <!-- Informasi Masking Privasi -->
            <div class="bg-indigo-50 border border-indigo-200/80 rounded-3xl p-5 flex items-start space-x-3.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                    <x-icon name="shield" class="w-4 h-4" />
                </div>
                <div>
                    <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider">Prinsip Privasi &amp; Perlindungan Data Pribadi (PDP)</h4>
                    <p class="text-xs text-indigo-800/80 mt-1 leading-relaxed">
                        Data pada halaman transparansi publik menerapkan penyamaran otomatis (*data masking*) pada nama donatur individu dan mustahik penerima manfaat untuk menjaga privasi dan mematuhi etika filantropi.
                    </p>
                </div>
            </div>

            @if (isset($reportData['organization']))
                <!-- Ringkasan Transparansi Lembaga -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center font-black text-lg">
                                {{ strtoupper(substr($reportData['organization']['name'] ?? 'SC', 0, 2)) }}
                            </div>
                            <div>
                                <h3 class="text-base font-black text-slate-900">{{ $reportData['organization']['name'] }}</h3>
                                <p class="text-xs text-slate-500">{{ $reportData['organization']['city'] ?? 'Indonesia' }} &bull; {{ $reportData['organization']['email'] }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            &check; Transparansi Aktif
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Program</span>
                            <span class="text-xl font-black text-slate-900 mt-1 block">{{ $reportData['statistics']['total_programs'] ?? 0 }} Program</span>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Donasi Masuk</span>
                            <span class="text-xl font-black text-emerald-700 mt-1 block">Rp {{ number_format((float) ($reportData['statistics']['verified_money_collected'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Dana Bantuan Disalurkan</span>
                            <span class="text-xl font-black text-brand-600 mt-1 block">Rp {{ number_format((float) ($reportData['statistics']['total_funds_disbursed'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Mustahik Terbantu</span>
                            <span class="text-xl font-black text-amber-800 mt-1 block">{{ number_format($reportData['statistics']['beneficiaries_served'] ?? 0) }} Jiwa</span>
                        </div>
                    </div>
                </div>
            @elseif (isset($reportData['program']))
                <!-- Transparansi Khusus Program Terpilih -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-600">Transparansi Program Donasi</span>
                            <h3 class="text-lg font-black text-slate-900 mt-0.5">{{ $reportData['program']['title'] }}</h3>
                        </div>
                        <span class="text-xs font-bold text-slate-500 font-mono">
                            Terkumpul: Rp {{ number_format((float) $reportData['program']['collected_amount'], 0, ',', '.') }}
                        </span>
                    </div>

                    <!-- 2 Kolom: Penyaluran Bantuan Terkini & Donatur Terkini -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Kolom Penyaluran -->
                        <div class="space-y-3">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1.5">
                                <x-icon name="truck" class="w-4 h-4 text-brand-600" />
                                <span>Penyaluran Terkini (Nama Disamarkan)</span>
                            </h4>
                            <div class="space-y-2">
                                @forelse ($reportData['recent_distributions'] ?? [] as $rd)
                                    <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 flex items-center justify-between text-xs">
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $rd['beneficiary_name'] }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $rd['distribution_date'] }} &bull; {{ $rd['channel'] }}</p>
                                        </div>
                                        <span class="font-bold text-emerald-700">Rp {{ number_format((float) $rd['funds_amount'], 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada data penyaluran pada program ini.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Kolom Donatur -->
                        <div class="space-y-3">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1.5">
                                <x-icon name="heart" class="w-4 h-4 text-rose-500" />
                                <span>Donatur Terkini (Privasi Terjaga)</span>
                            </h4>
                            <div class="space-y-2">
                                @forelse ($reportData['recent_donors'] ?? [] as $rdo)
                                    <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 flex items-center justify-between text-xs">
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $rdo['donor_name'] }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $rdo['donated_at'] }}</p>
                                        </div>
                                        <span class="font-bold text-slate-900">Rp {{ number_format((float) $rdo['amount'], 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada data donasi terverifikasi pada program ini.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>

