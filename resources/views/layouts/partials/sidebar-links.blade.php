@php
    $badges = $navBadges ?? [
        'pending_donations' => 0,
        'pending_applications' => 0,
        'donor_pending' => 0,
        'beneficiary_active' => 0,
    ];
    $user = auth()->user();
    $isDonor = auth()->check() && $user->hasRole(\App\Enums\RoleEnum::DONATUR->value);
    $isMustahik = auth()->check() && $user->hasRole(\App\Enums\RoleEnum::PENERIMA_BANTUAN->value);
@endphp

@if ($isDonor)
    <!-- KHUSUS DONATUR: RINGKAS & BEBAS DUPLIKASI (Profil ada di Header User Dropdown) -->
    <div class="space-y-1 py-1">
        @php
            $isHome = request()->routeIs('dashboard');
            $isPrograms = request()->is('programs*');
            $isDonations = request()->is('donor/donations*');
            $isComplaintsTrack = request()->is('complaints/track*');
            $isComplaints = request()->is('complaints*') && ! $isComplaintsTrack;
        @endphp

        <a href="/dashboard"
           title="Beranda"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isHome ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="home" class="w-4 h-4 shrink-0 {{ $isHome ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Beranda</span>
        </a>

        <a href="/programs"
           title="Program Donasi"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isPrograms ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="compass" class="w-4 h-4 shrink-0 {{ $isPrograms ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Program Donasi</span>
        </a>

        <a href="/donor/donations"
           title="Riwayat Donasi Saya"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isDonations ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <div class="flex items-center space-x-3 min-w-0">
                <x-icon name="heart" class="w-4 h-4 shrink-0 {{ $isDonations ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Riwayat Donasi</span>
            </div>
            @if (($badges['donor_pending'] ?? 0) > 0)
                <span x-show="sidebarOpen || mobileSidebarOpen" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#efe6d6] text-[#b83606] shrink-0">
                    {{ $badges['donor_pending'] }}
                </span>
            @endif
        </a>

        <a href="/complaints/track"
           title="Lacak Tiket Aduan"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isComplaintsTrack ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="layers" class="w-4 h-4 shrink-0 {{ $isComplaintsTrack ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Lacak Tiket</span>
        </a>

        <a href="/complaints"
           title="Pengaduan &amp; Aspirasi"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isComplaints ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="message-square" class="w-4 h-4 shrink-0 {{ $isComplaints ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Pengaduan</span>
        </a>
    </div>
@elseif ($isMustahik)
    <!-- KHUSUS MUSTAHIK: RINGKAS TANPA DUPLIKASI PROFIL (Profil ada di Header Dropdown, Ajukan Baru ada di Dashboard Hero) -->
    <div class="space-y-1 py-1">
        @php
            $isDashActive = request()->routeIs('dashboard');
            $isBenAppActive = request()->is('beneficiary/applications*');
            $isApplyActive = request()->is('beneficiary/apply*');
            $isComplaintsActive = request()->is('complaints*');
        @endphp

        <a href="/dashboard"
           title="Dashboard Ringkasan"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isDashActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ $isDashActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Dashboard</span>
        </a>

        <a href="/beneficiary/applications"
           title="Riwayat Pengajuan &amp; Pelacakan"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isBenAppActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <div class="flex items-center space-x-3 min-w-0">
                <x-icon name="clipboard-check" class="w-4 h-4 shrink-0 {{ $isBenAppActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Riwayat Pengajuan</span>
            </div>
            @if (($badges['beneficiary_active'] ?? 0) > 0)
                <span x-show="sidebarOpen || mobileSidebarOpen" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#efe6d6] text-[#b83606] shrink-0">
                    {{ $badges['beneficiary_active'] }}
                </span>
            @endif
        </a>

        <a href="/complaints"
           title="Pengaduan &amp; Aspirasi Layanan"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isComplaintsActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="help-circle" class="w-4 h-4 shrink-0 {{ $isComplaintsActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Pengaduan Layanan</span>
        </a>
    </div>
