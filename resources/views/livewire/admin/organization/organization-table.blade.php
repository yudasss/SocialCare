<div>
    <!-- Filter, Search, and Action Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs mb-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Search Input Box -->
            <div class="relative flex-1 min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </div>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama yayasan, email, kota, nomor legalitas..."
                       class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 transition-all">

                @if ($search)
                    <button type="button"
                            wire:click="$set('search', '')"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                @endif
            </div>

            <!-- Filters Group -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <!-- Status Filter -->
                <div class="relative min-w-[140px]">
                    <select wire:model.live="statusFilter"
                            class="w-full pl-3 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 transition-all">
                        <option value="">Semua Status</option>
                        <option value="active">Aktif (Active)</option>
                        <option value="verified">Terverifikasi</option>
                        <option value="pending">Tertunda (Pending)</option>
                        <option value="suspended">Ditangguhkan</option>
                        <option value="inactive">Non-aktif</option>
                    </select>
                </div>

                <!-- Per Page Selector -->
                <div class="relative min-w-[110px]">
                    <select wire:model.live="perPage"
                            class="w-full pl-3 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 transition-all">
                        <option value="10">10 / hal</option>
                        <option value="25">25 / hal</option>
                        <option value="50">50 / hal</option>
                    </select>
                </div>

                <!-- Reset Filter Button -->
                @if ($search || $statusFilter)
                    <button type="button"
                            wire:click="resetFilters"
                            class="px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors flex items-center space-x-1.5"
                            title="Reset filter dan pencarian">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Livewire Loading State Indicator -->
        <div wire:loading class="w-full mt-3">
            <div class="h-1 w-full bg-slate-100 overflow-hidden rounded-full">
                <div class="h-full bg-brand-500 animate-pulse rounded-full w-2/3"></div>
            </div>
        </div>
    </div>

    <!-- Table Card Container -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4 sm:px-6 cursor-pointer select-none hover:text-slate-800 transition-colors"
                            wire:click="sortBy('name')">
                            <div class="flex items-center space-x-1.5">
                                <span>Lembaga / Yayasan</span>
                                @if ($sortField === 'name')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer select-none hover:text-slate-800 transition-colors"
                            wire:click="sortBy('city')">
                            <div class="flex items-center space-x-1.5">
                                <span>Kontak & Lokasi</span>
                                @if ($sortField === 'city')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 text-center">Operasional & Staf</th>
                        <th class="py-3.5 px-4 text-center cursor-pointer select-none hover:text-slate-800 transition-colors"
                            wire:click="sortBy('status')">
                            <div class="flex items-center justify-center space-x-1.5">
                                <span>Status Tenant</span>
                                @if ($sortField === 'status')
                                    <x-icon name="{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($organizations as $org)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <!-- Kolom 1: Lembaga / Yayasan -->
                            <td class="py-4 px-4 sm:px-6">
                                <div class="flex items-center space-x-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-700 font-extrabold flex items-center justify-center text-sm shrink-0 border border-brand-200/60 shadow-2xs">
                                        {{ substr($org->name, 0, 2) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate max-w-xs sm:max-w-sm">{{ $org->name }}</p>
                                        <div class="flex items-center space-x-2 text-[11px] text-slate-400 mt-0.5">
                                            <span>/{{ $org->slug }}</span>
                                            @if ($org->legal_number)
                                                <span>&bull;</span>
                                                <span class="truncate max-w-[150px] font-medium text-slate-500" title="Legalitas: {{ $org->legal_number }}">
                                                    {{ $org->legal_number }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kolom 2: Kontak & Lokasi -->
                            <td class="py-4 px-4">
                                <div class="space-y-0.5">
                                    <p class="text-xs font-semibold text-slate-800 truncate">{{ $org->email }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $org->phone ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-400 truncate max-w-[180px]">
                                        {{ $org->city ?? 'Kota belum diisi' }}{{ $org->province ? ', ' . $org->province : '' }}
                                    </p>
                                </div>
                            </td>

                            <!-- Kolom 3: Operasional & Staf -->
                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex items-center space-x-3 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200/60 text-xs">
                                    <div title="Jumlah Staf Pengguna" class="flex items-center space-x-1">
                                        <x-icon name="users" class="w-3.5 h-3.5 text-slate-400" />
                                        <span class="font-bold text-slate-800">{{ $org->users_count }}</span>
                                    </div>
                                    <span class="text-slate-300">|</span>
                                    <div title="Program Donasi Terbuka" class="flex items-center space-x-1">
                                        <x-icon name="layers" class="w-3.5 h-3.5 text-brand-600" />
                                        <span class="font-bold text-slate-800">{{ $org->programs_count }}</span>
                                    </div>
                                    <span class="text-slate-300">|</span>
                                    <div title="Penerima Bantuan Terdaftar" class="flex items-center space-x-1">
                                        <x-icon name="heart" class="w-3.5 h-3.5 text-indigo-600" />
                                        <span class="font-bold text-slate-800">{{ $org->beneficiaries_count }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- Kolom 4: Status Tenant -->
                            <td class="py-4 px-4 text-center">
                                @if ($org->status === 'active' || $org->status === 'verified')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span class="capitalize">{{ $org->status === 'verified' ? 'Terverifikasi' : 'Aktif' }}</span>
                                    </span>
                                @elseif ($org->status === 'pending')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Tertunda</span>
                                    </span>
                                @elseif ($org->status === 'suspended')
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Ditangguhkan</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span class="capitalize">{{ $org->status }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Kolom 5: Aksi -->
                            <td class="py-4 px-4 sm:px-6 text-right">
                                <div class="inline-flex items-center space-x-1.5">
                                    <a href="/admin/organizations/{{ $org->id }}"
                                       class="p-2 rounded-xl text-slate-600 hover:text-brand-600 hover:bg-brand-50 transition-colors"
                                       title="Lihat Detail Profil Organisasi">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </a>
                                    @if (auth()->user()->isSuperAdmin() && $org->status === 'pending')
                                        <button type="button"
                                                wire:click="updateOrganizationStatus({{ $org->id }}, 'verified')"
                                                class="px-2.5 py-1 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition-colors border border-emerald-200"
                                                title="Verifikasi Yayasan">
                                            <x-icon name="check" class="w-3.5 h-3.5 inline -mt-0.5" />
                                            <span>Verifikasi</span>
                                        </button>
                                    @endif
                                    @can('organizations.manage')
                                        <a href="/admin/organizations/{{ $org->id }}/settings"
                                           class="p-2 rounded-xl text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 transition-colors"
                                           title="Pengaturan Lembaga">
                                            <x-icon name="settings" class="w-4 h-4" />
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center">
                                <div class="max-w-sm mx-auto">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                        <x-icon name="building-2" class="w-6 h-6" />
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-900">Tidak Ada Organisasi Ditemukan</h4>
                                    <p class="text-xs text-slate-500 mt-1">
                                        Tidak ditemukan data organisasi yang sesuai dengan kata kunci pencarian atau filter status yang dipilih.
                                    </p>
                                    @if ($search || $statusFilter)
                                        <button type="button"
                                                wire:click="resetFilters"
                                                class="mt-4 inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-brand-50 text-brand-700 hover:bg-brand-100 transition-colors">
                                            <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                            <span>Bersihkan Filter</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Pagination -->
        @if ($organizations->hasPages())
            <div class="p-4 sm:px-6 border-t border-slate-100 bg-slate-50/50">
                {{ $organizations->links() }}
            </div>
        @endif
    </div>
</div>

