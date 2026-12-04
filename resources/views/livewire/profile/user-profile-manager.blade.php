<div class="max-w-7xl mx-auto space-y-7">
    {{-- Flash Messages --}}
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-[#ecfdf5] border border-[#a7f3d0] text-[#065f46] flex items-center justify-between text-xs sm:text-sm font-bold shadow-xs">
            <div class="flex items-center space-x-2.5">
                <x-icon name="check-circle" class="w-4 h-4 text-[#059669] shrink-0" aria-hidden="true" />
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-[#059669] hover:text-[#065f46] cursor-pointer" aria-label="Tutup pesan">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    @endif

    {{-- 1. EDITORIAL WARM IVORY PROFILE HEADER BANNER (Shared Across All 10 Roles) --}}
    <section class="relative overflow-hidden bg-[#fdfbf7] rounded-[28px] border border-[#e5dfd4] p-6 sm:p-8 shadow-sm space-y-6">
        <div class="pointer-events-none absolute -top-24 -right-20 w-72 h-72 rounded-full bg-[#efe6d6]/75" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#f4efe8]" aria-hidden="true"></div>

        {{-- Top Utility Pills --}}
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center space-x-2 min-h-[40px] px-4 py-2 rounded-full bg-white hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold shadow-2xs transition-colors">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Kembali ke Dashboard</span>
                </a>
                <a href="/"
                   class="inline-flex items-center space-x-1.5 min-h-[40px] px-4 py-2 rounded-full bg-[#f4efe8] hover:bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a] text-xs font-bold transition-colors">
                    <x-icon name="globe" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                    <span>Beranda Publik</span>
                </a>
            </div>

            <span class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a]">
                <x-icon name="shield-check" class="w-3.5 h-3.5 text-[#cf3e09]" aria-hidden="true" />
                <span>Role: {{ $roleContext['role_name'] }}</span>
            </span>
        </div>

        {{-- Identity Overview + 3 Pill Tab Switcher --}}
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center space-x-4 min-w-0">
                <div class="relative shrink-0">
                    @if ($currentAvatarUrl)
                        <img src="{{ $currentAvatarUrl }}" alt="{{ $user->name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-[#efe6d6] shadow-md">
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#cf3e09] text-white font-black text-2xl sm:text-3xl flex items-center justify-center shadow-lg shadow-[#cf3e09]/25">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                    @endif
                    <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 ring-2 ring-[#fdfbf7]" title="Akun Aktif &amp; Terverifikasi"></span>
                </div>

                <div class="min-w-0 space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#c83b07] block">
                        {{ $roleContext['eyebrow'] }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black text-[#0f172a] tracking-tight leading-tight truncate">
                        {{ $user->name }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#57534e] leading-relaxed">
                        {{ $user->email }} &bull;
                        <strong class="text-[#0f172a] font-semibold">{{ $user->organization?->name ?? 'Platform Global SocialCare' }}</strong>
                        &bull; Bergabung {{ $user->created_at?->translatedFormat('d F Y') }}
                    </p>
                </div>
            </div>

            {{-- 3 Pill Tab Switcher Buttons --}}
            <div class="flex flex-wrap items-center gap-1.5 bg-[#f4efe8] p-1.5 rounded-full border border-[#e2d8c7] shrink-0 self-start lg:self-center">
                <button type="button"
                        wire:click="setTab('profile')"
                        class="inline-flex items-center space-x-1.5 min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'profile' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70' }}">
                    <x-icon name="user" class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Biodata</span>
                </button>

                <button type="button"
                        wire:click="setTab('security')"
                        class="inline-flex items-center space-x-1.5 min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'security' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70' }}">
                    <x-icon name="lock" class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Keamanan</span>
                </button>

                <button type="button"
                        wire:click="setTab('preferences')"
                        class="inline-flex items-center space-x-1.5 min-h-[38px] px-4 py-2 rounded-full text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'preferences' ? 'bg-[#cf3e09] text-white shadow-sm' : 'text-[#57534e] hover:text-[#0f172a] hover:bg-[#efe6d6]/70' }}">
                    <x-icon name="sliders" class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Preferensi</span>
                </button>
            </div>
        </div>
    </section>

    {{-- 2. SPLIT WORKSPACE: LEFT ROLE SUMMARY SIDEBAR + RIGHT FORM PANELS --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

        {{-- LEFT SIDEBAR: Burnt-Orange Role Summary Card + Capabilities Card --}}
        <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
            {{-- Burnt-Orange Role Highlight Card --}}
            <div class="relative rounded-[28px] bg-[#cf3e09] text-white p-6 sm:p-7 shadow-xl shadow-[#cf3e09]/20 overflow-hidden space-y-5">
                <div class="pointer-events-none absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-10 w-40 h-40 rounded-full bg-[#9c2d05]/45" aria-hidden="true"></div>

                <div class="relative z-10 space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/90">Ringkasan Peran</span>
                        <span class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center shrink-0" aria-hidden="true">
                            <x-icon name="{{ $roleContext['cta_icon'] }}" class="w-4 h-4 text-white" />
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <h2 class="text-xl font-black leading-snug">{{ $roleContext['role_name'] }}</h2>
                        <p class="text-xs text-white/90 leading-relaxed">
                            {{ $roleContext['tagline'] }}
                        </p>
                    </div>

                    {{-- Profile Completeness Progress Bar --}}
                    <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-4 space-y-2">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-white/90">Kelengkapan Profil</span>
                            <span class="text-white font-black">{{ $profileCompleteness }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-white/20 overflow-hidden">
                            <div class="h-full rounded-full bg-white transition-all duration-300" style="width: {{ $profileCompleteness }}%"></div>
                        </div>
                    </div>

                    {{-- 2 Role-Specific KPI Tiles --}}
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($roleContext['stats'] as $stat)
                            <div class="bg-[#9c2d05]/65 border border-white/15 rounded-2xl p-3.5 min-w-0">
                                <span class="text-base sm:text-lg font-black block leading-tight truncate" title="{{ $stat['value'] }}">
                                    {{ $stat['value'] }}
                                </span>
                                <span class="text-[11px] text-white/90 font-semibold mt-1 block leading-snug">
                                    {{ $stat['label'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Contextual Role Action Button --}}
                    <div class="space-y-2.5 pt-1">
                        <a href="{{ $roleContext['cta_url'] }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center space-x-2 py-2.5 px-5 rounded-full bg-white hover:bg-[#fdfbf7] text-[#b83606] text-xs font-extrabold shadow-sm transition-all">
                            <span>{{ $roleContext['cta_label'] }}</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" aria-hidden="true" />
                        </a>

                        @if (! empty($roleContext['secondary_label']))
                            <a href="{{ $roleContext['secondary_url'] }}"
                               class="w-full inline-flex items-center justify-center space-x-1 text-[11px] font-bold text-white/90 hover:text-white hover:underline py-1">
                                <span>{{ $roleContext['secondary_label'] }}</span>
                                <x-icon name="chevron-right" class="w-3 h-3" aria-hidden="true" />
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Warm Ivory Account Authority & Organization Card --}}
            <div class="bg-[#fdfbf7] rounded-[24px] border border-[#e5dfd4] p-6 space-y-4">
                <h3 class="text-sm font-black text-[#0f172a] flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                        <x-icon name="award" class="w-3.5 h-3.5" />
                    </span>
                    <span>Status &amp; Otoritas Akun</span>
                </h3>

                <div class="space-y-3 text-xs text-[#57534e]">
                    <div class="flex items-start justify-between gap-2 py-2 border-b border-[#ebe4d9]">
                        <span>Naungan Organisasi</span>
                        <strong class="text-[#0f172a] font-bold text-right">{{ $user->organization?->name ?? 'Platform Global' }}</strong>
                    </div>

                    <div class="flex items-center justify-between gap-2 py-2 border-b border-[#ebe4d9]">
                        <span>Verifikasi Email</span>
                        @if ($user->email_verified_at)
                            <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]">
                                <x-icon name="check" class="w-3 h-3" aria-hidden="true" />
                                <span>Terverifikasi</span>
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                Belum Diverifikasi
                            </span>
                        @endif
                    </div>

                    <div class="pt-1 space-y-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0f172a] block">Kapabilitas Peran Aktif</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($roleContext['capabilities'] as $cap)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#efe6d6] border border-[#e2d8c7] text-[#0f172a]">
                                    {{ $cap }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        {{-- RIGHT MAIN WORKSPACE (TABS CONTENT) --}}
        <div class="lg:col-span-8 space-y-6">

            {{-- TAB 1: BIODATA & PROFIL PRIBADI --}}
            @if ($activeTab === 'profile')
                <div class="bg-white rounded-[28px] p-6 sm:p-9 border border-[#e5dfd4] shadow-sm space-y-7">
                    <div class="flex items-start space-x-3 border-b border-[#ebe4d9] pb-4">
                        <span class="w-8 h-8 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                            <x-icon name="user" class="w-4 h-4" />
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-black text-[#0f172a] uppercase tracking-wider">Identitas Pribadi &amp; Profil Pengguna</h2>
                            <p class="text-xs text-[#57534e] mt-0.5">Informasi akun ini digunakan untuk identifikasi resmi lintas modul sesuai peran {{ $roleContext['role_name'] }}.</p>
                        </div>
                    </div>

                    <form wire:submit.prevent="saveProfile" class="space-y-6">
                        {{-- Avatar Upload Box --}}
                        <div class="flex flex-col sm:flex-row sm:items-center gap-5 p-4 sm:p-5 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7]">
                            <div class="shrink-0">
                                @if ($avatar)
                                    <img src="{{ $avatar->temporaryUrl() }}" alt="Preview Avatar" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-[#f95716]/25 shadow-md">
                                @elseif ($currentAvatarUrl)
                                    <img src="{{ $currentAvatarUrl }}" alt="{{ $name }}" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-[#efe6d6] shadow-md">
                                @else
                                    <div class="w-20 h-20 rounded-2xl bg-[#cf3e09] text-white font-black text-2xl flex items-center justify-center shadow-md shadow-[#cf3e09]/20">
                                        {{ strtoupper(substr($name ?: $user->name, 0, 2)) }}
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1.5 min-w-0">
                                <label for="avatar_upload" class="block text-xs font-bold text-[#0f172a] uppercase tracking-wider">Foto Profil (Avatar)</label>
                                <input id="avatar_upload"
                                       type="file"
                                       wire:model="avatar"
                                       accept="image/jpeg,image/png,image/jpg"
                                       class="block w-full text-xs text-[#57534e] file:mr-3 file:py-2 file:px-4 file:rounded-full file:border file:border-[#e2d8c7] file:text-xs file:font-bold file:bg-[#efe6d6] file:text-[#0f172a] hover:file:bg-[#e5d6be] file:cursor-pointer">
                                <span class="text-[11px] text-[#78716c] block">Format JPG atau PNG (Maks. 2MB).</span>
                                @error('avatar') <span class="text-[11px] text-rose-600 font-bold block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="profile_name" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Nama Lengkap <span class="text-[#cf3e09]">*</span>
                                </label>
                                <input id="profile_name"
                                       type="text"
                                       wire:model="name"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('name') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="profile_email" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Alamat Email <span class="text-[#cf3e09]">*</span>
                                </label>
                                <input id="profile_email"
                                       type="email"
                                       wire:model="email"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('email') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="profile_phone" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Nomor Telepon / WhatsApp
                                </label>
                                <input id="profile_phone"
                                       type="text"
                                       wire:model="phone_number"
                                       placeholder="Contoh: 081234567890"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('phone_number') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="profile_nik" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Nomor Induk Kependudukan (NIK)
                                </label>
                                <input id="profile_nik"
                                       type="text"
                                       maxlength="16"
                                       wire:model="nik"
                                       placeholder="16 Digit NIK KTP"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-mono font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('nik') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="profile_gender" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Jenis Kelamin
                                </label>
                                <select id="profile_gender"
                                        wire:model="gender"
                                        class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="male">Laki-laki</option>
                                    <option value="female">Perempuan</option>
                                </select>
                                @error('gender') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="profile_birth_date" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Tanggal Lahir
                                </label>
                                <input id="profile_birth_date"
                                       type="date"
                                       wire:model="birth_date"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('birth_date') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="profile_address" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                Alamat Lengkap Domisili
                            </label>
                            <textarea id="profile_address"
                                      rows="2"
                                      wire:model="address"
                                      placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan..."
                                      class="w-full px-4 py-3 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all"></textarea>
                            @error('address') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="profile_city" class="block text-xs font-bold text-[#0f172a] mb-1.5">Kota / Kabupaten</label>
                                <input id="profile_city" type="text" wire:model="city" placeholder="Contoh: Jakarta Selatan" class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label for="profile_province" class="block text-xs font-bold text-[#0f172a] mb-1.5">Provinsi</label>
                                <input id="profile_province" type="text" wire:model="province" placeholder="Contoh: DKI Jakarta" class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label for="profile_postal" class="block text-xs font-bold text-[#0f172a] mb-1.5">Kode Pos</label>
                                <input id="profile_postal" type="text" wire:model="postal_code" placeholder="12345" class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-mono text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                            </div>
                        </div>

                        <div>
                            <label for="profile_bio" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                Bio Singkat / Catatan Peran
                            </label>
                            <textarea id="profile_bio"
                                      rows="2"
                                      wire:model="bio"
                                      placeholder="Ceritakan dedikasi atau catatan tugas Anda di SocialCare..."
                                      class="w-full px-4 py-3 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all"></textarea>
                            @error('bio') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-[#ebe4d9]">
                            <p class="text-[11px] text-[#57534e]">
                                Setiap perubahan tersimpan langsung ke sistem &amp; tercatat di audit log.
                            </p>
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] px-7 py-2.5 bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs sm:text-sm font-extrabold rounded-full shadow-lg shadow-[#cf3e09]/20 transition-all cursor-pointer inline-flex items-center space-x-2">
                                <x-icon name="save" class="w-4 h-4" aria-hidden="true" />
                                <span wire:loading.remove>Simpan Perubahan Biodata</span>
                                <span wire:loading>Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- TAB 2: KEAMANAN & KATA SANDI --}}
            @if ($activeTab === 'security')
                <div class="space-y-6">
                    <div class="bg-white rounded-[28px] p-6 sm:p-9 border border-[#e5dfd4] shadow-sm space-y-6">
                        <div class="flex items-start space-x-3 border-b border-[#ebe4d9] pb-4">
                            <span class="w-8 h-8 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                <x-icon name="shield-check" class="w-4 h-4" />
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-black text-[#0f172a] uppercase tracking-wider">Perbarui Kata Sandi Akun</h2>
                                <p class="text-xs text-[#57534e] mt-0.5">Gunakan minimal 8 karakter kombinasi huruf besar, kecil, angka, dan simbol untuk keamanan akun Anda.</p>
                            </div>
                        </div>

                        <form wire:submit.prevent="savePassword" class="space-y-4 max-w-lg">
                            <div>
                                <label for="sec_current_password" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Kata Sandi Saat Ini <span class="text-[#cf3e09]">*</span>
                                </label>
                                <input id="sec_current_password"
                                       type="password"
                                       wire:model="current_password"
                                       placeholder="Masukkan kata sandi lama Anda"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('current_password') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="sec_new_password" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Kata Sandi Baru <span class="text-[#cf3e09]">*</span>
                                </label>
                                <input id="sec_new_password"
                                       type="password"
                                       wire:model="new_password"
                                       placeholder="Minimal 8 karakter"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                                @error('new_password') <span class="text-[11px] text-rose-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="sec_new_password_confirmation" class="block text-xs font-bold text-[#0f172a] mb-1.5">
                                    Konfirmasi Kata Sandi Baru <span class="text-[#cf3e09]">*</span>
                                </label>
                                <input id="sec_new_password_confirmation"
                                       type="password"
                                       wire:model="new_password_confirmation"
                                       placeholder="Ulangi kata sandi baru"
                                       class="w-full min-h-[44px] px-4 py-2.5 bg-[#fdfbf7] border border-[#e2d8c7] rounded-2xl text-xs sm:text-sm font-medium text-[#0f172a] placeholder-[#78716c] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f95716] focus:border-transparent transition-all">
                            </div>

                            <div class="pt-3">
                                <button type="submit"
                                        wire:loading.attr="disabled"
                                        class="min-h-[44px] px-7 py-2.5 bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs sm:text-sm font-extrabold rounded-full shadow-lg shadow-[#cf3e09]/20 transition-all cursor-pointer inline-flex items-center space-x-2">
                                    <x-icon name="key-round" class="w-4 h-4" aria-hidden="true" />
                                    <span wire:loading.remove>Perbarui Kata Sandi</span>
                                    <span wire:loading>Memproses...</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Riwayat Sesi Login Akun --}}
                    <div class="bg-white rounded-[28px] p-6 sm:p-8 border border-[#e5dfd4] shadow-sm space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-[#ebe4d9]">
                            <div class="flex items-center space-x-2.5">
                                <span class="w-8 h-8 rounded-full bg-[#efe6d6] text-[#cf3e09] flex items-center justify-center shrink-0" aria-hidden="true">
                                    <x-icon name="clock" class="w-4 h-4" />
                                </span>
                                <h3 class="text-xs sm:text-sm font-black text-[#0f172a] uppercase tracking-wider">Riwayat Sesi Login Terakhir</h3>
                            </div>
                            <span class="text-[11px] font-bold text-[#57534e]">5 Aktivitas Terbaru</span>
                        </div>

                        <div class="overflow-x-auto rounded-2xl border border-[#ebe4d9]">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="bg-[#fdfbf7] text-[#57534e] font-bold uppercase tracking-wider text-[10px] border-b border-[#ebe4d9]">
                                        <th class="py-3 px-4">Waktu</th>
                                        <th class="py-3 px-4">Aktivitas</th>
                                        <th class="py-3 px-4">Alamat IP</th>
                                        <th class="py-3 px-4">Perangkat / Klien</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#ebe4d9]">
                                    @forelse ($loginHistory as $lh)
                                        <tr class="hover:bg-[#fdfbf7]/70 transition-colors">
                                            <td class="py-3 px-4 font-mono text-[#57534e] whitespace-nowrap">{{ $lh->created_at?->format('d/m/Y H:i') }}</td>
                                            <td class="py-3 px-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $lh->action === 'login' ? 'bg-[#ecfdf5] text-[#065f46] border border-[#a7f3d0]' : 'bg-[#efe6d6] text-[#0f172a]' }}">
                                                    {{ $lh->action }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 font-mono text-[#0f172a] font-semibold whitespace-nowrap">{{ $lh->ip_address ?? '-' }}</td>
                                            <td class="py-3 px-4 text-[#57534e] truncate max-w-xs">{{ Str::limit($lh->user_agent ?? '-', 45) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-8 text-center text-[#78716c] italic">Belum ada rekaman sesi login yang tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- TAB 3: PREFERENSI PRIVASI & NOTIFIKASI --}}
            @if ($activeTab === 'preferences')
                <div class="bg-white rounded-[28px] p-6 sm:p-9 border border-[#e5dfd4] shadow-sm space-y-6">
                    <div class="flex items-start space-x-3 border-b border-[#ebe4d9] pb-4">
                        <span class="w-8 h-8 rounded-full bg-[#cf3e09] text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                            <x-icon name="sliders" class="w-4 h-4" />
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-black text-[#0f172a] uppercase tracking-wider">Preferensi Akun &amp; Privasi Publik</h2>
                            <p class="text-xs text-[#57534e] mt-0.5">Atur opsi penyamaran identitas saat menyumbang dan saluran pemberitahuan email resmi SocialCare.</p>
                        </div>
                    </div>

                    <form wire:submit.prevent="savePreferences" class="space-y-6 max-w-2xl">
                        {{-- Anonymous Donation Default Preference --}}
                        <div class="p-4 sm:p-5 rounded-2xl bg-[#fdfbf7] border border-[#e2d8c7]">
                            <label class="flex items-start space-x-3.5 cursor-pointer">
                                <input type="checkbox"
                                       wire:model="is_anonymous_default"
                                       class="mt-1 w-4 h-4 accent-[#cf3e09] text-[#cf3e09] rounded border-[#d6c9b4] focus:ring-[#f95716]">
                                <div>
                                    <span class="text-xs sm:text-sm font-bold text-[#0f172a] block">Sembunyikan Nama Secara Default (Donasi Anonim)</span>
                                    <span class="text-xs text-[#57534e] leading-relaxed block mt-1">
                                        Jika diaktifkan, nama Anda akan otomatis ditampilkan sebagai <strong>"Hamba Allah"</strong> pada papan transparansi donasi publik untuk setiap kontribusi baru.
                                    </span>
                                </div>
                            </label>
                        </div>

                        {{-- Email Notifications Preferences --}}
                        <div class="space-y-3">
                            <span class="text-xs font-bold text-[#0f172a] uppercase tracking-wider block">Notifikasi Email Sistem</span>

                            <label class="flex items-start space-x-3.5 p-4 rounded-2xl border border-[#e2d8c7] bg-white hover:bg-[#fdfbf7] transition-colors cursor-pointer">
                                <input type="checkbox"
                                       wire:model="notify_email_donation"
                                       class="mt-1 w-4 h-4 accent-[#cf3e09] text-[#cf3e09] rounded border-[#d6c9b4] focus:ring-[#f95716]">
                                <div>
                                    <span class="text-xs sm:text-sm font-bold text-[#0f172a] block">Kirim Email Bukti &amp; Kwitansi Donasi</span>
                                    <span class="text-xs text-[#57534e] mt-0.5 block">Menerima salinan digital kwitansi resmi sesaat setelah pembayaran donasi terverifikasi.</span>
                                </div>
                            </label>

                            <label class="flex items-start space-x-3.5 p-4 rounded-2xl border border-[#e2d8c7] bg-white hover:bg-[#fdfbf7] transition-colors cursor-pointer">
                                <input type="checkbox"
                                       wire:model="notify_email_assistance"
                                       class="mt-1 w-4 h-4 accent-[#cf3e09] text-[#cf3e09] rounded border-[#d6c9b4] focus:ring-[#f95716]">
                                <div>
                                    <span class="text-xs sm:text-sm font-bold text-[#0f172a] block">Kirim Email Status Penyaluran &amp; Bantuan</span>
                                    <span class="text-xs text-[#57534e] mt-0.5 block">Menerima pembaruan ketika permohonan bantuan disetujui, disurvei, atau paket logistik diserahkan.</span>
                                </div>
                            </label>
                        </div>

                        <div class="pt-4 border-t border-[#ebe4d9] flex justify-end">
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] px-7 py-2.5 bg-[#cf3e09] hover:bg-[#b83606] text-white text-xs sm:text-sm font-extrabold rounded-full shadow-lg shadow-[#cf3e09]/20 transition-all cursor-pointer inline-flex items-center space-x-2">
                                <x-icon name="check" class="w-4 h-4" aria-hidden="true" />
                                <span wire:loading.remove>Simpan Preferensi</span>
                                <span wire:loading>Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

        </div>
    </div>
</div>
