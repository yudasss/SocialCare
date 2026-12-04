<?php

namespace App\Livewire\Profile;

use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\Beneficiary;
use App\Models\Complaint;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\AuditLogService;
use App\Services\AuthService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithFileUploads;

class UserProfileManager extends Component
{
    use WithFileUploads;

    /**
     * Tab aktif: 'profile', 'security', 'preferences'.
     */
    public string $activeTab = 'profile';

    /**
     * Data Biodata Profil.
     */
    public string $name = '';
    public string $email = '';
    public string $phone_number = '';
    public string $nik = '';
    public string $gender = '';
    public string $birth_date = '';
    public string $address = '';
    public string $city = '';
    public string $province = '';
    public string $postal_code = '';
    public string $bio = '';
    public mixed $avatar = null;
    public ?string $currentAvatarUrl = null;

    /**
     * Data Pengubahan Kata Sandi.
     */
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    /**
     * Preferensi Privasi & Notifikasi.
     */
    public bool $is_anonymous_default = false;
    public bool $notify_email_donation = true;
    public bool $notify_email_assistance = true;

    public function mount(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load(['profile', 'organization']);

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;

        if ($user->profile) {
            $this->phone_number = (string) ($user->profile->phone_number ?? '');
            $this->nik = (string) ($user->profile->nik ?? '');
            $this->gender = (string) ($user->profile->gender ?? '');
            $this->birth_date = $user->profile->birth_date ? $user->profile->birth_date->format('Y-m-d') : '';
            $this->address = (string) ($user->profile->address ?? '');
            $this->city = (string) ($user->profile->city ?? '');
            $this->province = (string) ($user->profile->province ?? '');
            $this->postal_code = (string) ($user->profile->postal_code ?? '');
            $this->bio = (string) ($user->profile->bio ?? '');
            $this->is_anonymous_default = (bool) $user->profile->is_anonymous_default;
            $this->currentAvatarUrl = $user->profile->avatar_url;

            $prefs = $user->profile->preferences ?? [];
            $this->notify_email_donation = (bool) ($prefs['notify_email_donation'] ?? true);
            $this->notify_email_assistance = (bool) ($prefs['notify_email_assistance'] ?? true);
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['profile', 'security', 'preferences'], true)) {
            $this->activeTab = $tab;
            $this->resetErrorBag();
        }
    }

    public function saveProfile(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'nik' => ['nullable', 'string', 'size:16'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'avatar.max' => 'Ukuran avatar maksimal 2MB.',
        ]);

        app(AuthService::class)->updateProfile($user, [
            'name' => $this->name,
            'email' => $this->email,
        ]);

        $avatarPath = $user->profile?->avatar_path;
        if ($this->avatar instanceof UploadedFile) {
            $avatarPath = $this->avatar->store("avatars/{$user->id}", 'public');
        }

        $profile = UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'phone_number' => ! empty($this->phone_number) ? $this->phone_number : null,
                'nik' => ! empty($this->nik) ? $this->nik : null,
                'gender' => ! empty($this->gender) ? $this->gender : null,
                'birth_date' => ! empty($this->birth_date) ? $this->birth_date : null,
                'address' => ! empty($this->address) ? $this->address : null,
                'city' => ! empty($this->city) ? $this->city : null,
                'province' => ! empty($this->province) ? $this->province : null,
                'postal_code' => ! empty($this->postal_code) ? $this->postal_code : null,
                'bio' => ! empty($this->bio) ? $this->bio : null,
                'avatar_path' => $avatarPath,
            ]
        );

        $this->currentAvatarUrl = $profile->avatar_url;
        $this->avatar = null;

        app(AuditLogService::class)->log(
            'update',
            "Pengguna {$user->name} memperbarui biodata akun.",
            $user,
            ['email' => $user->email],
            $user
        );

        session()->flash('success', 'Biodata profil Anda berhasil diperbarui.');
    }

    public function savePassword(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Kata sandi saat ini tidak sesuai dengan catatan sistem.');
            return;
        }

        $user->forceFill([
            'password' => Hash::make($this->new_password),
        ])->save();

        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';

        app(AuditLogService::class)->log(
            'update',
            "Pengguna {$user->name} berhasil mengubah kata sandi akun.",
            $user,
            ['action_type' => 'password_change'],
            $user
        );

        session()->flash('success', 'Kata sandi akun Anda berhasil diperbarui.');
    }

    public function savePreferences(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'is_anonymous_default' => $this->is_anonymous_default,
                'preferences' => [
                    'notify_email_donation' => $this->notify_email_donation,
                    'notify_email_assistance' => $this->notify_email_assistance,
                ],
            ]
        );

        session()->flash('success', 'Preferensi akun berhasil disimpan.');
    }

    /**
     * Menghitung persentase kelengkapan biodata akun pengguna (0-100).
     */
    protected function calculateProfileCompleteness(): int
    {
        $fields = [
            $this->name,
            $this->email,
            $this->phone_number,
            $this->nik,
            $this->gender,
            $this->birth_date,
            $this->address,
            $this->city,
            $this->province,
            $this->bio,
        ];

        $filled = count(array_filter($fields, fn ($v) => trim((string) $v) !== ''));

        return (int) round(($filled / count($fields)) * 100);
    }

    /**
     * Menyusun metadata tampilan & ringkasan metrik sesuai masing-masing dari 10 peran pengguna.
     *
     * @return array<string, mixed>
     */
    protected function resolveRoleContext(User $user): array
    {
        $roleName = $user->getRoleNames()->first() ?? 'Member';
        $orgId = $user->organization_id;
        $isSuperAdmin = $user->isSuperAdmin() || $user->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $permissionsMap = [
            'organizations.view' => 'Kelola Organisasi',
            'organizations.manage' => 'Pengaturan Tenant',
            'platform.settings.manage' => 'Konfigurasi Global',
            'users.view' => 'Data Staf & Akun',
            'roles.manage' => 'Hak Akses RBAC',
            'programs.view' => 'Kelola Program',
            'donations.view' => 'Monitor Donasi',
            'donations.verify' => 'Verifikasi Donasi',
            'donations.view_own' => 'Donasi Pribadi',
            'beneficiaries.view' => 'Data Mustahik',
            'applications.view' => 'Permohonan Bantuan',
            'applications.view_own' => 'Lacak Bantuan',
            'applications.apply' => 'Ajukan Bantuan',
            'surveys.conduct' => 'Survei Lapangan',
            'assessments.evaluate' => 'Penilaian Kelayakan',
            'distributions.view' => 'Penyaluran Bantuan',
            'finance.view' => 'Buku Kas & Keuangan',
            'reports.view' => 'Laporan Akuntabilitas',
            'audit.view' => 'Audit Trail Sistem',
        ];

        $capabilityBadges = $user->getAllPermissions()
            ->pluck('name')
            ->map(fn ($name) => $permissionsMap[$name] ?? null)
            ->filter()
            ->unique()
            ->take(4)
            ->values()
            ->all();

        if (empty($capabilityBadges)) {
            $capabilityBadges = ['Akses Portal Terverifikasi', 'Keamanan Akun'];
        }

        return match ($roleName) {
            RoleEnum::SUPER_ADMIN_PLATFORM->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Otoritas Master Platform',
                'tagline' => 'Pengendali tata kelola multi-tenant, validasi lembaga mitra, dan pengawasan stabilitas sistem SocialCare.',
                'cta_label' => 'Kelola Organisasi',
                'cta_url' => route('admin.organizations.index'),
                'cta_icon' => 'building-2',
                'secondary_label' => 'Hak Akses RBAC',
                'secondary_url' => route('admin.roles.index'),
                'stats' => [
                    ['label' => 'Total Yayasan', 'value' => number_format(Organization::count())],
                    ['label' => 'Total Akun Aktif', 'value' => number_format(User::count())],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::ADMIN_ORGANISASI->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Administrator Yayasan',
                'tagline' => 'Penanggung jawab penuh operasional lembaga, tim pelaksana, kampanye donasi, dan penyaluran bantuan.',
                'cta_label' => 'Kelola Program',
                'cta_url' => route('admin.programs.index'),
                'cta_icon' => 'layers',
                'secondary_label' => 'Pengguna & Staf',
                'secondary_url' => route('admin.users.index'),
                'stats' => [
                    ['label' => 'Program Lembaga', 'value' => number_format(DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count())],
                    ['label' => 'Staf Terdaftar', 'value' => number_format(User::when($orgId, fn ($q) => $q->where('organization_id', $orgId))->count())],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::FINANCE->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Bendahara & Keuangan',
                'tagline' => 'Pengelola kas dana umat, otorisasi pencairan operasional, serta penjaga akuntabilitas neraca yayasan.',
                'cta_label' => 'Buka Buku Kas',
                'cta_url' => route('admin.finances.index'),
                'cta_icon' => 'wallet',
                'secondary_label' => 'Beban & Pengeluaran',
                'secondary_url' => route('admin.expenses.index'),
                'stats' => [
                    [
                        'label' => 'Dana Masuk Tercatat',
                        'value' => 'Rp ' . number_format(
                            (float) FundTransaction::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('type', 'credit_donation')->sum('amount'),
                            0,
                            ',',
                            '.'
                        ),
                    ],
                    [
                        'label' => 'Pengeluaran Pending',
                        'value' => number_format(Expense::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'pending')->count()),
                    ],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::VERIFIKATOR_DONASI->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Validasi Penerimaan Donasi',
                'tagline' => 'Pemeriksa keabsahan bukti transfer manual, penerimaan barang gudang, dan penerbitan kwitansi donatur.',
                'cta_label' => 'Antrean Verifikasi',
                'cta_url' => route('admin.donations.money'),
                'cta_icon' => 'check-circle',
                'secondary_label' => 'Logistik Barang',
                'secondary_url' => route('admin.donations.goods'),
                'stats' => [
                    ['label' => 'Donasi Pending', 'value' => number_format(Donation::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'pending')->count())],
                    ['label' => 'Diverifikasi Anda', 'value' => number_format(Donation::where('verified_by', $user->id)->where('status', 'verified')->count())],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::MANAJER_PROGRAM->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Perencana & Pengawas Program',
                'tagline' => 'Merancang kampanye penggalangan dana, memantau capaian target penghimpunan, dan evaluasi kebermanfaatan.',
                'cta_label' => 'Daftar Program',
                'cta_url' => route('admin.programs.index'),
                'cta_icon' => 'target',
                'secondary_label' => 'Pengajuan Bantuan',
                'secondary_url' => route('admin.applications.index'),
                'stats' => [
                    ['label' => 'Program Aktif', 'value' => number_format(DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'active')->count())],
                    [
                        'label' => 'Dana Terkumpul',
                        'value' => 'Rp ' . number_format(
                            (float) DonationProgram::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->sum('collected_amount'),
                            0,
                            ',',
                            '.'
                        ),
                    ],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::PETUGAS_SOSIAL->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Pendamping & Asesor Lapangan',
                'tagline' => 'Melaksanakan survei rumah tangga, verifikasi kelayakan mustahik, dan pendampingan sosial berbasis data.',
                'cta_label' => 'Survei & Penilaian',
                'cta_url' => route('admin.surveys.index'),
                'cta_icon' => 'map-pin',
                'secondary_label' => 'Data Mustahik',
                'secondary_url' => route('admin.beneficiaries.index'),
                'stats' => [
                    ['label' => 'Binaan Ditugaskan', 'value' => number_format(Beneficiary::where('assigned_to', $user->id)->count())],
                    ['label' => 'Antrean Permohonan', 'value' => number_format(AssistanceApplication::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->whereIn('status', ['submitted', 'in_review'])->count())],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::AUDITOR->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Pengawas Kepatuhan & Audit',
                'tagline' => 'Memeriksa rekam jejak transaksi immutable, audit trail perubahan sistem, serta tindak lanjut aduan publik.',
                'cta_label' => 'Buka Audit Trail',
                'cta_url' => route('admin.audit-logs.index'),
                'cta_icon' => 'file-text',
                'secondary_label' => 'Pengaduan Masuk',
                'secondary_url' => route('admin.complaints.index'),
                'stats' => [
                    ['label' => 'Rekaman Audit Log', 'value' => number_format(ActivityLog::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->count())],
                    ['label' => 'Aduan Terbuka', 'value' => number_format(Complaint::when($orgId && ! $isSuperAdmin, fn ($q) => $q->where('organization_id', $orgId))->where('status', 'submitted')->count())],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::RELAWAN->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Garda Depan Penyaluran',
                'tagline' => 'Mengantarkan paket bantuan, dana tunai, serta mengunggah dokumentasi Berita Acara Serah Terima (BAST).',
                'cta_label' => 'Tugas Penyaluran',
                'cta_url' => route('admin.distributions.index'),
                'cta_icon' => 'truck',
                'secondary_label' => 'Riwayat Program',
                'secondary_url' => route('public.programs'),
                'stats' => [
                    ['label' => 'Penyaluran Aktif', 'value' => number_format(AssistanceDistribution::where('officer_id', $user->id)->whereIn('status', ['planned', 'in_transit'])->count())],
                    ['label' => 'BAST Diselesaikan', 'value' => number_format(AssistanceDistribution::where('officer_id', $user->id)->where('status', 'completed')->count())],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::DONATUR->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Mitra Kebaikan SocialCare',
                'tagline' => 'Kelola identitas donatur, preferensi donasi anonim (Hamba Allah), serta pantau dampak kontribusi Anda.',
                'cta_label' => 'Riwayat Donasi Saya',
                'cta_url' => route('donor.donations.index'),
                'cta_icon' => 'heart',
                'secondary_label' => 'Jelajahi Program',
                'secondary_url' => route('public.programs'),
                'stats' => [
                    ['label' => 'Donasi Terverifikasi', 'value' => number_format(Donation::where('user_id', $user->id)->where('status', 'verified')->count())],
                    [
                        'label' => 'Total Kontribusi',
                        'value' => 'Rp ' . number_format(
                            (float) DonationPayment::whereHas('donation', fn ($q) => $q->where('user_id', $user->id)->where('status', 'verified'))->sum('total_amount'),
                            0,
                            ',',
                            '.'
                        ),
                    ],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
            RoleEnum::PENERIMA_BANTUAN->value => [
                'role_name' => $roleName,
                'eyebrow' => 'Peserta Layanan Sosial',
                'tagline' => 'Pastikan NIK, kontak aktif, dan alamat domisili Anda akurat untuk memperlancar survei dan penyaluran bantuan.',
                'cta_label' => 'Permohonan Saya',
                'cta_url' => route('beneficiary.applications.index'),
                'cta_icon' => 'clipboard-check',
                'secondary_label' => 'Ajukan Bantuan Baru',
                'secondary_url' => route('beneficiary.apply'),
                'stats' => [
                    [
                        'label' => 'Pengajuan Diajukan',
                        'value' => number_format(
                            ($benId = Beneficiary::where('user_id', $user->id)->value('id'))
                                ? AssistanceApplication::where('beneficiary_id', $benId)->count()
                                : 0
                        ),
                    ],
                    [
                        'label' => 'Bantuan Selesai',
                        'value' => number_format(
                            $benId
                                ? AssistanceApplication::where('beneficiary_id', $benId)->where('status', 'completed')->count()
                                : 0
                        ),
                    ],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => true,
            ],
            default => [
                'role_name' => $roleName,
                'eyebrow' => 'Akun Terverifikasi SocialCare',
                'tagline' => 'Kelola informasi akun, keamanan kata sandi, dan preferensi notifikasi pribadi Anda.',
                'cta_label' => 'Kembali ke Dashboard',
                'cta_url' => route('dashboard'),
                'cta_icon' => 'layout-dashboard',
                'secondary_label' => 'Jelajahi Program',
                'secondary_url' => route('public.programs'),
                'stats' => [
                    ['label' => 'Aktivitas Sesi', 'value' => number_format(ActivityLog::where('user_id', $user->id)->count())],
                    ['label' => 'Status Akun', 'value' => $user->email_verified_at ? 'Terverifikasi' : 'Aktif'],
                ],
                'capabilities' => $capabilityBadges,
                'show_beneficiary_shortcut' => false,
            ],
        };
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load(['profile', 'organization']);

        // Riwayat audit login terakhir pengguna ini
        $loginHistory = ActivityLog::where('user_id', $user->id)
            ->whereIn('action', ['login', 'logout'])
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('livewire.profile.user-profile-manager', [
            'user' => $user,
            'loginHistory' => $loginHistory,
            'roleContext' => $this->resolveRoleContext($user),
            'profileCompleteness' => $this->calculateProfileCompleteness(),
        ]);
    }
}

