<!-- Mobile Off-Canvas Sidebar Backdrop -->
<div x-show="mobileSidebarOpen"
     x-transition:enter="transition-opacity ease-linear duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-300"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="mobileSidebarOpen = false"
     class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
     style="display: none;"></div>

<!-- Mobile Off-Canvas Drawer Sidebar -->
<div x-show="mobileSidebarOpen"
     x-transition:enter="transition ease-in-out duration-300 transform"
     x-transition:enter-start="-translate-x-full"
     x-transition:enter-end="translate-x-0"
     x-transition:leave="transition ease-in-out duration-300 transform"
     x-transition:leave-start="translate-x-0"
     x-transition:leave-end="-translate-x-full"
     @keydown.escape.window="mobileSidebarOpen = false"
     class="fixed inset-y-0 left-0 z-50 w-72 bg-[#fdfbf7] text-[#0f172a] border-r border-[#e5dfd4] flex flex-col lg:hidden shadow-2xl"
     style="display: none;">
    <!-- Mobile Drawer Header -->
    <div class="h-16 flex items-center justify-between px-6 bg-white border-b border-[#e5dfd4]">
        <div class="flex items-center space-x-2.5">
            <x-brand-mark class="w-9 h-9 shrink-0" aria-hidden="true" />
            <div class="flex flex-col">
                <span class="text-base font-black text-[#0f172a] tracking-tight leading-tight">SocialCare<span class="text-[#f95716]">.</span></span>
                <span class="text-[9px] font-bold text-[#c83b07] uppercase tracking-wider">{{ auth()->user()->getRoleNames()->first() ?? 'Platform' }}</span>
            </div>
        </div>
        <button type="button" @click="mobileSidebarOpen = false" aria-label="Tutup Menu Sidebar" class="p-1.5 rounded-lg text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6] transition-colors">
            <x-icon name="x" class="w-5 h-5" aria-hidden="true" />
        </button>
    </div>

    <!-- Mobile Drawer Navigation Items -->
    <nav aria-label="Navigasi Mobile" class="flex-1 overflow-y-auto px-4 py-4 space-y-1">
        @include('layouts.partials.sidebar-links')
    </nav>

    <!-- Mobile Drawer User Context Footer -->
    <a href="/profile" class="p-4 bg-white hover:bg-[#fdfbf7] border-t border-[#e5dfd4] text-[#0f172a] flex items-center space-x-3 transition-colors">
        <div class="w-9 h-9 rounded-full bg-[#cf3e09] text-white font-bold flex items-center justify-center text-sm shadow-xs shrink-0">
            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-[#0f172a] truncate">{{ auth()->user()->name ?? 'Pengguna' }}</p>
            <p class="text-xs text-[#cf3e09] font-semibold truncate">{{ auth()->user()->getRoleNames()->first() ?? 'Member' }}</p>
        </div>
    </a>
</div>

<!-- Desktop Permanent Collapsible Sidebar -->
<aside :class="sidebarOpen ? 'w-64' : 'w-20'"
       class="hidden lg:flex flex-col bg-[#fdfbf7] text-[#0f172a] border-r border-[#e5dfd4] shadow-xs transition-all duration-300 ease-in-out shrink-0 sticky top-0 h-screen z-30">
    <!-- Desktop Header -->
    <div class="h-16 flex items-center justify-between px-5 bg-white border-b border-[#e5dfd4]">
        <div class="flex items-center space-x-2.5 overflow-hidden">
            <x-brand-mark class="w-9 h-9 shrink-0" aria-hidden="true" />
            <div x-show="sidebarOpen" x-transition class="flex flex-col">
                <span class="text-base font-black text-[#0f172a] tracking-tight leading-tight">SocialCare<span class="text-[#f95716]">.</span></span>
                <span class="text-[9px] font-bold text-[#c83b07] uppercase tracking-wider">{{ auth()->user()->getRoleNames()->first() ?? 'Platform' }}</span>
            </div>
        </div>
        <button type="button"
                @click="sidebarOpen = !sidebarOpen"
                aria-label="Sembunyikan atau buka sidebar"
                class="p-1.5 rounded-lg text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6] transition-colors"
                title="Sembunyikan / Buka Sidebar">
            <x-icon name="chevrons-left" class="w-4 h-4 transition-transform duration-300" ::class="sidebarOpen ? '' : 'rotate-180'" aria-hidden="true" />
        </button>
    </div>

    <!-- Desktop Navigation Items -->
    <nav aria-label="Menu Utama" class="flex-1 overflow-y-auto px-3 py-4 space-y-1.5">
        @include('layouts.partials.sidebar-links')
    </nav>

    <!-- Desktop Sidebar Tenant Context Footer -->
    <div class="p-3 bg-white border-t border-[#e5dfd4]">
        <div x-show="sidebarOpen" class="px-3 py-2 rounded-2xl bg-[#f4efe8] border border-[#e2d8c7] text-xs">
            <div class="flex items-center space-x-2 text-[#57534e]">
                <span class="w-2 h-2 rounded-full bg-[#cf3e09] shrink-0"></span>
                <span class="font-bold text-[#0f172a] truncate">
                    {{ auth()->user()->organization->name ?? 'Platform Global' }}
                </span>
            </div>
        </div>
        <div x-show="!sidebarOpen" class="flex justify-center text-[#cf3e09] py-1" title="{{ auth()->user()->organization->name ?? 'Platform Global' }}">
            <x-icon name="check-circle" class="w-4 h-4" />
        </div>
    </div>
</aside>
