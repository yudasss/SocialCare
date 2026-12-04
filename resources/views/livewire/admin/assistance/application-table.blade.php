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
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <!-- Total Pengajuan -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Pengajuan</p>
                <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <x-icon name="clipboard-list" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-slate-900 mt-2">{{ number_format($stats['total']) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Seluruh berkas terdaftar</p>
        </div>

        <!-- Menunggu Peninjauan -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Perlu Ditinjau</p>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="clock" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-amber-600 mt-2">{{ number_format($stats['submitted']) }}</p>
            <p class="text-[11px] text-amber-700/70 mt-1">Berkas baru masuk</p>
        </div>

        <!-- Sedang Diproses -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Dalam Proses</p>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-indigo-600 mt-2">{{ number_format($stats['in_review'] + $stats['surveyed']) }}</p>
            <p class="text-[11px] text-indigo-700/70 mt-1">Review & survei lapangan</p>
        </div>

        <!-- Disetujui -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Disetujui</p>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="check-circle" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-emerald-600 mt-2">{{ number_format($stats['approved']) }}</p>
            <p class="text-[11px] text-emerald-700/70 mt-1">Siap disalurkan</p>
        </div>

        <!-- Ditolak -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-rose-600 uppercase tracking-wider">Ditolak</p>
                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <x-icon name="x-circle" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-2xl font-black text-rose-600 mt-2">{{ number_format($stats['rejected']) }}</p>
            <p class="text-[11px] text-rose-700/70 mt-1">Tidak memenuhi kriteria</p>
        </div>

        <!-- Total Nominal Disetujui -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold text-teal-600 uppercase tracking-wider">Dana Disetujui</p>
                <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <x-icon name="banknote" class="w-4 h-4" />
                </div>
            </div>
            <p class="text-xl font-black text-teal-700 mt-2 truncate" title="Rp {{ number_format($stats['total_approved'], 0, ',', '.') }}">
                Rp {{ number_format($stats['total_approved'] / 1000000, 1) }}M
            </p>
            <p class="text-[11px] text-teal-800/70 mt-1 truncate">Diajukan: Rp {{ number_format($stats['total_requested'] / 1000000, 1) }}M</p>
        </div>
    </div>

    <!-- 3. FILTER & TOOLBAR PENCARIAN -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="lg:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nomor kode, nama mustahik, NIK, alasan..."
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
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    <option value="">Semua Status Pengajuan</option>
                    <option value="submitted">Menunggu Peninjauan (Submitted)</option>
                    <option value="in_review">Sedang Ditinjau (In Review)</option>
                    <option value="surveyed">Telah Disurvei Lapangan</option>
                    <option value="approved">Disetujui (Approved)</option>
                    <option value="rejected">Ditolak (Rejected)</option>
                    <option value="distributed">Tersalurkan (Distributed)</option>
                    <option value="completed">Selesai (Completed)</option>
                </select>
            </div>

            <!-- Filter Urgensi -->
            <div>
                <select wire:model.live="urgencyFilter"
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    <option value="">Semua Tingkat Urgensi</option>
                    <option value="emergency">Darurat / Kritis (Emergency)</option>
                    <option value="high">Tinggi (High)</option>
                    <option value="medium">Sedang (Medium)</option>
                    <option value="low">Rendah (Low)</option>
                </select>
            </div>

            <!-- Filter Jenis Bantuan -->
            <div>
                <select wire:model.live="assistanceTypeFilter"
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    <option value="">Semua Jenis Bantuan</option>
                    @foreach ($assistanceTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }} ({{ strtoupper($type->category) }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Baris Kedua: Organisasi (Super Admin), PerPage, dan Reset -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <div class="flex items-center space-x-3">
                @if ($isSuperAdmin && $organizations->isNotEmpty())
                    <div class="min-w-[220px]">
                        <select wire:model.live="organizationFilter"
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                            <option value="">Semua Lembaga Yayasan</option>
                            @foreach ($organizations as $org)
                                <option value="{{ $org->id }}">{{ $org->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($search || $statusFilter || $urgencyFilter || $assistanceTypeFilter || $organizationFilter)
                    <button type="button"
                            wire:click="resetFilters"
                            class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        <span>Reset Filter</span>
                    </button>
                @endif
            </div>

            <div class="flex items-center space-x-2 text-xs text-slate-500">
                <span>Tampilkan:</span>
                <select wire:model.live="perPage" class="px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-brand-500">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                <span>per halaman</span>
            </div>
        </div>
    </div>

    <!-- 4. TABEL DAFTAR PENGAJUAN BANTUAN -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 border-b border-slate-200 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('application_code')">
                            <div class="flex items-center space-x-1">
                                <span>Kode & Tanggal</span>
                                @if ($sortField === 'application_code')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Penerima Bantuan (Mustahik)</th>
                        <th class="py-3.5 px-4">Jenis Bantuan & Program</th>
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('urgency_level')">
                            <div class="flex items-center space-x-1">
                                <span>Urgensi</span>
                                @if ($sortField === 'urgency_level')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('requested_amount')">
                            <div class="flex items-center space-x-1">
                                <span>Estimasi Nilai</span>
                                @if ($sortField === 'requested_amount')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-800" wire:click="sortBy('status')">
                            <div class="flex items-center space-x-1">
                                <span>Status Alur</span>
                                @if ($sortField === 'status')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Peninjau & Catatan</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $app)
                        <tr class="hover:bg-slate-50/70 transition-colors group">
                            <!-- Kode & Tanggal -->
                            <td class="py-3.5 px-4 align-top">
                                <a href="{{ route('admin.applications.show', $app) }}" class="font-mono font-bold text-brand-600 hover:text-brand-700 hover:underline">
                                    {{ $app->application_code }}
                                </a>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $app->submission_date ? $app->submission_date->translatedFormat('d M Y') : '-' }}
                                </p>
                            </td>

                            <!-- Mustahik -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($app->beneficiary)
                                    <a href="{{ route('admin.beneficiaries.show', $app->beneficiary) }}" class="font-bold text-slate-800 hover:text-brand-600 hover:underline">
                                        {{ $app->beneficiary->full_name }}
                                    </a>
                                    <p class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                        NIK: {{ substr($app->beneficiary->nik, 0, 6) }}******{{ substr($app->beneficiary->nik, -4) }}
                                    </p>
                                    <p class="text-[11px] text-slate-400 truncate max-w-[180px]">
                                        {{ $app->beneficiary->city ?? '-' }}
                                    </p>
                                @else
                                    <span class="text-slate-400 italic">Data Mustahik Terhapus</span>
                                @endif
                            </td>

                            <!-- Jenis Bantuan & Program Donasi -->
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-center space-x-1.5">
                                    <span class="font-bold text-slate-800">{{ $app->assistanceType?->name ?? 'Bantuan Umum' }}</span>
                                    @php
                                        $cat = $app->assistanceType?->category ?? 'cash';
                                        $catColor = match ($cat) {
                                            'cash' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            'goods' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'service' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                            default => 'bg-slate-100 text-slate-800 border-slate-200',
                                        };
                                        $catLabel = match ($cat) {
                                            'cash' => 'Tunai',
                                            'goods' => 'Barang',
                                            'service' => 'Layanan',
                                            default => ucfirst($cat),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold border {{ $catColor }}">
                                        {{ $catLabel }}
                                    </span>
                                </div>
                                @if ($app->donationProgram)
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate max-w-[200px]" title="{{ $app->donationProgram->title }}">
                                        Prog: <span class="text-slate-700 font-medium">{{ $app->donationProgram->title }}</span>
                                    </p>
                                @endif
                            </td>

                            <!-- Tingkat Urgensi -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($app->urgency_level === 'emergency')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse mr-1.5"></span>
                                        Darurat
                                    </span>
                                @elseif ($app->urgency_level === 'high')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        Tinggi
                                    </span>
                                @elseif ($app->urgency_level === 'medium')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                        Sedang
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                        Rendah
                                    </span>
                                @endif
                            </td>

                            <!-- Estimasi Nilai (Diajukan vs Disetujui) -->
                            <td class="py-3.5 px-4 align-top">
                                <p class="text-xs font-bold text-slate-800">
                                    Rp {{ number_format((float) $app->requested_amount, 0, ',', '.') }}
                                </p>
                                @if ($app->status === 'approved' && $app->approved_amount !== null)
                                    <p class="text-[11px] font-bold text-emerald-700 mt-0.5 flex items-center space-x-1">
                                        <x-icon name="check" class="w-3 h-3 inline" />
                                        <span>ACC: Rp {{ number_format((float) $app->approved_amount, 0, ',', '.') }}</span>
                                    </p>
                                @else
                                    <p class="text-[10px] text-slate-400 mt-0.5">Nominal Usulan</p>
                                @endif
                            </td>

                            <!-- Status Alur -->
                            <td class="py-3.5 px-4 align-top">
                                @if ($app->status === 'submitted')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Menunggu Review
                                    </span>
                                @elseif ($app->status === 'in_review')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        Sedang Ditinjau
                                    </span>
                                @elseif ($app->status === 'surveyed')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        Telah Disurvei
                                    </span>
                                @elseif ($app->status === 'approved')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Disetujui
                                    </span>
                                @elseif ($app->status === 'rejected')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Ditolak
                                    </span>
                                @elseif ($app->status === 'distributed')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                        Tersalurkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ ucfirst($app->status) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Peninjau & Catatan -->
                            <td class="py-3.5 px-4 align-top text-slate-500">
                                @if ($app->reviewer)
                                    <p class="font-bold text-slate-700">{{ $app->reviewer->name }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $app->reviewed_at ? $app->reviewed_at->diffForHumans() : '-' }}</p>
                                    @if ($app->officer_notes)
                                        <p class="text-[10px] text-slate-600 truncate max-w-[150px] mt-0.5" title="{{ $app->officer_notes }}">
                                            "{{ $app->officer_notes }}"
                                        </p>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">Belum ditinjau</span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 align-top text-right space-x-1 whitespace-nowrap">
                                <!-- Tombol Quick View -->
                                <button type="button"
                                        wire:click="openQuickView({{ $app->id }})"
                                        title="Pratinjau Cepat"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </button>

                                <!-- Tombol Review / Approval -->
                                @if (auth()->check() && (auth()->user()->can('applications.review') || auth()->user()->isSuperAdmin()))
                                    <button type="button"
                                            wire:click="openReviewModal({{ $app->id }})"
                                            title="Tinjau & Putuskan"
                                            class="p-1.5 rounded-lg text-brand-600 hover:text-brand-800 hover:bg-brand-50 transition-colors">
                                        <x-icon name="check-square" class="w-4 h-4" />
                                    </button>
                                @endif

                                <!-- Tombol Detail Lengkap -->
                                <a href="{{ route('admin.applications.show', $app) }}"
                                   title="Lihat Berkas Lengkap"
                                   class="inline-flex items-center p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors">
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <div class="max-w-sm mx-auto space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
                                        <x-icon name="inbox" class="w-6 h-6" />
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-800">Tidak ada data permohonan bantuan</h3>
                                    <p class="text-xs text-slate-500">
                                        Tidak ditemukan pengajuan bantuan yang sesuai dengan kriteria filter atau pencarian Anda.
                                    </p>
                                    @if ($search || $statusFilter || $urgencyFilter || $assistanceTypeFilter || $organizationFilter)
                                        <button type="button"
                                                wire:click="resetFilters"
                                                class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-brand-600 bg-brand-50 hover:bg-brand-100 transition-colors">
                                            <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                            <span>Bersihkan Semua Filter</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 5. PAGINASI -->
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $applications->links() }}
        </div>
    </div>

    <!-- 6. MODAL QUICK VIEW (PRATINJAU CEPAT) -->
    @if ($showQuickViewModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeQuickView"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">{{ $quickAppCode }}</span>
                            <h3 class="text-base font-black text-slate-900">Pratinjau Pengajuan Bantuan</h3>
                        </div>
                        <button type="button" wire:click="closeQuickView" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                        <!-- Profil Mustahik & Urgensi -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pemohon / Mustahik</p>
                                <p class="text-sm font-black text-slate-900">{{ $quickBeneficiaryName }}</p>
                                <p class="text-xs text-slate-500 font-mono mt-0.5">NIK: {{ $quickBeneficiaryNik }} &bull; {{ $quickBeneficiaryPhone }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $quickBeneficiaryAddress }}</p>
                            </div>
                            <div class="text-right sm:border-l sm:border-slate-200 sm:pl-4 shrink-0">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tingkat Urgensi</p>
                                <div class="mt-1">
                                    @if ($quickUrgencyLevel === 'emergency')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-black bg-rose-100 text-rose-800 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse mr-1.5"></span>
                                            Darurat / Kritis
                                        </span>
                                    @elseif ($quickUrgencyLevel === 'high')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            Tinggi
                                        </span>
                                    @elseif ($quickUrgencyLevel === 'medium')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                            Sedang
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            Rendah
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Rincian Kebutuhan & Bantuan -->
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Jenis & Bentuk Bantuan</p>
                                <p class="text-xs font-black text-slate-800 mt-1">{{ $quickTypeName }}</p>
                                <p class="text-[11px] text-slate-500 capitalize">Kategori: {{ $quickTypeCategory }}</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nominal Bantuan</p>
                                <p class="text-xs font-black text-slate-800 mt-1">Usulan: Rp {{ number_format($quickRequestedAmount, 0, ',', '.') }}</p>
                                @if ($quickApprovedAmount)
                                    <p class="text-[11px] font-bold text-emerald-600">Disetujui: Rp {{ number_format($quickApprovedAmount, 0, ',', '.') }}</p>
                                @endif
                            </div>
                        </div>

                        <!-- Alasan Kebutuhan -->
                        <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200/80">
                            <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Latar Belakang & Alasan Kebutuhan</p>
                            <p class="text-xs text-slate-700 mt-1.5 leading-relaxed whitespace-pre-line">{{ $quickReasonOfNeed }}</p>
                        </div>

                        <!-- Catatan Petugas / Alasan Penolakan -->
                        @if ($quickOfficerNotes || $quickRejectionReason)
                            <div class="p-4 rounded-2xl {{ $quickRejectionReason ? 'bg-rose-50 border border-rose-200' : 'bg-slate-50 border border-slate-200' }}">
                                <p class="text-[10px] font-bold {{ $quickRejectionReason ? 'text-rose-800' : 'text-slate-600' }} uppercase tracking-wider">
                                    {{ $quickRejectionReason ? 'Alasan Penolakan' : 'Catatan Peninjauan Petugas' }}
                                </p>
                                <p class="text-xs {{ $quickRejectionReason ? 'text-rose-700 font-semibold' : 'text-slate-700' }} mt-1">
                                    {{ $quickRejectionReason ?? $quickOfficerNotes }}
                                </p>
                                @if ($quickReviewerName)
                                    <p class="text-[10px] text-slate-400 mt-2">Ditinjau oleh {{ $quickReviewerName }} &bull; {{ $quickReviewedAt }}</p>
                                @endif
                            </div>
                        @endif

                        <!-- Berkas Dokumen Mustahik -->
                        @if (!empty($quickDocuments))
                            <div>
                                <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-2">Dokumen Pendukung Mustahik</p>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($quickDocuments as $doc)
                                        <div class="p-2.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                                            <div class="flex items-center space-x-2">
                                                <x-icon name="file-text" class="w-4 h-4 text-slate-500" />
                                                <span class="font-bold text-slate-700 uppercase text-[10px]">{{ $doc['type'] }}</span>
                                            </div>
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $doc['status'] === 'verified' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ ucfirst($doc['status']) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                        <button type="button" wire:click="closeQuickView" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                            Tutup
                        </button>
                        <a href="{{ route('admin.applications.show', $quickAppId ?? 0) }}"
                           class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all">
                            <span>Buka Berkas Lengkap</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- 7. MODAL REVIEW & APPROVAL -->
    @if ($showReviewModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="review-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeReviewModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative z-10 inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200">
                    <form wire:submit="submitReview">
                        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-mono font-bold text-brand-600 uppercase tracking-wider">{{ $reviewAppCode }}</span>
                                <h3 class="text-base font-black text-slate-900">Keputusan Review & Persetujuan</h3>
                            </div>
                            <button type="button" wire:click="closeReviewModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            <!-- Ringkasan Info Mustahik -->
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Nama Mustahik</p>
                                    <p class="text-xs font-black text-slate-900">{{ $reviewBeneficiaryName }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Usulan Nilai Bantuan</p>
                                    <p class="text-xs font-black text-brand-700">Rp {{ number_format($reviewRequestedAmount, 0, ',', '.') }}</p>
                                </div>
                            </div>

                            <!-- Pilihan Status Keputusan -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Keputusan Status Penelaahan</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2.5 {{ $reviewStatus === 'in_review' ? 'border-blue-500 bg-blue-50/70 text-blue-900 ring-2 ring-blue-500/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                        <input type="radio" wire:model.live="reviewStatus" value="in_review" class="sr-only">
                                        <span class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center {{ $reviewStatus === 'in_review' ? 'border-blue-600 bg-blue-600' : 'border-slate-300' }}"></span>
                                        <span>Sedang Ditinjau</span>
                                    </label>

                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2.5 {{ $reviewStatus === 'surveyed' ? 'border-purple-500 bg-purple-50/70 text-purple-900 ring-2 ring-purple-500/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                        <input type="radio" wire:model.live="reviewStatus" value="surveyed" class="sr-only">
                                        <span class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center {{ $reviewStatus === 'surveyed' ? 'border-purple-600 bg-purple-600' : 'border-slate-300' }}"></span>
                                        <span>Telah Disurvei</span>
                                    </label>

                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2.5 {{ $reviewStatus === 'approved' ? 'border-emerald-500 bg-emerald-50/70 text-emerald-900 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                        <input type="radio" wire:model.live="reviewStatus" value="approved" class="sr-only">
                                        <span class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center {{ $reviewStatus === 'approved' ? 'border-emerald-600 bg-emerald-600' : 'border-slate-300' }}"></span>
                                        <span class="text-emerald-700">Setujui (Approved)</span>
                                    </label>

                                    <label class="p-3 rounded-2xl border text-xs font-bold cursor-pointer transition-all flex items-center space-x-2.5 {{ $reviewStatus === 'rejected' ? 'border-rose-500 bg-rose-50/70 text-rose-900 ring-2 ring-rose-500/20' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                        <input type="radio" wire:model.live="reviewStatus" value="rejected" class="sr-only">
                                        <span class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center {{ $reviewStatus === 'rejected' ? 'border-rose-600 bg-rose-600' : 'border-slate-300' }}"></span>
                                        <span class="text-rose-700">Tolak (Rejected)</span>
                                    </label>
                                </div>
                                @error('reviewStatus') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Input Nominal Disetujui (khusus status approved) -->
                            @if ($reviewStatus === 'approved')
                                <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-xs font-bold text-emerald-900 uppercase tracking-wider">
                                            Nominal Bantuan yang Disetujui (Rp) <span class="text-rose-500">*</span>
                                        </label>
                                        <button type="button"
                                                wire:click="useRequestedAmount"
                                                class="text-[10px] font-bold text-emerald-700 hover:underline">
                                            Samakan Usulan (Rp {{ number_format($reviewRequestedAmount, 0, ',', '.') }})
                                        </button>
                                    </div>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-emerald-700">Rp</span>
                                        <input type="number"
                                               step="1000"
                                               wire:model="approvedAmount"
                                               class="w-full pl-10 pr-4 py-2.5 bg-white border border-emerald-300 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    </div>
                                    @error('approvedAmount') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <!-- Input Alasan Penolakan (khusus status rejected) -->
                            @if ($reviewStatus === 'rejected')
                                <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-200 space-y-2">
                                    <label class="block text-xs font-bold text-rose-900 uppercase tracking-wider">
                                        Alasan Penolakan Pengajuan <span class="text-rose-500">*</span>
                                    </label>
                                    <textarea wire:model="rejectionReason"
                                              rows="3"
                                              placeholder="Tuliskan alasan penolakan secara jelas dan objektif..."
                                              class="w-full px-3 py-2 bg-white border border-rose-300 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                                    @error('rejectionReason') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <!-- Catatan Petugas Peninjau -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Catatan / Rekomendasi Petugas (Opsional)
                                </label>
                                <textarea wire:model="officerNotes"
                                          rows="2"
                                          placeholder="Tambahkan catatan khusus verifikasi berkas atau arahan untuk petugas penyalur..."
                                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                                @error('officerNotes') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" wire:click="closeReviewModal" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-sm transition-all disabled:opacity-50">
                                <span wire:loading.remove>Simpan Keputusan Review</span>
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
</div>

