<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\CreateOrganizationRequest;
use App\Http\Requests\Organization\UpdateOrganizationRequest;
use App\Http\Requests\Organization\UpdateOrganizationSettingsRequest;
use App\Models\ActivityLog;
use App\Models\AssistanceDistribution;
use App\Models\DonationPayment;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Services\AuditLogService;
use App\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    /**
     * Injeksi dependensi layanan organisasi dan audit log.
     */
    public function __construct(
        protected OrganizationService $organizationService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Menampilkan direktori daftar organisasi / yayasan multi-tenant.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Verifikasi izin akses modul organisasi
        if (! $user->can('organizations.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul organisasi.');
        }

        return view('admin.organizations.index', [
            'user' => $user,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran organisasi / yayasan baru (Khusus Super Admin).
     */
    public function create(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('organizations.manage') && ! $user->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin Platform yang berwenang mendaftarkan organisasi baru.');
        }

        return view('admin.organizations.create', [
            'user' => $user,
        ]);
    }

    /**
     * Menyimpan data pendaftaran organisasi / yayasan baru.
     */
    public function store(CreateOrganizationRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->can('organizations.manage') && ! $user->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin Platform yang berwenang mendaftarkan organisasi baru.');
        }

        $data = $request->validated();
        if (! isset($data['status'])) {
            $data['status'] = 'active';
        }

        $organization = $this->organizationService->createOrganization($data);

        // Catat aktivitas di Audit Trail
        $this->auditLogService->log(
            action: 'organization_created',
            description: "Super Admin {$user->name} mendaftarkan organisasi baru: {$organization->name}.",
            subject: $organization,
            properties: [
                'name' => $organization->name,
                'email' => $organization->email,
                'slug' => $organization->slug,
            ],
            actor: $user,
            request: $request
        );

        return redirect()->route('admin.organizations.show', $organization)
            ->with('success', "Organisasi '{$organization->name}' berhasil didaftarkan ke sistem platform.");
    }

    /**
     * Menampilkan halaman detail profil organisasi, legalitas, performa donasi, staf, dan audit log.
     */
    public function show(Request $request, Organization $organization): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // 1. Verifikasi Izin Akses Dasar
        if (! $user->can('organizations.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat profil organisasi.');
        }

        // 2. Proteksi Anti-IDOR & Isolasi Multi-Tenant:
        // Jika bukan Super Admin Platform, user hanya boleh melihat profil organisasinya sendiri
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $organization->id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat organisasi lain.');
        }

        // 3. Eager loading relasi & agregasi data riil dari MySQL
        $organization->loadCount(['users', 'programs', 'beneficiaries', 'donations']);

        // Daftar program donasi milik organisasi ini
        $programs = $organization->programs()
            ->with('category:id,name')
            ->latest('id')
            ->take(10)
            ->get();

        // Daftar staf & pengelola organisasi beserta role Spatie
        $staff = $organization->users()
            ->with('roles')
            ->latest('id')
            ->take(15)
            ->get();

        // Riwayat log aktivitas audit trail organisasi
        $activityLogs = ActivityLog::where('organization_id', $organization->id)
            ->with('user:id,name')
            ->latest('created_at')
            ->take(10)
            ->get();

        // Agregasi dana donasi uang terverifikasi
        $verifiedDonationsTotal = (float) DonationPayment::whereHas('donation', fn ($q) =>
            $q->where('organization_id', $organization->id)->where('status', 'verified')
        )->sum('total_amount');

        if ($verifiedDonationsTotal == 0) {
            $verifiedDonationsTotal = (float) FundTransaction::where('organization_id', $organization->id)
                ->where('type', 'credit_donation')
                ->sum('amount');
        }

        // Jumlah penyaluran bansos selesai
        $completedDistributionsCount = AssistanceDistribution::where('organization_id', $organization->id)
            ->where('status', 'completed')
            ->count();

        return view('admin.organizations.show', compact(
            'organization',
            'programs',
            'staff',
            'activityLogs',
            'verifiedDonationsTotal',
            'completedDistributionsCount',
            'user'
        ));
    }

    /**
     * Menampilkan formulir pengaturan profil, legalitas, rekening bank, dan preferensi organisasi.
     */
    public function settings(Request $request, Organization $organization): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // 1. Verifikasi Izin Akses Pengelolaan Organisasi
        if (! $user->can('organizations.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah pengaturan organisasi.');
        }

        // 2. Proteksi Anti-IDOR & Isolasi Multi-Tenant
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $organization->id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah pengaturan organisasi lain.');
        }

        $organization->loadCount(['users', 'programs', 'beneficiaries', 'donations']);
        $bankAccounts = $organization->getSetting('bank_accounts', []);

        return view('admin.organizations.settings', compact(
            'organization',
            'bankAccounts',
            'user'
        ));
    }

    /**
     * Memperbarui informasi profil, domisili, legalitas, logo, rekening, dan pengaturan organisasi.
     */
    public function update(UpdateOrganizationRequest $request, Organization $organization): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // 1. Verifikasi Izin Akses
        if (! $user->can('organizations.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah profil organisasi.');
        }

        // 2. Proteksi Anti-IDOR
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $organization->id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah profil organisasi lain.');
        }

        $data = $request->validated();

        // Hanya Super Admin yang berwenang mengubah status keabsahan organisasi
        if (! $user->isSuperAdmin()) {
            unset($data['status']);
        }

        // Penanganan unggah logo baru jika dikirimkan
        if ($request->hasFile('logo')) {
            $this->organizationService->updateLogo($organization, $request->file('logo'));
            unset($data['logo']);
        }

        // Penanganan rekening bank kas dan preferensi settings
        $settings = (array) $request->input('settings', []);

        if ($request->has('bank_accounts')) {
            $rawAccounts = $request->input('bank_accounts', []);
            $filteredAccounts = [];

            if (is_array($rawAccounts)) {
                foreach ($rawAccounts as $acc) {
                    if (! empty($acc['bank_name']) || ! empty($acc['account_number'])) {
                        $filteredAccounts[] = [
                            'bank_name' => trim((string) ($acc['bank_name'] ?? '')),
                            'account_number' => trim((string) ($acc['account_number'] ?? '')),
                            'account_holder' => trim((string) ($acc['account_holder'] ?? '')),
                            'branch' => trim((string) ($acc['branch'] ?? '')),
                        ];
                    }
                }
            }

            $settings['bank_accounts'] = $filteredAccounts;
        }

        if (! empty($settings)) {
            $currentSettings = $organization->settings ?? [];
            $data['settings'] = array_merge($currentSettings, $settings);
        }

        $updated = $this->organizationService->updateOrganization($organization, $data);

        // Catat aktivitas di Audit Trail
        $this->auditLogService->log(
            action: 'organization_updated',
            description: "Pengguna {$user->name} memperbarui profil dan pengaturan organisasi {$organization->name}.",
            subject: $updated,
            properties: [
                'updated_fields' => array_keys($data),
                'name' => $updated->name,
                'email' => $updated->email,
            ],
            actor: $user,
            request: $request
        );

        return redirect()->route('admin.organizations.settings', $organization)
            ->with('success', 'Profil dan pengaturan organisasi berhasil diperbarui.');
    }

    /**
     * Memperbarui konfigurasi preferensi khusus organisasi (JSON settings).
     */
    public function updateSettings(UpdateOrganizationSettingsRequest $request, Organization $organization): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // 1. Verifikasi Izin Akses
        if (! $user->can('organizations.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah pengaturan organisasi.');
        }

        // 2. Proteksi Anti-IDOR
        if (! $user->isSuperAdmin() && (int) $user->organization_id !== (int) $organization->id) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah pengaturan organisasi lain.');
        }

        $updated = $this->organizationService->updateSettings($organization, $request->validated('settings'));

        // Catat aktivitas di Audit Trail
        $this->auditLogService->log(
            action: 'organization_settings_updated',
            description: "Pengguna {$user->name} memperbarui konfigurasi preferensi khusus organisasi {$organization->name}.",
            subject: $updated,
            properties: [
                'updated_keys' => array_keys($request->validated('settings')),
            ],
            actor: $user,
            request: $request
        );

        return redirect()->route('admin.organizations.settings', $organization)
            ->with('success', 'Pengaturan khusus organisasi berhasil disimpan.');
    }
}
