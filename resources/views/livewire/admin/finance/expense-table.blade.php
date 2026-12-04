<div class="space-y-6">
    <!-- Flash Messages -->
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

    <!-- 4 Metrik Ringkas Pengeluaran Operasional -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Pengeluaran Disetujui -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Beban Disetujui</span>
                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <x-icon name="trending-down" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-slate-900 truncate" title="Rp {{ number_format($totalApproved, 0, ',', '.') }}">
                    Rp {{ number_format($totalApproved, 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    Beban telah dibukukan ke buku kas
                </p>
            </div>
        </div>

        <!-- Card 2: Pengeluaran Menunggu Persetujuan (Pending) -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Menunggu Persetujuan</span>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="clock" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-amber-800 truncate" title="Rp {{ number_format($totalPending, 0, ',', '.') }}">
                    Rp {{ number_format($totalPending, 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    {{ $countPending }} transaksi menunggu approval
                </p>
            </div>
        </div>

        <!-- Card 3: Saldo Kas Berjalan Tersedia -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Saldo Kas Tersedia</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="wallet" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-emerald-700 truncate" title="Rp {{ number_format($currentCashBalance, 0, ',', '.') }}">
                    Rp {{ number_format($currentCashBalance, 0, ',', '.') }}
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    Kapasitas likuiditas pembayaran
                </p>
            </div>
        </div>

        <!-- Card 4: Total Transaksi Pengeluaran -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Dokumen Beban</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="file-text" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-slate-900">
                    {{ $expenses->total() }} Transaksi
                </h3>
                <p class="text-[11px] text-slate-500 mt-1">
                    Kwitansi &amp; bukti pengeluaran
                </p>
            </div>
        </div>
    </div>

    <!-- Main Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Top Action & Filter Bar -->
        <div class="p-6 border-b border-slate-100 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex-1 max-w-md relative">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari kode pengeluaran EXP, pihak penerima, uraian..."
                           class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($isSuperAdmin && $organizations->isNotEmpty())
                        <select wire:model.live="selectedOrgId"
                                class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            @foreach ($organizations as $org)
                                <option value="{{ $org->id }}">{{ $org->name }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if (auth()->check() && (auth()->user()->can('finance.create') || auth()->user()->isSuperAdmin()))
                        <button type="button"
                                wire:click="openCreateModal"
                                class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Catat Pengeluaran Baru</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Filter Row: Status, Kategori, Program, Tanggal -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                <!-- Filter Status -->
                <select wire:model.live="statusFilter"
                        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu Persetujuan (Pending)</option>
                    <option value="approved">Disetujui (Approved)</option>
                    <option value="rejected">Ditolak (Rejected)</option>
                </select>

                <!-- Filter Kategori -->
                @if ($categories->isNotEmpty())
                    <select wire:model.live="categoryFilter"
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500 max-w-[200px] truncate">
                        <option value="">Semua Pos Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                @endif

                <!-- Filter Program Donasi -->
                @if ($programs->isNotEmpty())
                    <select wire:model.live="programFilter"
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500 max-w-[200px] truncate">
                        <option value="">Semua Program / Umum</option>
                        @foreach ($programs as $prog)
                            <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                        @endforeach
                    </select>
                @endif

                <!-- Filter Rentang Tanggal -->
                <div class="flex items-center space-x-1">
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

                @if ($search || $statusFilter || $categoryFilter || $programFilter || $dateFrom || $dateTo)
                    <button type="button"
                            wire:click="resetFilters"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors">
                        Reset
                    </button>
                @endif
            </div>
        </div>

        <!-- Tabel Catatan Pengeluaran -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Kode Beban</th>
                        <th class="py-3 px-4">Pos Kategori</th>
                        <th class="py-3 px-4">Program / Alokasi</th>
                        <th class="py-3 px-4">Dibayarkan Kepada</th>
                        <th class="py-3 px-4">Keterangan</th>
                        <th class="py-3 px-4 text-right">Nominal (Rp)</th>
                        <th class="py-3 px-4 text-center">Bukti Nota</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($expenses as $expense)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap">
                                {{ $expense->expense_date ? $expense->expense_date->translatedFormat('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <a href="{{ route('admin.expenses.show', $expense) }}" class="text-brand-600 hover:underline">
                                    {{ $expense->expense_code }}
                                </a>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                    {{ $expense->category?->name ?? 'Beban Umum' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-700">
                                @if ($expense->program)
                                    <span class="font-semibold text-slate-900 block truncate max-w-[160px]" title="{{ $expense->program->title }}">
                                        {{ $expense->program->title }}
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">Operasional Umum</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-900 max-w-[140px] truncate" title="{{ $expense->paid_to }}">
                                {{ $expense->paid_to }}
                            </td>
                            <td class="py-3 px-4 text-slate-600 max-w-xs truncate" title="{{ $expense->description }}">
                                {{ $expense->description }}
                            </td>
                            <td class="py-3 px-4 text-right font-black text-rose-700 whitespace-nowrap">
                                Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if ($expense->receipt_file_url)
                                    <button type="button"
                                            wire:click="openReceiptModal({{ $expense->id }})"
                                            class="inline-flex items-center space-x-1 px-2 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-[10px] font-bold transition-colors">
                                        <x-icon name="image" class="w-3.5 h-3.5" />
                                        <span>Lihat Nota</span>
                                    </button>
                                @else
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if ($expense->status === 'approved')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        &check; Disetujui
                                    </span>
                                @elseif ($expense->status === 'pending')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        &bull; Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        &times; Ditolak
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                <!-- Tombol Approval Cepat bagi Pimpinan / Staf Keuangan Berwenang -->
                                @if ($expense->status === 'pending' && (auth()->user()->can('finance.approve') || auth()->user()->isSuperAdmin()))
                                    <button type="button"
                                            wire:click="approveExpense({{ $expense->id }})"
                                            wire:confirm="Setujui pengeluaran {{ $expense->expense_code }} sebesar Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}? Saldo kas akan terdebit secara otomatis."
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition-all shadow-xs cursor-pointer">
                                        <x-icon name="check" class="w-3 h-3 mr-1" />
                                        <span>Setujui</span>
                                    </button>
                                @endif

                                <a href="{{ route('admin.expenses.show', $expense) }}"
                                   class="inline-flex items-center px-2 py-1 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 text-[10px] font-bold transition-colors">
                                    <x-icon name="eye" class="w-3.5 h-3.5 mr-0.5" />
                                    <span>Detail</span>
                                </a>

                                @if (auth()->user()->can('finance.create') || auth()->user()->isSuperAdmin())
                                    <button type="button"
                                            wire:click="deleteExpense({{ $expense->id }})"
                                            wire:confirm="Yakin ingin menghapus catatan pengeluaran {{ $expense->expense_code }}?"
                                            class="inline-flex items-center p-1 rounded-lg text-rose-400 hover:text-rose-700 hover:bg-rose-50 transition-colors">
                                        <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-slate-400">
                                <x-icon name="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                                <p class="font-bold text-sm text-slate-600">Belum ada catatan pengeluaran operasional</p>
                                <p class="text-xs text-slate-400 mt-1">Klik tombol "Catat Pengeluaran Baru" untuk mendokumentasikan beban pengeluaran kas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL CATAT PENGELUARAN BARU -->
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="relative max-w-lg w-full bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto"
                 @click.away="$wire.closeCreateModal()">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="credit-card" class="w-5 h-5 text-brand-600" />
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Catat Pengeluaran Operasional</h3>
                    </div>
                    <button type="button" wire:click="closeCreateModal" class="text-slate-400 hover:text-slate-700">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="saveExpense" class="space-y-4">
                    <!-- Kategori Pengeluaran -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Pos Kategori Beban <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model="expense_category_id"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="">-- Pilih Kategori Beban --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                            @endforeach
                        </select>
                        @error('expense_category_id') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Program Donasi Terkait (Opsional) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Program Donasi Terkait (Opsional)
                        </label>
                        <select wire:model="donation_program_id"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="">-- Beban Operasional Umum (Tanpa Program Khusus) --</option>
                            @foreach ($programs as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->title }}</option>
                            @endforeach
                        </select>
                        @error('donation_program_id') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Nominal Pengeluaran -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Nominal Pembayaran (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number"
                                   step="1000"
                                   wire:model="amount"
                                   placeholder="Contoh: 1500000"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            @error('amount') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tanggal Pengeluaran -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Tanggal Pembayaran <span class="text-rose-500">*</span>
                            </label>
                            <input type="date"
                                   wire:model="expense_date"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            @error('expense_date') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Pihak Penerima Pembayaran -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Dibayarkan Kepada (Vendor / Rekanan) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               wire:model="paid_to"
                               placeholder="Contoh: CV Surya Abadi Mandiri / Toko Barokah"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @error('paid_to') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Keterangan / Uraian -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Uraian / Deskripsi Pengeluaran <span class="text-rose-500">*</span>
                        </label>
                        <textarea rows="2"
                                  wire:model="description"
                                  placeholder="Rincian barang/jasa yang dibeli dan keperluannya..."
                                  class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                        @error('description') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Unggah Berkas Nota / Kwitansi -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Unggah Bukti Nota / Kwitansi Fisik
                        </label>
                        <input type="file"
                               wire:model="receipt_file"
                               accept="image/jpeg,image/png,image/jpg,.pdf"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-600 file:mr-2 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-brand-50 file:text-brand-700">
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Format: JPG, PNG, atau PDF (Maks. 5MB)</span>
                        @error('receipt_file') <span class="text-[11px] text-rose-600 font-bold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Status Alur Pengeluaran -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Status Alur Pembukuan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center space-x-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50
                                {{ $status === 'approved' ? 'bg-emerald-50/50 border-emerald-300' : '' }}">
                                <input type="radio" wire:model="status" value="approved" class="text-brand-600 focus:ring-brand-500">
                                <span class="text-xs font-bold text-slate-800">Langsung Disetujui (Debit Kas)</span>
                            </label>
                            <label class="flex items-center space-x-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50
                                {{ $status === 'pending' ? 'bg-amber-50/50 border-amber-300' : '' }}">
                                <input type="radio" wire:model="status" value="pending" class="text-brand-600 focus:ring-brand-500">
                                <span class="text-xs font-bold text-slate-800">Menunggu Persetujuan (Pending)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                        <button type="button"
                                wire:click="closeCreateModal"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                            <span wire:loading.remove>Simpan Pengeluaran</span>
                            <span wire:loading>Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL PRATINJAU NOTA / KWITANSI BUKTI PEMBAYARAN -->
    @if ($showReceiptModal)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="relative max-w-2xl w-full bg-slate-900 rounded-3xl overflow-hidden border border-slate-800 shadow-2xl p-4 space-y-3"
                 @click.away="$wire.closeReceiptModal()">
                <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                    <span class="text-xs font-bold text-slate-300">Bukti Nota Kwitansi - {{ $viewingExpenseCode }}</span>
                    <button type="button" wire:click="closeReceiptModal" class="text-slate-400 hover:text-white p-1">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="flex items-center justify-center max-h-[75vh] overflow-auto p-2">
                    @if ($viewingReceiptUrl)
                        @if (str_ends_with(strtolower($viewingReceiptUrl), '.pdf'))
                            <div class="text-center py-8 space-y-3 text-white">
                                <x-icon name="file-text" class="w-12 h-12 mx-auto text-indigo-400" />
                                <p class="text-xs font-bold">Dokumen Berformat PDF</p>
                                <a href="{{ $viewingReceiptUrl }}" target="_blank"
                                   class="inline-flex items-center space-x-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl text-xs font-bold text-white transition-colors">
                                    <x-icon name="external-link" class="w-4 h-4" />
                                    <span>Buka Dokumen PDF di Tab Baru</span>
                                </a>
                            </div>
                        @else
                            <img src="{{ $viewingReceiptUrl }}" alt="Nota Kwitansi" class="max-h-[70vh] w-auto object-contain rounded-xl shadow-md">
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

