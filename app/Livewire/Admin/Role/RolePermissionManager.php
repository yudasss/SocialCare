<?php

namespace App\Livewire\Admin\Role;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionManager extends Component
{
    // Selected Role for Detail Modal
    public ?int $selectedRoleId = null;
    public ?Role $selectedRole = null;
    public bool $showRoleModal = false;
    public array $rolePermissions = [];

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Filter
    public string $search = '';

    public function openRoleDetail(int $roleId): void
    {
        $role = Role::with('permissions')->findOrFail($roleId);
        $this->selectedRoleId = $role->id;
        $this->selectedRole = $role;
        $this->rolePermissions = $role->permissions->pluck('name')->toArray();
        $this->showRoleModal = true;
    }

    public function togglePermission(string $permissionName): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->isSuperAdmin() && ! $user->can('roles.manage')) {
            $this->feedbackMessage = 'Anda tidak memiliki hak akses untuk memodifikasi permission role.';
            $this->feedbackType = 'error';
            return;
        }

        if (! $this->selectedRoleId) return;

        $role = Role::findOrFail($this->selectedRoleId);

        // Prevent revoking all permissions from Super Admin
        if ($role->name === RoleEnum::SUPER_ADMIN_PLATFORM->value && in_array($permissionName, ['roles.manage', 'users.view'], true)) {
            $this->feedbackMessage = 'Permission esensial Super Admin tidak dapat dicabut demi integritas sistem.';
            $this->feedbackType = 'error';
            return;
        }

        if ($role->hasPermissionTo($permissionName)) {
            $role->revokePermissionTo($permissionName);
            $this->feedbackMessage = "Permission '{$permissionName}' dicabut dari role '{$role->name}'.";
        } else {
            $role->givePermissionTo($permissionName);
            $this->feedbackMessage = "Permission '{$permissionName}' diberikan ke role '{$role->name}'.";
        }

        $this->feedbackType = 'success';
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Refresh state
        $this->selectedRole = $role->load('permissions');
        $this->rolePermissions = $this->selectedRole->permissions->pluck('name')->toArray();
    }

    public function render(): View
    {
        $roles = Role::withCount(['users', 'permissions'])
            ->when(! empty($this->search), function ($q) {
                $q->where('name', 'like', '%' . trim($this->search) . '%');
            })
            ->get();

        $allPermissions = Permission::orderBy('name')->get();

        $permissionGroups = [
            'Pengguna & Peran' => [
                'users.view', 'users.create', 'users.update', 'users.delete', 'roles.manage'
            ],
            'Organisasi & Pengaturan' => [
                'organizations.view', 'organizations.manage', 'platform.settings.manage'
            ],
            'Program Penggalangan Donasi' => [
                'programs.view', 'programs.create', 'programs.update', 'programs.publish', 'programs.delete'
            ],
            'Donatur & Donasi Uang/Barang' => [
                'donors.view', 'donations.view', 'donations.create', 'donations.verify', 'donations.reject', 'donations.view_own', 'donations.receipt_download'
            ],
            'Mustahik & Permohonan Bantuan' => [
                'beneficiaries.view', 'beneficiaries.create', 'beneficiaries.update', 'beneficiaries.verify', 'beneficiaries.approve', 'beneficiaries.delete', 'applications.view', 'applications.create', 'applications.review', 'applications.apply', 'applications.view_own', 'documents.upload'
            ],
            'Survei Lapangan & Kelayakan' => [
                'surveys.conduct', 'assessments.evaluate'
            ],
            'Penyaluran Logistik & Bantuan' => [
                'distributions.view', 'distributions.create', 'distributions.confirm', 'distributions.proof_upload'
            ],
            'Keuangan & Buku Kas' => [
                'finance.view', 'finance.create', 'finance.approve'
            ],
            'Laporan & Rekaman Audit Trail' => [
                'reports.view', 'reports.export', 'audit.view'
            ],
        ];

        return view('livewire.admin.role.role-permission-manager', [
            'roles' => $roles,
            'allPermissions' => $allPermissions,
            'permissionGroups' => $permissionGroups,
            'isSuperAdmin' => Auth::user()->isSuperAdmin(),
        ]);
    }
}

