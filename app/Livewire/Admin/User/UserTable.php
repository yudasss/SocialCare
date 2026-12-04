<?php

namespace App\Livewire\Admin\User;

use App\Enums\RoleEnum;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class UserTable extends Component
{
    use WithPagination;

    // Filter & Search
    public string $search = '';
    public string $roleFilter = '';
    public string $organizationFilter = '';
    public int $perPage = 10;
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Flash Feedback
    public ?string $feedbackMessage = null;
    public ?string $feedbackType = null;

    // Modal Create / Edit User
    public bool $showUserModal = false;
    public ?int $editingUserId = null;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $selectedRole = '';
    public ?int $selectedOrganizationId = null;

    // Modal Delete User
    public bool $showDeleteModal = false;
    public ?int $deletingUserId = null;
    public ?string $deletingUserName = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingOrganizationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->selectedRole = RoleEnum::PETUGAS_SOSIAL->value;
        $currentUser = Auth::user();
        $this->selectedOrganizationId = $currentUser->isSuperAdmin() ? null : $currentUser->organization_id;
        $this->showUserModal = true;
    }

    public function openEditModal(int $userId): void
    {
        $this->resetValidation();
        $user = User::with('roles', 'organization')->findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->password_confirmation = '';
        $this->selectedRole = $user->roles->first()?->name ?? '';
        $this->selectedOrganizationId = $user->organization_id;
        $this->showUserModal = true;
    }

    public function saveUser(): void
    {
        $currentUser = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'selectedRole' => ['required', 'string', Rule::exists('roles', 'name')],
            'selectedOrganizationId' => [
                $this->selectedRole === RoleEnum::SUPER_ADMIN_PLATFORM->value ? 'nullable' : 'required',
                'nullable',
                'exists:organizations,id',
            ],
        ];

        if (! $this->editingUserId) {
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        } else {
            $rules['password'] = ['nullable', 'string', 'min:8', 'confirmed'];
        }

        $this->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini telah digunakan pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'selectedRole.required' => 'Peran (Role) wajib dipilih.',
            'selectedOrganizationId.required' => 'Organisasi yayasan wajib dipilih untuk staf/petugas.',
        ]);

        // Non-superadmin cannot assign Super Admin role or manage other organizations
        if (! $currentUser->isSuperAdmin()) {
            if ($this->selectedRole === RoleEnum::SUPER_ADMIN_PLATFORM->value) {
                abort(403, 'Anda tidak memiliki hak untuk memberikan hak akses Super Admin.');
            }
            $this->selectedOrganizationId = $currentUser->organization_id;
        }

        if ($this->editingUserId) {
            $user = User::findOrFail($this->editingUserId);
            $user->name = $this->name;
            $user->email = $this->email;
            $user->organization_id = $this->selectedOrganizationId;

            if (! empty($this->password)) {
                $user->password = Hash::make($this->password);
            }

            $user->save();
            $user->syncRoles([$this->selectedRole]);

            $this->feedbackMessage = "Pengguna '{$user->name}' berhasil diperbarui.";
            $this->feedbackType = 'success';
        } else {
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
                'organization_id' => $this->selectedOrganizationId,
                'email_verified_at' => now(),
            ]);

            $user->assignRole($this->selectedRole);

            $this->feedbackMessage = "Pengguna '{$user->name}' dengan peran '{$this->selectedRole}' berhasil didaftarkan.";
            $this->feedbackType = 'success';
        }

        $this->showUserModal = false;
    }

    public function confirmDelete(int $userId): void
    {
        $user = User::findOrFail($userId);

        if ($user->id === Auth::id()) {
            $this->feedbackMessage = 'Anda tidak dapat menghapus akun Anda sendiri.';
            $this->feedbackType = 'error';
            return;
        }

        if ($user->isSuperAdmin() && User::role(RoleEnum::SUPER_ADMIN_PLATFORM->value)->count() <= 1) {
            $this->feedbackMessage = 'Tidak dapat menghapus satu-satunya Super Admin pada sistem.';
            $this->feedbackType = 'error';
            return;
        }

        $this->deletingUserId = $user->id;
        $this->deletingUserName = $user->name;
        $this->showDeleteModal = true;
    }

    public function deleteUser(): void
    {
        if (! $this->deletingUserId) return;

        $user = User::findOrFail($this->deletingUserId);
        $name = $user->name;
        $user->delete();

        $this->deletingUserId = null;
        $this->deletingUserName = null;
        $this->showDeleteModal = false;

        $this->feedbackMessage = "Pengguna '{$name}' telah berhasil dihapus dari sistem.";
        $this->feedbackType = 'success';
    }

    public function render(): View
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->isSuperAdmin();

        $query = User::with(['roles', 'organization'])
            ->when(! $isSuperAdmin, function ($q) use ($currentUser) {
                $q->where('organization_id', $currentUser->organization_id);
            })
            ->when(! empty($this->search), function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when(! empty($this->roleFilter), function ($q) {
                $q->whereHas('roles', function ($sub) {
                    $sub->where('name', $this->roleFilter);
                });
            })
            ->when(! empty($this->organizationFilter) && $isSuperAdmin, function ($q) {
                $q->where('organization_id', (int) $this->organizationFilter);
            });

        // Sorting
        if (in_array($this->sortField, ['name', 'email', 'created_at'], true)) {
            $query->orderBy($this->sortField, $this->sortDirection);
        } else {
            $query->latest('id');
        }

        $users = $query->paginate($this->perPage);

        // Statistics
        $baseStatQuery = User::when(! $isSuperAdmin, fn ($q) => $q->where('organization_id', $currentUser->organization_id));
        $totalUsers = (clone $baseStatQuery)->count();
        $totalStaff = (clone $baseStatQuery)->whereHas('roles', fn ($q) => $q->whereIn('name', RoleEnum::organizationStaffRoles()))->count();
        $totalDonors = (clone $baseStatQuery)->whereHas('roles', fn ($q) => $q->where('name', RoleEnum::DONATUR->value))->count();
        $totalBeneficiaries = (clone $baseStatQuery)->whereHas('roles', fn ($q) => $q->where('name', RoleEnum::PENERIMA_BANTUAN->value))->count();

        $roles = Role::all();
        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get() : collect();

        return view('livewire.admin.user.user-table', [
            'users' => $users,
            'roles' => $roles,
            'organizations' => $organizations,
            'isSuperAdmin' => $isSuperAdmin,
            'totalUsers' => $totalUsers,
            'totalStaff' => $totalStaff,
            'totalDonors' => $totalDonors,
            'totalBeneficiaries' => $totalBeneficiaries,
        ]);
    }
}

