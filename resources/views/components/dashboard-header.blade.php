@props([
    'breadcrumbs' => [],
])

<header class="h-18 bg-[#fdfbf7]/95 backdrop-blur-xs border-b border-[#e5dfd4] sticky top-0 z-20 flex items-center justify-between px-4 sm:px-6 lg:px-8 shadow-2xs"
        x-data="{ notificationsOpen: false, userMenuOpen: false }">
    <!-- Left Section: Mobile Toggle & Breadcrumbs -->
    <div class="flex items-center space-x-3 min-w-0">
        <button @click="mobileSidebarOpen = true"
                type="button"
                class="lg:hidden w-9 h-9 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] flex items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-[#f95716]"
                aria-label="Buka Menu Sidebar">
            <x-icon name="menu" class="w-4 h-4" />
        </button>

        <div class="min-w-0">
            <x-breadcrumbs :links="$breadcrumbs" />
        </div>
    </div>

    <!-- Right Section: Quick Home, Notifications Circle, User Profile Pill -->
    <div class="flex items-center space-x-2.5 sm:space-x-3 shrink-0">
        <!-- Quick Link to Public Website -->
        <a href="/" class="hidden md:inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold text-[#0f172a] hover:bg-[#efe6d6] bg-white border border-[#e2d8c7] transition-colors shadow-2xs" title="Lihat Website Publik">
            <x-icon name="globe" class="w-3.5 h-3.5 text-[#cf3e09]" />
            <span>Beranda Publik</span>
        </a>

        <!-- Search Circle Button -->
        <div class="relative" x-data="{ searchOpen: false }" @keydown.escape.window="searchOpen = false">
            <button @click="searchOpen = !searchOpen"
                    type="button"
                    :aria-expanded="searchOpen.toString()"
                    aria-label="Buka pencarian program donasi"
                    class="w-10 h-10 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] flex items-center justify-center text-[#57534e] hover:text-[#0f172a] transition-colors shadow-2xs focus-visible:outline-2 focus-visible:outline-[#cf3e09]"
                    title="Cari Program Donasi">
                <x-icon name="search" class="w-4 h-4" aria-hidden="true" />
            </button>
            <div x-show="searchOpen"
                 @click.outside="searchOpen = false"
                 x-transition
                 class="absolute right-0 mt-2 w-72 sm:w-80 bg-white rounded-2xl shadow-xl border border-[#e5dfd4] p-2.5 z-50"
                 style="display: none;">
                <form action="{{ route('public.programs') }}" method="GET" class="flex items-center gap-1.5">
                    <label for="dashboard-quick-search" class="sr-only">Cari program donasi</label>
                    <input id="dashboard-quick-search"
                           type="search"
                           name="q"
                           placeholder="Cari program sembako, beasiswa..."
                           class="flex-1 min-w-0 px-3 py-2 text-xs rounded-xl bg-[#fdfbf7] border border-[#e2d8c7] text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#cf3e09]">
                    <button type="submit"
                            aria-label="Kirim pencarian"
                            class="min-h-[36px] px-3 py-1.5 rounded-xl bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs font-bold transition-colors shrink-0">
                        Cari
                    </button>
                </form>
            </div>
        </div>

        <!-- Notification Bell Circle Dropdown -->
        <div class="relative" @click.outside="notificationsOpen = false">
            @php
                $unreadCount = auth()->check() ? auth()->user()->unreadNotifications->count() : 0;
            @endphp

            <button @click="notificationsOpen = !notificationsOpen"
                    type="button"
                    class="w-9 h-9 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] flex items-center justify-center text-[#57534e] hover:text-[#0f172a] relative transition-colors shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#f95716]"
                    title="Notifikasi Sistem">
                <x-icon name="bell" class="w-4 h-4" />
                @if ($unreadCount > 0)
                    <span class="absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-[#cf3e09] ring-2 ring-white"></span>
                @endif
            </button>

            <!-- Notifications Panel -->
            <div x-show="notificationsOpen"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-3xl shadow-xl border border-[#e5dfd4] py-3 z-50"
                 style="display: none;">
                <div class="px-4 pb-2 border-b border-[#ebe4d9] flex items-center justify-between">
                    <h4 class="text-xs font-bold text-[#0f172a] uppercase tracking-wider">Notifikasi Sistem</h4>
                    <span class="text-[10px] font-bold text-[#b83606] bg-[#efe6d6] px-2 py-0.5 rounded-full border border-[#e2d8c7]">
                        {{ $unreadCount }} Baru
                    </span>
                </div>

                <div class="max-h-72 overflow-y-auto divide-y divide-[#ebe4d9] px-2 py-1 text-xs text-[#57534e]">
                    @if (auth()->check() && auth()->user()->notifications->isNotEmpty())
                        @foreach (auth()->user()->notifications->take(5) as $notification)
                            <div class="p-3 hover:bg-[#fdfbf7] rounded-2xl transition-colors">
                                <p class="font-medium text-[#0f172a]">{{ $notification->data['message'] ?? 'Pembaruan aktivitas sistem' }}</p>
                                <span class="text-[10px] text-[#78716c] mt-1 block">{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    @else
                        <div class="py-6 text-center text-[#78716c]">
                            <x-icon name="bell-off" class="w-6 h-6 mx-auto mb-1 text-[#d6c9b4]" />
                            <p class="text-xs font-medium">Belum ada notifikasi baru</p>
                        </div>
                    @endif
                </div>

                <div class="pt-2 px-4 border-t border-[#ebe4d9] text-center">
                    <a href="/profile" class="text-xs font-bold text-[#cf3e09] hover:text-[#b83606] hover:underline">
                        Kelola Preferensi Notifikasi &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- User Profile Pill Dropdown Menu -->
        <div class="relative" @click.outside="userMenuOpen = false">
            <button @click="userMenuOpen = !userMenuOpen"
                    type="button"
                    class="flex items-center space-x-2 pl-1 pr-3 py-1 bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] rounded-full shadow-2xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#f95716] cursor-pointer">
                @if (auth()->check() && auth()->user()->profile?->avatar_url)
                    <img src="{{ auth()->user()->profile->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-7 h-7 rounded-full object-cover shadow-2xs">
                @else
                    <div class="w-7 h-7 rounded-full bg-[#cf3e09] text-white font-bold flex items-center justify-center text-xs shadow-2xs">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>
                @endif
                <div class="hidden sm:flex flex-col text-left">
                    <span class="text-[9px] font-bold text-[#57534e] uppercase tracking-wider leading-none">Selamat Datang</span>
                    <span class="text-xs font-bold text-[#0f172a] leading-tight truncate max-w-[120px]">
                        {{ auth()->user()->name ?? 'Pengguna' }}
                    </span>
                </div>
                <x-icon name="chevron-down" class="w-3.5 h-3.5 text-[#57534e]" />
            </button>

            <!-- Dropdown Menu Box -->
            <div x-show="userMenuOpen"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-64 bg-white rounded-3xl shadow-xl border border-[#e5dfd4] py-2.5 z-50"
                 style="display: none;">
                <div class="px-4 py-2 border-b border-[#ebe4d9] space-y-1">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#57534e]">Login Terverifikasi</p>
                    <p class="text-sm font-bold text-[#0f172a] truncate">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                    <p class="text-xs text-[#57534e] truncate">{{ auth()->user()->email ?? '-' }}</p>
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#efe6d6] text-[#b83606] border border-[#e2d8c7] mt-1">
                        Role: {{ auth()->user()->getRoleNames()->first() ?? 'Member' }}
                    </span>
                </div>

                <div class="py-1">
                    <a href="/profile" class="flex items-center space-x-2 px-4 py-2 text-xs font-semibold text-[#0f172a] hover:bg-[#fdfbf7] hover:text-[#cf3e09] transition-colors">
                        <x-icon name="user" class="w-4 h-4 text-[#cf3e09]" />
                        <span>Profil Saya</span>
                    </a>
                    <a href="/settings" class="flex items-center space-x-2 px-4 py-2 text-xs font-semibold text-[#0f172a] hover:bg-[#fdfbf7] hover:text-[#cf3e09] transition-colors">
                        <x-icon name="settings" class="w-4 h-4 text-[#cf3e09]" />
                        <span>Pengaturan Akun</span>
                    </a>
                </div>

                <div class="pt-1 border-t border-[#ebe4d9]">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center space-x-2 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                            <x-icon name="log-out" class="w-4 h-4 text-rose-500" />
                            <span>Keluar (Logout)</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

