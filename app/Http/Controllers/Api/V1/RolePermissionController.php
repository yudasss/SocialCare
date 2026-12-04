<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    /**
     * Menampilkan seluruh role beserta permission yang dimilikinya.
     */
    public function getRoles(): JsonResponse
    {
        $roles = Role::with('permissions')->get()->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'guard_name' => $role->guard_name,
                'is_system_role' => in_array($role->name, RoleEnum::values(), true),
                'permissions_count' => $role->permissions->count(),
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        return $this->successResponse($roles, 'Daftar role berhasil diambil.');
    }

    /**
     * Menampilkan detail spesifik dari satu role beserta permission-nya.
     */
    public function showRole(int|string $id): JsonResponse
    {
        $role = Role::with('permissions')->findOrFail($id);

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'is_system_role' => in_array($role->name, RoleEnum::values(), true),
            'permissions_count' => $role->permissions->count(),
            'permissions' => $role->permissions->pluck('name'),
            'created_at' => $role->created_at?->toIso8601String(),
            'updated_at' => $role->updated_at?->toIso8601String(),
        ], "Detail role '{$role->name}' berhasil diambil.");
    }

    /**
     * Membuat custom role baru secara dinamis.
     */
    public function storeRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.required' => 'Nama role wajib diisi.',
            'name.unique' => 'Nama role sudah terdaftar di sistem.',
            'permissions.*.exists' => 'Salah satu permission yang dipilih tidak valid.',
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        if (!empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'is_system_role' => false,
            'permissions' => $role->permissions()->pluck('name'),
        ], "Role baru '{$role->name}' berhasil dibuat.", 201);
    }

    /**
     * Memperbarui nama dan permission dari sebuah custom role.
     */
    public function updateRole(Request $request, int|string $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        // Proteksi: Super Admin Platform tidak boleh diubah namanya
        if ($role->name === RoleEnum::SUPER_ADMIN_PLATFORM->value) {
            return $this->errorResponse('Role Super Admin Platform tidak dapat diubah.', 422);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        // Cegah pengubahan nama role bawaan sistem lainnya
        if (isset($validated['name']) && $validated['name'] !== $role->name && in_array($role->name, RoleEnum::values(), true)) {
            return $this->errorResponse('Nama role bawaan sistem tidak dapat diubah namanya.', 422);
        }

        if (isset($validated['name'])) {
            $role->name = $validated['name'];
            $role->save();
        }

        if (isset($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'is_system_role' => in_array($role->name, RoleEnum::values(), true),
            'permissions' => $role->permissions()->pluck('name'),
        ], "Role '{$role->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus custom role dinamis dari sistem.
     */
    public function destroyRole(int|string $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        // Proteksi ketat: Seluruh 10 Role Bawaan Sistem DILARANG dihapus
        if (in_array($role->name, RoleEnum::values(), true)) {
            return $this->errorResponse("Role bawaan sistem '{$role->name}' tidak dapat dihapus.", 422);
        }

        // Cek apakah masih ada user yang mengemban role ini
        $userCount = \Illuminate\Support\Facades\DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where('role_id', $role->id)
            ->count();
        if ($userCount > 0) {
            return $this->errorResponse("Role '{$role->name}' tidak dapat dihapus karena masih ditugaskan kepada {$userCount} pengguna.", 422);
        }

        $roleName = $role->name;
        $role->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return $this->successResponse(null, "Role '{$roleName}' berhasil dihapus.");
    }

    /**
     * Mengatur / menyinkronkan daftar permission pada sebuah role.
     */
    public function syncRolePermissions(Request $request, int|string $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        if ($role->name === RoleEnum::SUPER_ADMIN_PLATFORM->value) {
            return $this->errorResponse('Kewenangan Super Admin Platform tidak dapat dibatasi atau diubah secara parsial.', 422);
        }

        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'permissions.required' => 'Daftar permission wajib disertakan.',
            'permissions.*.exists' => 'Salah satu permission tidak valid.',
        ]);

        $role->syncPermissions($validated['permissions']);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return $this->successResponse([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name'),
        ], "Permission untuk role '{$role->name}' berhasil diperbarui.");
    }

    /**
     * Menampilkan seluruh permission yang terdaftar di sistem.
     */
    public function getPermissions(): JsonResponse
    {
        $permissions = Permission::all()->pluck('name');

        return $this->successResponse($permissions, 'Daftar permission berhasil diambil.');
    }

    /**
     * Menugaskan role ke pengguna tertentu.
     */
    public function assignRole(Request $request, int|string $userId): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ], [
            'role.required' => 'Nama role wajib diisi.',
            'role.exists' => 'Role tidak ditemukan di sistem.',
        ]);

        $user = User::findOrFail($userId);
        $user->assignRole($request->input('role'));

        return $this->successResponse(
            new UserResource($user),
            "Role '{$request->input('role')}' berhasil diberikan kepada pengguna."
        );
    }

    /**
     * Mencabut role dari pengguna.
     */
    public function removeRole(Request $request, int|string $userId): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $user = User::findOrFail($userId);
        $user->removeRole($request->input('role'));

        return $this->successResponse(
            new UserResource($user),
            "Role '{$request->input('role')}' berhasil dicabut dari pengguna."
        );
    }
}
