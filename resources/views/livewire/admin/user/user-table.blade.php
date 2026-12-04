<div class="space-y-6">
    <!-- Stat Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pengguna</span>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <x-icon name="users" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ number_format($totalUsers, 0, ',', '.') }}</div>
                <p class="text-xs text-slate-400 mt-0.5">Akun terdaftar dalam database</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Staf & Petugas</span>
                <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                    <x-icon name="shield-check" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ number_format($totalStaff, 0, ',', '.') }}</div>
                <p class="text-xs text-brand-600 font-semibold mt-0.5">Pengelola operasional yayasan</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Donatur Terdaftar</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <x-icon name="heart" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ number_format($totalDonors, 0, ',', '.') }}</div>
                <p class="text-xs text-emerald-600 font-semibold mt-0.5">Dermawan aktif berdonasi</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Penerima Bantuan</span>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <x-icon name="user-check" class="w-5 h-5" />
                </div>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900">{{ number_format($totalBeneficiaries, 0, ',', '.') }}</div>
                <p class="text-xs text-indigo-600 font-semibold mt-0.5">Mustahik & pemohon sosial</p>
            </div>
        </div>
    </div>

    <!-- Notification Alert -->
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

    <!-- Table Container Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Filter & Search Bar -->
        <div class="p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-1 flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <!-- Search -->
                <div class="relative flex-1 max-w-md">
                    <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari nama pengguna atau email..."
                           class="w-full pl-10 pr-4 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                </div>

                <!-- Role Filter -->
                <select wire:model.live="roleFilter"
                        class="px-3 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Semua Peran (Role)</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}">{{ $role->name }}</option>
                    @endforeach
                </select>

                <!-- Organization Filter (Super Admin Only) -->
                @if ($isSuperAdmin)
                    <select wire:model.live="organizationFilter"
                            class="px-3 py-2 rounded-xl text-xs sm:text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="">Semua Organisasi</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <!-- Action: Tambah Pengguna -->
            @can('users.create')
                <button type="button"
                        wire:click="openCreateModal"
                        class="inline-flex items-center space-x-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 shadow-sm transition-colors cursor-pointer shrink-0">
                    <x-icon name="user-plus" class="w-4 h-4" />
                    <span>Tambah Pengguna</span>
                </button>
            @endcan
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('name')">
                            <div class="flex items-center space-x-1">
                                <span>Pengguna</span>
                                @if ($sortField === 'name')
                                    <x-icon :name="$sortDirection === 'asc' ? 'chevron-up' : 'chevron-down'" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('email')">
                            <div class="flex items-center space-x-1">
                                <span>Email Akun</span>
                                @if ($sortField === 'email')
                                    <x-icon :name="$sortDirection === 'asc' ? 'chevron-up' : 'chevron-down'" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4">Peran (Role)</th>
                        <th class="py-3.5 px-4">Organisasi</th>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('created_at')">
                            <div class="flex items-center space-x-1">
                                <span>Terdaftar</span>
                                @if ($sortField === 'created_at')
                                    <x-icon :name="$sortDirection === 'asc' ? 'chevron-up' : 'chevron-down'" class="w-3.5 h-3.5 text-brand-600" />
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white font-bold flex items-center justify-center text-xs shadow-xs shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $user->name }}</p>
                                        @if ($user->id === auth()->id())
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold bg-brand-50 text-brand-600">Akun Anda</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 font-mono text-xs">{{ $user->email }}</td>
                            <td class="py-3.5 px-4">
                                @forelse ($user->roles as $role)
                                    @php
                                        $badgeColor = match($role->name) {
                                            'Super Admin Platform' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            'Admin Organisasi' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'Finance / Bendahara' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'Verifikator Donasi' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'Donatur' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'Penerima Bantuan' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border {{ $badgeColor }}">
                                        {{ $role->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">Tanpa Peran</span>
                                @endforelse
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                @if ($user->organization)
                                    <span class="font-medium text-slate-800">{{ $user->organization->name }}</span>
                                @else
                                    <span class="text-slate-400 italic">Platform Global</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-xs whitespace-nowrap">
                                {{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center space-x-1.5">
                                    @can('users.update')
                                        <button type="button"
                                                wire:click="openEditModal({{ $user->id }})"
                                                class="p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-slate-100 transition-colors"
                                                title="Edit Pengguna & Peran">
                                            <x-icon name="pencil" class="w-4 h-4" />
                                        </button>
                                    @endcan

                                    @can('users.delete')
                                        @if ($user->id !== auth()->id())
                                            <button type="button"
                                                    wire:click="confirmDelete({{ $user->id }})"
                                                    class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                    title="Hapus Pengguna">
                                                <x-icon name="trash-2" class="w-4 h-4" />
                                            </button>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <x-icon name="user-x" class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                                <p class="text-sm font-semibold text-slate-600">Tidak Ada Pengguna Ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau filter peran.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @if ($users->hasPages())
            <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-xs text-slate-500">
                    Menampilkan {{ $users->firstItem() }} - {{ $users->lastItem() }} dari {{ $users->total() }} pengguna
                </div>
                <div>
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Form Tambah / Edit Pengguna -->
    @if ($showUserModal)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100" @click.away="$wire.set('showUserModal', false)">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">
                        {{ $editingUserId ? 'Edit Akun Pengguna' : 'Tambah Pengguna & Staf Baru' }}
                    </h3>
                    <button type="button" wire:click="$set('showUserModal', false)" class="text-slate-400 hover:text-slate-700">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="saveUser" class="mt-4 space-y-4">
                    <!-- Nama Lengkap -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text"
                               wire:model="name"
                               placeholder="Contoh: Budi Santoso"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @error('name') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email <span class="text-rose-500">*</span></label>
                        <input type="email"
                               wire:model="email"
                               placeholder="nama@socialcare.org"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @error('email') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Peran (Role) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hak Akses / Peran (Role) <span class="text-rose-500">*</span></label>
                        <select wire:model="selectedRole"
                                class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="">Pilih Peran Pengguna</option>
                            @foreach ($roles as $role)
                                @if (!$isSuperAdmin && $role->name === 'Super Admin Platform')
                                    @continue
                                @endif
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('selectedRole') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Organisasi (Hanya tampil jika Super Admin) -->
                    @if ($isSuperAdmin)
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Organisasi Yayasan</label>
                            <select wire:model="selectedOrganizationId"
                                    class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="">Tanpa Organisasi (Platform Global / Publik)</option>
                                @foreach ($organizations as $org)
                                    <option value="{{ $org->id }}">{{ $org->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedOrganizationId') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            {{ $editingUserId ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi' }}
                            @if (!$editingUserId) <span class="text-rose-500">*</span> @endif
                        </label>
                        <input type="password"
                               wire:model="password"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @error('password') <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Konfirmasi Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ulangi Kata Sandi</label>
                        <input type="password"
                               wire:model="password_confirmation"
                               placeholder="Ulangi kata sandi"
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button type="button"
                                wire:click="$set('showUserModal', false)"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-500 shadow-md shadow-brand-500/20 transition-all cursor-pointer">
                            {{ $editingUserId ? 'Simpan Perubahan' : 'Buat Pengguna' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Konfirmasi Hapus -->
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
                    <x-icon name="trash-2" class="w-6 h-6" />
                </div>
                <h3 class="text-lg font-bold text-slate-900">Hapus Akun Pengguna?</h3>
                <p class="text-xs sm:text-sm text-slate-500 mt-2">
                    Apakah Anda yakin ingin menghapus akun <span class="font-bold text-slate-800">{{ $deletingUserName }}</span>? Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="mt-6 flex items-center justify-end space-x-3">
                    <button type="button"
                            wire:click="$set('showDeleteModal', false)"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="deleteUser"
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 shadow-md shadow-rose-500/20 transition-all cursor-pointer">
                        Ya, Hapus Pengguna
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

