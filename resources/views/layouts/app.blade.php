@extends('layouts.base')

@section('content')
<div class="min-h-screen bg-[#f4efe8] flex"
     x-data="{
         sidebarOpen: window.innerWidth >= 1024,
         mobileSidebarOpen: false
     }"
     @resize.window="if (window.innerWidth < 1024) { sidebarOpen = false; } else { sidebarOpen = true; }">

    <!-- Dashboard Sidebar (Desktop & Mobile Drawer) -->
    <x-dashboard-sidebar />

    <!-- Main Wrapper Area (Topbar + Page Header + Content + Mini Footer) -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Topbar Header with Breadcrumbs, Tenant, and Profile (Unified across all 10 roles) -->
        <x-dashboard-header :breadcrumbs="$breadcrumbs ?? []" />

        <!-- Main Body Content Area -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">
            <!-- Page Title Bar (If provided and not suppressed by custom hero header) -->
            @if (! ($hidePageHeader ?? false) && (isset($pageTitle) || isset($actions)))
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-black text-[#0f172a] tracking-tight">{{ $pageTitle ?? 'Dashboard' }}</h1>
                        @if (isset($pageSubtitle))
                            <p class="text-xs sm:text-sm text-[#57534e] mt-1">{{ $pageSubtitle }}</p>
                        @endif
                    </div>
                    @if (isset($actions))
                        <div class="flex items-center space-x-3 shrink-0">
                            {{ $actions }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- Main Slot or Section Content -->
            @if (isset($slot))
                {{ $slot }}
            @else
                @yield('dashboard-content')
            @endif
        </main>

        <!-- Mini Dashboard Footer -->
        <footer class="h-11 bg-[#fdfbf7] border-t border-[#e5dfd4] px-6 flex items-center justify-between text-[11px] text-[#57534e]">
            <span>&copy; {{ date('Y') }} SocialCare Platform. Terhubung ke MySQL Database.</span>
            <span class="hidden sm:inline font-medium">Multi-Tenant &amp; Separation of Duties (SoD) Active</span>
        </footer>
    </div>
</div>
@endsection
