<div class="space-y-6">
    <!-- Header Context Card -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 rounded-3xl p-6 text-white shadow-md relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center space-x-2 px-2.5 py-1 rounded-lg bg-white/10 text-brand-300 text-xs font-semibold mb-2">
                    <x-icon name="shield" class="w-3.5 h-3.5" />
                    <span>Spatie Laravel Permission & Separation of Duties (SoD)</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold tracking-tight">Matriks Hak Akses & Peran (Role & Permissions)</h2>
                <p class="text-slate-300 text-xs sm:text-sm mt-1 max-w-2xl">
                    Sistem SocialCare mendukung 10 peran baku dengan pemisahan tugas ketat (Separation of Duties) untuk mencegah konflik kepentingan antara donatur, bendahara, verifikator, surveyor, dan penerima bantuan.
                </p>
            </div>
            <div class="shrink-0 flex items-center space-x-3">
                <span class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/10 border border-white/10 text-white">
                    10 Peran Baku Aktif
                </span>
            </div>
        </div>
    </div>

    <!-- Feedback Flash -->
    @if ($feedbackMessage)
        <div class="p-4 rounded-xl flex items-center justify-between text-sm font-semibold {{ $feedbackType === 'error' ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
            <div class="flex items-center space-x-2">
                <x-icon :name="$feedbackType === 'error' ? 'alert-triangle' : 'check-circle'" class="w-5 h-5" />
                <span>{{ $feedbackMessage }}</span>
            </div>
            <button wire:click="$set('feedbackMessage', null)" class="text-slate-400 hover:text-slate-700">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    <!-- Search & Filter Bar -->
    <div class="flex items-center justify-between gap-4">
        <div class="relative max-w-xs w-full">
            <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Cari nama peran (role)..."
                   class="w-full pl-10 pr-4 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <span class="text-xs text-slate-500">
            Klik kartu role untuk menginspeksi atau mengelola hak akses permission secara detail.
        </span>
    </div>

    <!-- 10 Roles Grid Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach ($roles as $role)
            @php
                $colorConfig = match($role->name) {
                    'Super Admin Platform' => ['bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'border' => 'border-purple-200', 'icon' => 'shield-alert'],
                    'Admin Organisasi' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'border-blue-200', 'icon' => 'building-2'],
                    'Finance / Bendahara' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200', 'icon' => 'wallet'],
                    'Verifikator Donasi' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'icon' => 'check-circle'],
                    'Manajer Program' => ['bg' => 'bg-cyan-50', 'text' => 'text-cyan-700', 'border' => 'border-cyan-200', 'icon' => 'layers'],
                    'Petugas Sosial' => ['bg' => 'bg-teal-50', 'text' => 'text-teal-700', 'border' => 'border-teal-200', 'icon' => 'user-check'],
                    'Auditor' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-800', 'border' => 'border-slate-300', 'icon' => 'file-text'],
                    'Relawan' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-200', 'icon' => 'heart-handshake'],
                    'Donatur' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200', 'icon' => 'heart'],
                    'Penerima Bantuan' => ['bg' => 'bg-indigo-50', 'text' => 'text-indigo-700', 'border' => 'border-indigo-200', 'icon' => 'users'],
                    default => ['bg' => 'bg-slate-50', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'icon' => 'shield'],
                };
            @endphp

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:border-brand-300 hover:shadow-md transition-all flex flex-col justify-between group">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="w-10 h-10 rounded-xl {{ $colorConfig['bg'] }} {{ $colorConfig['text'] }} flex items-center justify-center">
                            <x-icon :name="$colorConfig['icon']" class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $colorConfig['bg'] }} {{ $colorConfig['text'] }} border {{ $colorConfig['border'] }}">
                            {{ $role->users_count }} Pengguna
                        </span>
                    </div>

                    <h3 class="text-base font-bold text-slate-900 mt-3 group-hover:text-brand-600 transition-colors">
                        {{ $role->name }}
                    </h3>

                    <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                        @switch($role->name)
                            @case('Super Admin Platform')
                                Hak akses mutlak level platform, mengelola tenant, audit, dan konfigurasi master.
                                @break
                            @case('Admin Organisasi')
                                Pengelola operasional cabang yayasan, manajemen tim staf dan program organisasi.
                                @break
                            @case('Finance / Bendahara')
                                Otorisasi pencatatan arus kas, alokasi dana, dan persetujuan pengeluaran beban kas.
                                @break
                            @case('Verifikator Donasi')
                                Audit dan verifikasi bukti transfer pembayaran donasi uang dan penerimaan logistik barang.
                                @break
                            @case('Manajer Program')
                                Perencanaan dan penerbitan kampanye program sosial dan target dana donasi.
                                @break
                            @case('Petugas Sosial')
                                Peninjauan berkas permohonan bantuan mustahik dan pelaksanaan survei kelayakan lapangan.
                                @break
                            @case('Auditor')
                                Hak pantau dan inspeksi seluruh jejak audit trail, buku kas, dan laporan akuntabilitas.
                                @break
                            @case('Relawan')
                                Petugas lapangan dalam pendistribusian logistik dan dokumentasi penyerahan bantuan (BAST).
                                @break
                            @case('Donatur')
                                Donatur publik dermawan dengan akses portal riwayat donasi dan tanda terima resmi.
                                @break
                            @case('Penerima Bantuan')
                                Mustahik penerima manfaat dengan akses pengajuan bantuan sosial dan pelacakan status.
                                @break
                            @default
                                Peran kustom terkonfigurasi pada sistem.
                        @endswitch
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-400">
                        {{ $role->permissions_count }} Permissions
                    </span>

                    <button type="button"
                            wire:click="openRoleDetail({{ $role->id }})"
                            class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-brand-600 bg-brand-50 hover:bg-brand-100 transition-colors cursor-pointer">
                        <span>Kelola Hak Akses</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal Detail Role & Permission Matrix Inspector -->
    @if ($showRoleModal && $selectedRole)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-7 shadow-2xl border border-slate-100 max-h-[90vh] flex flex-col"
                 @click.away="$wire.set('showRoleModal', false)">
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 shrink-0">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                            <x-icon name="shield-check" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-900">
                                Hak Akses: {{ $selectedRole->name }}
                            </h3>
                            <p class="text-xs text-slate-400">
                                {{ count($rolePermissions) }} Hak Akses Terpasang &bull; {{ $selectedRole->users()->count() }} Pengguna Aktif
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="$set('showRoleModal', false)" class="text-slate-400 hover:text-slate-700">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Body: Permission Groups Matrix -->
                <div class="flex-1 overflow-y-auto py-4 space-y-5 pr-1">
                    @foreach ($permissionGroups as $groupName => $perms)
                        <div class="rounded-2xl border border-slate-200/80 p-4 bg-slate-50/50">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ $groupName }}</span>
                                <span class="text-[10px] font-semibold text-slate-400">
                                    {{ count(array_intersect($perms, $rolePermissions)) }} / {{ count($perms) }} Aktif
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($perms as $perm)
                                    @php
                                        $hasPerm = in_array($perm, $rolePermissions, true);
                                    @endphp
                                    <div class="flex items-center justify-between p-2 rounded-xl border {{ $hasPerm ? 'bg-emerald-50/50 border-emerald-200 text-emerald-900' : 'bg-white border-slate-200 text-slate-500' }}">
                                        <div class="flex items-center space-x-2 min-w-0 pr-2">
                                            <span class="w-2 h-2 rounded-full shrink-0 {{ $hasPerm ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                            <span class="font-mono text-[11px] truncate" title="{{ $perm }}">{{ $perm }}</span>
                                        </div>

                                        @if ($isSuperAdmin)
                                            <button type="button"
                                                    wire:click="togglePermission('{{ $perm }}')"
                                                    class="shrink-0 px-2 py-0.5 rounded text-[10px] font-bold transition-colors cursor-pointer {{ $hasPerm ? 'bg-emerald-600 text-white hover:bg-rose-600' : 'bg-slate-200 text-slate-700 hover:bg-emerald-600 hover:text-white' }}">
                                                {{ $hasPerm ? 'Aktif' : 'Pasang' }}
                                            </button>
                                        @else
                                            <span class="text-[10px] font-bold {{ $hasPerm ? 'text-emerald-700' : 'text-slate-400' }}">
                                                {{ $hasPerm ? 'Ya' : 'Tidak' }}
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Modal Footer -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between shrink-0">
                    <span class="text-xs text-slate-400">
                        Sinkronisasi langsung dengan MySQL table `role_has_permissions`.
                    </span>
                    <button type="button"
                            wire:click="$set('showRoleModal', false)"
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

