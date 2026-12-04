<div class="space-y-6">
    <!-- 4 Metrik Ringkas Audit Trail -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Rekaman Audit -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Rekaman Audit</span>
                <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <x-icon name="file-text" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-slate-900">
                    {{ number_format($logs->total()) }} Jejak
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Seluruh Aktivitas Sistem</p>
            </div>
        </div>

        <!-- Card 2: Pengawasan Autentikasi -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jejak Keamanan Sesi</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="key" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-indigo-700">Autentikasi &amp; Akses</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Login, Logout, Ganti Sandi</p>
            </div>
        </div>

        <!-- Card 3: Otorisasi & Perubahan Status -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Approval &amp; SoD</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="check-circle" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-emerald-700">Persetujuan Bantuan</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Pemisahan Tugas (Dual Control)</p>
            </div>
        </div>

        <!-- Card 4: Kepatuhan Multi-Tenant -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Integritas Data</span>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <x-icon name="shield-check" class="w-4 h-4" />
                </div>
            </div>
            <div class="mt-2">
                <h3 class="text-xl font-black text-amber-800">Immutable Log</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Rekaman Permanen Terenkripsi</p>
            </div>
        </div>
    </div>

    <!-- Main Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Control & Filter Bar -->
        <div class="p-6 border-b border-slate-100 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex-1 max-w-md relative">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari deskripsi aktivitas, aksi, atau alamat IP..."
                           class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                @if ($isSuperAdmin && $organizations->isNotEmpty())
                    <select wire:model.live="selectedOrgId"
                            class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <!-- Filter Row: Action, User, Dates -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                <!-- Filter Aksi -->
                <select wire:model.live="actionFilter"
                        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Jenis Aksi</option>
                    <option value="login">Login</option>
                    <option value="logout">Logout</option>
                    <option value="create">Pencatatan Baru (Create)</option>
                    <option value="update">Perubahan Data (Update)</option>
                    <option value="delete">Penghapusan (Delete)</option>
                    <option value="approve">Persetujuan (Approve)</option>
                    <option value="verify">Verifikasi (Verify)</option>
                    <option value="review">Peninjauan (Review)</option>
                    <option value="export">Ekspor Laporan</option>
                </select>

                <!-- Filter Pengguna -->
                @if ($users->isNotEmpty())
                    <select wire:model.live="userFilter"
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500 max-w-[200px] truncate">
                        <option value="">Semua Pelaksana / Staf</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                @endif

                <!-- Filter Tanggal -->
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

                @if ($search || $actionFilter || $userFilter || $dateFrom || $dateTo)
                    <button type="button"
                            wire:click="resetFilters"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors cursor-pointer">
                        Reset Filter
                    </button>
                @endif
            </div>
        </div>

        <!-- Tabel Log Aktivitas -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <th class="py-3 px-4">Waktu &amp; Tanggal</th>
                        <th class="py-3 px-4">Aktor Pengguna</th>
                        <th class="py-3 px-4">Aksi</th>
                        <th class="py-3 px-4">Uraian Aktivitas</th>
                        <th class="py-3 px-4">IP &amp; Perangkat</th>
                        <th class="py-3 px-4 text-right">Rincian Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $actionColor = match(strtolower($log->action)) {
                                'login', 'logout' => 'bg-slate-100 text-slate-700 border-slate-200',
                                'create' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'update' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'delete' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'approve', 'verify' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'review' => 'bg-purple-50 text-purple-700 border-purple-200',
                                default => 'bg-slate-100 text-slate-800 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-mono text-slate-800 font-semibold block">{{ $log->created_at?->format('d/m/Y H:i:s') }}</span>
                                <span class="text-[10px] text-slate-400 block">{{ $log->created_at?->diffForHumans() }}</span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($log->user)
                                    <div class="flex items-center space-x-2">
                                        <div class="w-7 h-7 rounded-lg bg-brand-50 text-brand-700 font-bold text-[10px] flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($log->user->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-900 block truncate max-w-[140px]">{{ $log->user->name }}</span>
                                            <span class="text-[10px] text-slate-400 block truncate max-w-[140px]">{{ $log->user->email }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Sistem Otomatis</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border {{ $actionColor }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-700 max-w-md">
                                <p class="text-xs font-medium text-slate-900 leading-snug">{{ $log->description }}</p>
                                @if ($log->subject_type)
                                    <span class="text-[10px] text-slate-400 font-mono block mt-0.5">
                                        Target: {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-slate-500">
                                <span class="font-mono text-xs block text-slate-700 font-semibold">{{ $log->ip_address ?? '127.0.0.1' }}</span>
                                <span class="text-[10px] text-slate-400 truncate max-w-[150px] block" title="{{ $log->user_agent }}">
                                    {{ Str::limit($log->user_agent ?? 'Client Agent', 25) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                @if (!empty($log->properties))
                                    <button type="button"
                                            wire:click="openInspectModal({{ $log->id }})"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[10px] font-bold transition-colors cursor-pointer">
                                        <x-icon name="code" class="w-3.5 h-3.5" />
                                        <span>Inspeksi</span>
                                    </button>
                                @endif

                                <a href="{{ route('admin.audit-logs.show', $log) }}"
                                   class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 text-[10px] font-bold transition-colors">
                                    <x-icon name="eye" class="w-3.5 h-3.5" />
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <x-icon name="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                                <p class="font-bold text-sm text-slate-600">Tidak ada rekaman jejak audit yang sesuai filter</p>
                                <p class="text-xs text-slate-400 mt-1">Setiap aktivitas sistem, login, dan mutasi data akan tercatat di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL INSPEKSI PAYLOAD JSON PROPERTIES -->
    @if ($showInspectModal && $inspectingLog)
        <div class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="relative max-w-2xl w-full bg-slate-900 rounded-3xl overflow-hidden border border-slate-800 shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto"
                 @click.away="$wire.closeInspectModal()">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div class="flex items-center space-x-2">
                        <x-icon name="code" class="w-5 h-5 text-indigo-400" />
                        <h3 class="text-xs font-bold text-slate-200 uppercase tracking-wider">
                            Inspeksi Payload Properties - Log #{{ $inspectingLog->id }}
                        </h3>
                    </div>
                    <button type="button" wire:click="closeInspectModal" class="text-slate-400 hover:text-white">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="bg-slate-950 p-3 rounded-2xl border border-slate-800 space-y-1">
                        <p class="text-slate-300 font-bold">{{ $inspectingLog->description }}</p>
                        <p class="text-[11px] text-slate-400">
                            Aktor: <span class="text-indigo-300 font-semibold">{{ $inspectingLog->user?->name ?? 'System' }}</span> &bull; 
                            Waktu: <span class="font-mono text-slate-400">{{ $inspectingLog->created_at?->format('d/m/Y H:i:s') }}</span> &bull; 
                            IP: <span class="font-mono text-slate-400">{{ $inspectingLog->ip_address }}</span>
                        </p>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Struktur Data Perubahan (Properties JSON)</span>
                        <pre class="bg-slate-950 text-emerald-400 p-4 rounded-2xl border border-slate-800 font-mono text-[11px] overflow-x-auto leading-relaxed">{{ json_encode($inspectingLog->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>

                <div class="flex items-center justify-end pt-2 border-t border-slate-800">
                    <button type="button"
                            wire:click="closeInspectModal"
                            class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold rounded-xl transition-colors">
                        Tutup Inspeksi
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

