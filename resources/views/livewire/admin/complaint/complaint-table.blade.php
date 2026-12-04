<div class="space-y-6">
    <!-- Header KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Laporan</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-slate-800">{{ number_format($counts['total']) }}</span>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Semua</span>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <span class="text-xs font-semibold text-amber-500 uppercase tracking-wider">Perlu Ditindaklanjuti</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-amber-600">{{ number_format($counts['submitted']) }}</span>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-600">Baru</span>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <span class="text-xs font-semibold text-blue-500 uppercase tracking-wider">Investigasi Aktif</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-blue-600">{{ number_format($counts['in_investigation']) }}</span>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-blue-50 text-blue-600">Proses</span>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <span class="text-xs font-semibold text-emerald-500 uppercase tracking-wider">Selesai / Solusi</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-emerald-600">{{ number_format($counts['resolved']) }}</span>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600">Tuntas</span>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2 relative">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari kode tiket, subjek, nama pelapor..."
                       class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
            </div>

            <div>
                <select wire:model.live="statusFilter"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Status</option>
                    <option value="submitted">Menunggu Tindak Lanjut</option>
                    <option value="in_investigation">Sedang Diinvestigasi</option>
                    <option value="resolved">Selesai Ditindaklanjuti</option>
                    <option value="rejected">Ditolak / Tidak Valid</option>
                </select>
            </div>

            <div>
                <select wire:model.live="categoryFilter"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Kategori</option>
                    <option value="donation_issue">Kendala Donasi</option>
                    <option value="distribution_fraud">Dugaan Penyelewengan</option>
                    <option value="service_quality">Kualitas Pelayanan</option>
                    <option value="transparency">Transparansi Laporan</option>
                    <option value="technical">Kendala Teknis</option>
                    <option value="other">Lainnya</option>
                </select>
            </div>

            @if ($isSuperAdmin)
                <div>
                    <select wire:model.live="selectedOrgId"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="">Semua Lembaga Yayasan</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if (session()->has('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Tabel Data Pengaduan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/75 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-bold">
                    <tr>
                        <th class="px-5 py-3.5">Kode Tiket</th>
                        <th class="px-5 py-3.5">Pelapor</th>
                        <th class="px-5 py-3.5">Kategori & Subjek</th>
                        <th class="px-5 py-3.5">Prioritas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Penangan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse ($complaints as $c)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 font-mono font-bold text-indigo-600">
                                <a href="{{ route('admin.complaints.show', $c) }}" class="hover:underline">
                                    {{ $c->ticket_code }}
                                </a>
                                <div class="text-[10px] text-slate-400 font-normal mt-0.5">{{ $c->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900">{{ $c->reporter_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $c->reporter_email }}</div>
                            </td>
                            <td class="px-5 py-4 max-w-xs">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 mb-1">
                                    {{ $c->category_label }}
                                </span>
                                <div class="font-bold text-slate-900 truncate">{{ $c->subject }}</div>
                            </td>
                            <td class="px-5 py-4">
                                @php
                                    $prioClass = match($c->priority) {
                                        'urgent' => 'bg-rose-100 text-rose-700 border-rose-200',
                                        'high' => 'bg-amber-100 text-amber-700 border-amber-200',
                                        'medium' => 'bg-blue-100 text-blue-700 border-blue-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $prioClass }}">
                                    {{ ucfirst($c->priority) }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @php
                                    $statusClass = match($c->status) {
                                        'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'in_investigation' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'resolved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $statusClass }}">
                                    {{ $c->status_label }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($c->handler)
                                    <div class="font-bold text-slate-800">{{ $c->handler->name }}</div>
                                @else
                                    <span class="text-slate-400 italic">Belum ditugaskan</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-2">
                                <button type="button"
                                        wire:click="openActionModal({{ $c->id }})"
                                        class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 font-bold hover:bg-indigo-100 transition-colors">
                                    Tindak Lanjut
                                </button>
                                <a href="{{ route('admin.complaints.show', $c) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200 transition-colors">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                <x-icon name="check-circle" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                                <p class="font-bold text-sm text-slate-600">Tidak ada pengaduan yang cocok</p>
                                <p class="text-xs text-slate-400 mt-1">Seluruh aspirasi masyarakat dan laporan transaksi telah tuntas ditindaklanjuti.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($complaints->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $complaints->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tindak Lanjut Investigasi -->
    @if ($showActionModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeActionModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
                    <form wire:submit="saveAction">
                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-mono font-bold text-indigo-600 uppercase tracking-wider">Investigasi & Solusi</span>
                                <h3 class="text-base font-black text-slate-900">Tindak Lanjut Aduan [{{ $actionTicketCode }}]</h3>
                            </div>
                            <button type="button" wire:click="closeActionModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Subjek Laporan
                                </label>
                                <input type="text" readonly value="{{ $actionSubject }}" class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-700">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Perbarui Status Penanganan <span class="text-rose-500">*</span>
                                </label>
                                <select wire:model="actionStatus" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                                    <option value="in_investigation">Sedang Diinvestigasi Petugas</option>
                                    <option value="resolved">Selesai Ditindaklanjuti (Solusi Diberikan)</option>
                                    <option value="rejected">Ditolak (Laporan Tidak Terbukti / Spam)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Catatan Investigasi / Solusi Transparansi <span class="text-rose-500">*</span>
                                </label>
                                <textarea wire:model="resolutionNotes"
                                          rows="4"
                                          placeholder="Tuliskan hasil investigasi lapangan, penjelasan audit, atau tindakan penyelesaian kepada pelapor..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                                @error('resolutionNotes') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-3">
                            <button type="button" wire:click="closeActionModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-600/20">
                                Simpan Tindak Lanjut
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>