@else
    @php
        $canDonasiGroup = auth()->check() && ($user->can('programs.view') || $user->can('donations.view') || $user->can('donors.view'));
        $canBansosGroup = auth()->check() && ($user->can('beneficiaries.view') || $user->can('applications.view') || $user->can('distributions.view'));
        $canFinanceGroup = auth()->check() && ($user->can('finance.view') || $user->can('reports.view') || $user->can('audit.view'));
        $canAdminGroup = auth()->check() && ($user->can('organizations.view') || $user->can('users.view') || $user->can('roles.manage'));

        $visibleGroupCount = ($canDonasiGroup ? 1 : 0) + ($canBansosGroup ? 1 : 0) + ($canFinanceGroup ? 1 : 0) + ($canAdminGroup ? 1 : 0);
        $useAccordion = $visibleGroupCount >= 2;

        $isDashboardActive = request()->routeIs('dashboard');
        $isDonasiActive = request()->is('admin/programs*', 'admin/donors*', 'admin/donations*');
        $isBansosActive = request()->is('admin/beneficiaries*', 'admin/applications*', 'admin/surveys*', 'admin/distributions*', 'admin/complaints*');
        $isFinanceGroupActive = request()->is('admin/finances*', 'admin/finance', 'admin/expenses*', 'admin/reports*', 'admin/audit-logs*');
        $isAdminGroupActive = request()->is('admin/organizations*', 'admin/users*', 'admin/roles*');

        $initialGroup = match(true) {
            $isDonasiActive => 'donasi',
            $isBansosActive => 'bansos',
            $isFinanceGroupActive => 'keuangan',
            $isAdminGroupActive => 'admin',
            default => '',
        };
    @endphp

    <div class="space-y-1.5 py-1" x-data="{ openGroup: '{{ $initialGroup }}' }">
        <!-- Utama: Dashboard -->
        <a href="/dashboard"
           title="Dashboard Ringkasan"
           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isDashboardActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-medium' }}">
            <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ $isDashboardActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Dashboard</span>
        </a>

        <!-- Grup 1: Penggalangan & Donasi -->
        @if ($canDonasiGroup)
            @if ($useAccordion)
                <div class="pt-1">
                    <button type="button"
                            @click="if (!sidebarOpen && window.innerWidth >= 1024) { sidebarOpen = true; openGroup = 'donasi'; } else { openGroup = (openGroup === 'donasi' ? '' : 'donasi'); }"
                            :aria-expanded="(openGroup === 'donasi').toString()"
                            title="Penggalangan &amp; Donasi"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isDonasiActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-semibold' }}">
                        <div class="flex items-center space-x-3 min-w-0">
                            <x-icon name="heart-handshake" class="w-4 h-4 shrink-0 {{ $isDonasiActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
                            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Donasi &amp; Program</span>
                        </div>
                        <div x-show="sidebarOpen || mobileSidebarOpen" class="flex items-center space-x-1.5 shrink-0">
                            @if (($badges['pending_donations'] ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#efe6d6] text-[#b83606]">
                                    {{ $badges['pending_donations'] }}
                                </span>
                            @endif
                            <x-icon name="chevron-down" class="w-3.5 h-3.5 text-[#78716c] transition-transform duration-200" ::class="openGroup === 'donasi' ? 'rotate-180 text-[#cf3e09]' : ''" aria-hidden="true" />
                        </div>
                    </button>

                    <div x-show="(sidebarOpen || mobileSidebarOpen) && openGroup === 'donasi'"
                         x-transition
                         class="mt-1 ml-4 pl-3 border-l-2 border-[#e2d8c7] space-y-1"
                         style="display: none;">
            @else
                <div class="pt-2 space-y-1">
            @endif
                        @can('programs.view')
                            @php $isProgramsActive = request()->is('admin/programs*'); @endphp
                            <a href="/admin/programs"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isProgramsActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="layers" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Program Donasi</span>
                            </a>
                        @endcan

                        @can('donors.view')
                            @php $isDonorsActive = request()->is('admin/donors*'); @endphp
                            <a href="/admin/donors"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isDonorsActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="users" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Database Donatur</span>
                            </a>
                        @endcan

                        @can('donations.view')
                            @php $isDonationsMoneyActive = request()->is('admin/donations/money*') || (request()->is('admin/donations') && !request()->is('admin/donations/goods*')); @endphp
                            <a href="/admin/donations/money"
                               class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ $isDonationsMoneyActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <x-icon name="banknote" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Donasi Uang</span>
                                </div>
                                @if (($badges['pending_donations'] ?? 0) > 0)
                                    <span x-show="sidebarOpen || mobileSidebarOpen" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#cf3e09] text-white shrink-0">
                                        {{ $badges['pending_donations'] }}
                                    </span>
                                @endif
                            </a>

                            @php $isDonationsGoodsActive = request()->is('admin/donations/goods*'); @endphp
                            <a href="/admin/donations/goods"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isDonationsGoodsActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="package" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Donasi Barang</span>
                            </a>
                        @endcan
            @if ($useAccordion)
                    </div>
                </div>
            @else
                </div>
            @endif
        @endif

        <!-- Grup 2: Bantuan Sosial -->
        @if ($canBansosGroup)
            @if ($useAccordion)
                <div class="pt-1">
                    <button type="button"
                            @click="if (!sidebarOpen && window.innerWidth >= 1024) { sidebarOpen = true; openGroup = 'bansos'; } else { openGroup = (openGroup === 'bansos' ? '' : 'bansos'); }"
                            :aria-expanded="(openGroup === 'bansos').toString()"
                            title="Bantuan Sosial"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isBansosActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-semibold' }}">
                        <div class="flex items-center space-x-3 min-w-0">
                            <x-icon name="clipboard-check" class="w-4 h-4 shrink-0 {{ $isBansosActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
                            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Bantuan Sosial</span>
                        </div>
                        <div x-show="sidebarOpen || mobileSidebarOpen" class="flex items-center space-x-1.5 shrink-0">
                            @if (($badges['pending_applications'] ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#efe6d6] text-[#b83606]">
                                    {{ $badges['pending_applications'] }}
                                </span>
                            @endif
                            <x-icon name="chevron-down" class="w-3.5 h-3.5 text-[#78716c] transition-transform duration-200" ::class="openGroup === 'bansos' ? 'rotate-180 text-[#cf3e09]' : ''" aria-hidden="true" />
                        </div>
                    </button>

                    <div x-show="(sidebarOpen || mobileSidebarOpen) && openGroup === 'bansos'"
                         x-transition
                         class="mt-1 ml-4 pl-3 border-l-2 border-[#e2d8c7] space-y-1"
                         style="display: none;">
            @else
                <div class="pt-2 space-y-1">
            @endif
                        @can('beneficiaries.view')
                            @php $isBeneficiariesActive = request()->is('admin/beneficiaries*'); @endphp
                            <a href="/admin/beneficiaries"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isBeneficiariesActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="users" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Penerima Bantuan</span>
                            </a>
                        @endcan

                        @can('applications.view')
                            @php $isApplicationsActive = request()->is('admin/applications*'); @endphp
                            <a href="/admin/applications"
                               class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ $isApplicationsActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <x-icon name="clipboard-check" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Pengajuan Bantuan</span>
                                </div>
                                @if (($badges['pending_applications'] ?? 0) > 0)
                                    <span x-show="sidebarOpen || mobileSidebarOpen" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#cf3e09] text-white shrink-0">
                                        {{ $badges['pending_applications'] }}
                                    </span>
                                @endif
                            </a>
                        @endcan

                        @if ($user->can('surveys.conduct') || $user->can('assessments.evaluate') || $user->can('applications.view') || $user->isSuperAdmin())
                            @php $isSurveysActive = request()->is('admin/surveys*'); @endphp
                            <a href="/admin/surveys"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isSurveysActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="map-pin" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Survei &amp; Penilaian</span>
                            </a>
                        @endif

                        @can('distributions.view')
                            @php $isDistributionsActive = request()->is('admin/distributions*'); @endphp
                            <a href="/admin/distributions"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isDistributionsActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="truck" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Penyaluran Bantuan</span>
                            </a>
                        @endcan

                        @if ($user->can('applications.review') || $user->can('organizations.manage') || $user->can('audit.view') || $user->isSuperAdmin())
                            @php $isComplaintsAdminActive = request()->is('admin/complaints*'); @endphp
                            <a href="/admin/complaints"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isComplaintsAdminActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="message-square" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Aspirasi &amp; Pengaduan</span>
                            </a>
                        @endif
            @if ($useAccordion)
                    </div>
                </div>
            @else
                </div>
            @endif
        @endif

        <!-- Grup 3: Keuangan & Audit -->
        @if ($canFinanceGroup)
            @if ($useAccordion)
                <div class="pt-1">
                    <button type="button"
                            @click="if (!sidebarOpen && window.innerWidth >= 1024) { sidebarOpen = true; openGroup = 'keuangan'; } else { openGroup = (openGroup === 'keuangan' ? '' : 'keuangan'); }"
                            :aria-expanded="(openGroup === 'keuangan').toString()"
                            title="Keuangan &amp; Audit"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isFinanceGroupActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-semibold' }}">
                        <div class="flex items-center space-x-3 min-w-0">
                            <x-icon name="wallet" class="w-4 h-4 shrink-0 {{ $isFinanceGroupActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
                            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Keuangan &amp; Audit</span>
                        </div>
                        <x-icon name="chevron-down" x-show="sidebarOpen || mobileSidebarOpen" class="w-3.5 h-3.5 text-[#78716c] transition-transform duration-200 shrink-0" ::class="openGroup === 'keuangan' ? 'rotate-180 text-[#cf3e09]' : ''" aria-hidden="true" />
                    </button>

                    <div x-show="(sidebarOpen || mobileSidebarOpen) && openGroup === 'keuangan'"
                         x-transition
                         class="mt-1 ml-4 pl-3 border-l-2 border-[#e2d8c7] space-y-1"
                         style="display: none;">
            @else
                <div class="pt-2 space-y-1">
            @endif
                        @can('finance.view')
                            @php $isFinanceActive = request()->is('admin/finances*') || request()->is('admin/finance'); @endphp
                            <a href="/admin/finances"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isFinanceActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="wallet" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Keuangan &amp; Kas</span>
                            </a>

                            @php $isExpensesActive = request()->is('admin/expenses*'); @endphp
                            <a href="/admin/expenses"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isExpensesActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="receipt" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Pengeluaran &amp; Beban</span>
                            </a>
                        @endcan

                        @can('reports.view')
                            @php $isReportsActive = request()->is('admin/reports*'); @endphp
                            <a href="/admin/reports"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isReportsActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="bar-chart-3" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Laporan Akuntabilitas</span>
                            </a>
                        @endcan

                        @can('audit.view')
                            @php $isAuditActive = request()->is('admin/audit-logs*'); @endphp
                            <a href="/admin/audit-logs"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isAuditActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="file-text" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Audit Trail</span>
                            </a>
                        @endcan
            @if ($useAccordion)
                    </div>
                </div>
            @else
                </div>
            @endif
        @endif

        <!-- Grup 4: Administrasi -->
        @if ($canAdminGroup)
            @if ($useAccordion)
                <div class="pt-1">
                    <button type="button"
                            @click="if (!sidebarOpen && window.innerWidth >= 1024) { sidebarOpen = true; openGroup = 'admin'; } else { openGroup = (openGroup === 'admin' ? '' : 'admin'); }"
                            :aria-expanded="(openGroup === 'admin').toString()"
                            title="Administrasi Sistem"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-sm transition-all group {{ $isAdminGroupActive ? 'bg-white border border-[#e2d8c7] text-[#0f172a] font-bold shadow-xs' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70 font-semibold' }}">
                        <div class="flex items-center space-x-3 min-w-0">
                            <x-icon name="settings" class="w-4 h-4 shrink-0 {{ $isAdminGroupActive ? 'text-[#cf3e09]' : 'text-[#78716c] group-hover:text-[#0f172a]' }}" aria-hidden="true" />
                            <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Administrasi</span>
                        </div>
                        <x-icon name="chevron-down" x-show="sidebarOpen || mobileSidebarOpen" class="w-3.5 h-3.5 text-[#78716c] transition-transform duration-200 shrink-0" ::class="openGroup === 'admin' ? 'rotate-180 text-[#cf3e09]' : ''" aria-hidden="true" />
                    </button>

                    <div x-show="(sidebarOpen || mobileSidebarOpen) && openGroup === 'admin'"
                         x-transition
                         class="mt-1 ml-4 pl-3 border-l-2 border-[#e2d8c7] space-y-1"
                         style="display: none;">
            @else
                <div class="pt-2 space-y-1">
            @endif
                        @can('organizations.view')
                            @php $isOrgActive = request()->is('admin/organizations*'); @endphp
                            <a href="/admin/organizations"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isOrgActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="building-2" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Organisasi</span>
                            </a>
                        @endcan

                        @can('users.view')
                            @php $isUsersActive = request()->is('admin/users*'); @endphp
                            <a href="/admin/users"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isUsersActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="user-check" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Pengguna &amp; Staf</span>
                            </a>
                        @endcan

                        @can('roles.manage')
                            @php $isRolesActive = request()->is('admin/roles*'); @endphp
                            <a href="/admin/roles"
                               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ $isRolesActive ? 'bg-[#efe6d6] text-[#b83606] font-bold' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/50 font-medium' }}">
                                <x-icon name="shield" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span x-show="sidebarOpen || mobileSidebarOpen" class="truncate">Role &amp; Permissions</span>
                            </a>
                        @endcan
            @if ($useAccordion)
                    </div>
                </div>
            @else
                </div>
            @endif
        @endif
    </div>
@endif
