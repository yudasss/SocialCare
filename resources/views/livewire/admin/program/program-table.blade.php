<div class="space-y-6">
    <!-- Pesan Flash Notification -->
    @if ($feedbackType === 'success' || session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start space-x-3 shadow-xs">
            <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
            <div class="flex-1">
                <p class="font-bold">Aksi Berhasil</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ $feedbackMessage ?? session('success') }}</p>
            </div>
        </div>
    @endif

    @if ($feedbackType === 'error' || session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start space-x-3 shadow-xs">
            <x-icon name="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
            <div class="flex-1">
                <p class="font-bold">Aksi Ditolak</p>
                <p class="text-xs text-rose-700 mt-0.5">{{ $feedbackMessage ?? session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- 4 Kartu Metrik Ringkasan Real-Time -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center shrink-0 border border-brand-200/60">
                <x-icon name="layers" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Program</p>
                <p class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">{{ number_format($stats['total']) }}</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200/60">
                <x-icon name="check-circle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Program Aktif</p>
                <p class="text-xl sm:text-2xl font-black text-emerald-600 mt-0.5">{{ number_format($stats['active']) }}</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0 border border-indigo-200/60">
                <x-icon name="wallet" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Terkumpul (Rp)</p>
                <p class="text-base sm:text-lg font-black text-slate-900 mt-0.5 truncate" title="Rp {{ number_format($stats['collected'], 0, ',', '.') }}">
                    Rp {{ number_format($stats['collected'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center shrink-0 border border-rose-200/60">
                <x-icon name="alert-triangle" class="w-6 h-6" />
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Program Darurat</p>
                <p class="text-xl sm:text-2xl font-black text-rose-600 mt-0.5">{{ number_format($stats['urgent']) }}</p>
            </div>
        </div>
    </div>

    <!-- Bilah Filter & Pencarian Program -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Pencarian Real-Time Livewire -->
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari judul program, pembuat, ringkasan..."
                       class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-colors">
                @if ($search)
                    <button type="button"
                            wire:click="$set('search', '')"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                @endif
            </div>

            <!-- Tombol Tambah Program Baru -->
            <div class="flex items-center space-x-3 shrink-0">
                @can('programs.create')
                    <a href="/admin/programs/create"
                       class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 active:bg-brand-700 transition-colors shadow-xs">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Buat Program Baru</span>
                    </a>
                @endcan
            </div>
        </div>

        <!-- Filter Baris Kedua -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-3 border-t border-slate-100 text-xs">
            <!-- Filter Kategori -->
            <div>
                <select wire:model.live="categoryFilter"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Status Operasional -->
            <div>
                <select wire:model.live="statusFilter"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="completed">Selesai</option>
                    <option value="suspended">Ditangguhkan</option>
                    <option value="draft">Draf</option>
                </select>
            </div>

            <!-- Filter Status Publikasi -->
            <div>
                <select wire:model.live="publishFilter"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    <option value="">Semua Publikasi</option>
                    <option value="published">Dipublikasikan</option>
                    <option value="unpublished">Draf / Tertutup</option>
                </select>
            </div>

            <!-- Filter Status Darurat / Urgent -->
            <div>
                <select wire:model.live="urgentFilter"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    <option value="">Semua Tingkat</option>
                    <option value="urgent">Mendesak / Darurat</option>
                    <option value="regular">Reguler</option>
                </select>
            </div>

            @if ($isSuperAdmin)
                <!-- Filter Organisasi (Khusus Super Admin) -->
                <div>
                    <select wire:model.live="organizationFilter"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                        <option value="">Semua Yayasan</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ Str::limit($org->name, 18) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Tombol Reset Filter & Jumlah Baris -->
            <div class="flex items-center space-x-2">
                <button type="button"
                        wire:click="resetFilters"
                        class="flex-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-center transition-colors">
                    Reset
                </button>

                <select wire:model.live="perPage"
                        class="w-16 px-2 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tabel Data Program Donasi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider select-none">
                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-900" wire:click="sortBy('title')">
                            <div class="flex items-center space-x-1">
                                <span>Program & Kategori</span>
                                @if ($sortField === 'title')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>

                        @if ($isSuperAdmin)
                            <th class="py-3.5 px-4">Lembaga / Yayasan</th>
                        @endif

                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-900" wire:click="sortBy('collected_amount')">
                            <div class="flex items-center space-x-1">
                                <span>Capaian Dana Donasi</span>
                                @if ($sortField === 'collected_amount')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>

                        <th class="py-3.5 px-4 cursor-pointer hover:text-slate-900" wire:click="sortBy('end_date')">
                            <div class="flex items-center space-x-1">
                                <span>Sisa Durasi</span>
                                @if ($sortField === 'end_date')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>

                        <th class="py-3.5 px-4">Status & Terbit</th>
                        <th class="py-3.5 px-4 text-center">Donasi</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($programs as $program)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Kolom Program & Kategori -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-start space-x-3 max-w-sm sm:max-w-md">
                                    <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                                        @if ($program->featured_image_url)
                                            <img src="{{ $program->featured_image_url }}" alt="{{ $program->title }}" class="w-full h-full object-cover">
                                        @else
                                            <x-icon name="heart" class="w-5 h-5 text-brand-600" />
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-1.5 flex-wrap">
                                            <a href="/admin/programs/{{ $program->id }}"
                                               class="font-bold text-slate-900 hover:text-brand-600 transition-colors truncate block">
                                                {{ $program->title }}
                                            </a>
                                            @if ($program->is_urgent)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-700 animate-pulse">
                                                    MENDESAK
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex items-center space-x-2 text-xs text-slate-500 mt-1">
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-medium">
                                                {{ $program->category?->name ?? 'Umum' }}
                                            </span>
                                            <span>&bull;</span>
                                            <span class="text-[11px] text-slate-400">Oleh: {{ $program->creator?->name ?? 'Admin' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kolom Organisasi (Super Admin Only) -->
                            @if ($isSuperAdmin)
                                <td class="py-3.5 px-4">
                                    <div class="text-xs">
                                        <a href="{{ route('admin.organizations.show', $program->organization_id) }}"
                                           class="font-semibold text-slate-800 hover:text-brand-600 hover:underline">
                                            {{ $program->organization?->name ?? 'Tanpa Yayasan' }}
                                        </a>
                                        <p class="text-[11px] text-slate-400 mt-0.5">/{{ $program->organization?->slug ?? '-' }}</p>
                                    </div>
                                </td>
                            @endif

                            <!-- Kolom Capaian Dana Donasi -->
                            <td class="py-3.5 px-4">
                                <div class="w-44 sm:w-52 space-y-1.5">
                                    <div class="flex justify-between items-baseline text-xs">
                                        <span class="font-black text-slate-900">
                                            Rp {{ number_format($program->collected_amount, 0, ',', '.') }}
                                        </span>
                                        <span class="text-[11px] font-bold text-brand-700">
                                            {{ $program->progress_percentage }}%
                                        </span>
                                    </div>
                                    <!-- Progress Bar -->
                                    <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                        <div class="bg-brand-500 h-full rounded-full transition-all duration-300"
                                             style="width: {{ min($program->progress_percentage, 100) }}%"></div>
                                    </div>
                                    <p class="text-[10px] text-slate-400">
                                        Target: Rp {{ number_format($program->target_amount, 0, ',', '.') }}
                                    </p>
                                </div>
                            </td>

                            <!-- Kolom Sisa Waktu -->
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs">
                                @if ($program->end_date)
                                    @if ($program->is_expired)
                                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                                            <span>Berakhir</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $program->days_remaining <= 7 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-700' }}">
                                            <x-icon name="clock" class="w-3.5 h-3.5" />
                                            <span>{{ $program->days_remaining }} hari lagi</span>
                                        </span>
                                    @endif
                                    <p class="text-[10px] text-slate-400 mt-1">s/d {{ $program->end_date->format('d M Y') }}</p>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Program Berkelanjutan
                                    </span>
                                @endif
                            </td>

                            <!-- Kolom Status & Publikasi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="space-y-1.5">
                                    @if ($program->status === 'active')
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Aktif</span>
                                        </span>
                                    @elseif ($program->status === 'completed')
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            <span>Selesai</span>
                                        </span>
                                    @elseif ($program->status === 'suspended')
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>Ditangguhkan</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            <span class="capitalize">{{ $program->status }}</span>
                                        </span>
                                    @endif

                                    <!-- Switch Toggle Terbit / Draf -->
                                    <div>
                                        @can('programs.update')
                                            <button type="button"
                                                    wire:click="togglePublish({{ $program->id }})"
                                                    class="inline-flex items-center space-x-1 text-[11px] font-semibold transition-colors {{ $program->is_published ? 'text-emerald-700 hover:text-emerald-800' : 'text-slate-400 hover:text-slate-600' }}">
                                                <x-icon name="{{ $program->is_published ? 'eye' : 'eye-off' }}" class="w-3.5 h-3.5" />
                                                <span>{{ $program->is_published ? 'Terbit' : 'Draf' }}</span>
                                            </button>
                                        @else
                                            <span class="text-[11px] text-slate-500">{{ $program->is_published ? 'Terbit' : 'Draf' }}</span>
                                        @endcan
                                    </div>
                                </div>
                            </td>

                            <!-- Kolom Transaksi Donasi Masuk -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="font-bold text-slate-800">{{ $program->donations_count }}</span>
                                <span class="text-xs text-slate-400 block text-[10px]">Transaksi</span>
                            </td>

                            <!-- Kolom Aksi -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <a href="/admin/programs/{{ $program->id }}"
                                       class="p-2 rounded-xl text-slate-600 hover:text-brand-600 hover:bg-slate-100 transition-colors"
                                       title="Lihat Detail Program">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </a>

                                    @can('programs.update')
                                        <a href="/admin/programs/{{ $program->id }}/edit"
                                           class="p-2 rounded-xl text-slate-600 hover:text-indigo-600 hover:bg-slate-100 transition-colors"
                                           title="Edit Program Donasi">
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </a>
                                    @endcan

                                    <a href="/programs/{{ $program->slug }}"
                                       target="_blank"
                                       class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                                       title="Buka Tautan Publik">
                                        <x-icon name="external-link" class="w-4 h-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isSuperAdmin ? 7 : 6 }}" class="py-12 text-center">
                                <div class="max-w-sm mx-auto space-y-3">
                                    <div class="w-14 h-14 rounded-2xl bg-slate-50 text-slate-400 flex items-center justify-center mx-auto border border-slate-200/80">
                                        <x-icon name="inbox" class="w-7 h-7" />
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-800">Tidak Ada Program Ditemukan</h3>
                                    <p class="text-xs text-slate-500">
                                        Tidak ada data program kampanye donasi yang cocok dengan kriteria pencarian atau filter aktif saat ini.
                                    </p>
                                    @if ($search || $categoryFilter || $statusFilter || $publishFilter || $urgentFilter || $organizationFilter)
                                        <button type="button"
                                                wire:click="resetFilters"
                                                class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-200 transition-colors">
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

        <!-- Pagination Bar -->
        @if ($programs->hasPages())
            <div class="p-4 border-t border-slate-200/80 bg-slate-50/50">
                {{ $programs->links() }}
            </div>
        @endif
    </div>
</div>
