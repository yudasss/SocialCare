<?php

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Memverifikasi seluruh 10 role bawaan sistem terbentuk dengan benar.
     */
    public function test_all_ten_required_roles_exist(): void
    {
        $expectedRoles = RoleEnum::values();

        $this->assertCount(10, $expectedRoles);

        foreach ($expectedRoles as $roleName) {
            $this->assertDatabaseHas('roles', [
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }
    }

    /**
     * Memverifikasi Super Admin Platform dapat mengakses endpoint khusus Super Admin.
     */
    public function test_super_admin_can_access_super_admin_endpoint(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $user->createToken('superadmin_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/test/super-admin-only');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Super Admin Access Granted',
            ]);
    }

    /**
     * Memverifikasi Donatur ditolak (403) saat mengakses endpoint Super Admin.
     */
    public function test_donatur_cannot_access_super_admin_endpoint(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);
        $token = $user->createToken('donor_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/test/super-admin-only');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Anda tidak memiliki izin/hak akses yang sesuai untuk tindakan ini.',
            ]);
    }

    /**
     * Memverifikasi Admin Organisasi dapat mengakses endpoint Admin Organisasi.
     */
    public function test_admin_organisasi_can_access_own_endpoint(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/test/admin-organisasi-only');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Admin Organisasi Access Granted',
            ]);
    }

    /**
     * Memverifikasi Petugas Sosial dapat mengakses endpoint Petugas Sosial.
     */
    public function test_petugas_sosial_can_access_social_worker_endpoint(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $user->createToken('petugas_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/test/petugas-sosial-only');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Petugas Sosial Access Granted',
            ]);
    }

    /**
     * Memverifikasi Finance dapat mengakses endpoint Finance.
     */
    public function test_finance_can_access_finance_endpoint(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::FINANCE->value);
        $token = $user->createToken('finance_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/test/finance-only');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Finance Access Granted',
            ]);
    }

    /**
     * Memverifikasi Auditor dapat mengakses endpoint Auditor.
     */
    public function test_auditor_can_access_auditor_endpoint(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::AUDITOR->value);
        $token = $user->createToken('auditor_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/test/auditor-only');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Auditor Access Granted',
            ]);
    }

    /**
     * Memverifikasi Super Admin dapat melihat daftar roles & permissions.
     */
    public function test_super_admin_can_view_roles_list(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $user->createToken('superadmin_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/roles');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'guard_name',
                        'is_system_role',
                        'permissions_count',
                        'permissions',
                    ],
                ],
            ]);
    }

    /**
     * Memverifikasi detail role spesifik dapat diambil beserta permission-nya.
     */
    public function test_super_admin_can_view_role_detail(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $user->createToken('superadmin_token')->plainTextToken;

        $role = Role::where('name', RoleEnum::AUDITOR->value)->firstOrFail();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/auth/roles/{$role->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.name', RoleEnum::AUDITOR->value)
            ->assertJsonPath('data.is_system_role', true);
    }

    /**
     * Memverifikasi Admin dapat membuat custom role baru secara dinamis.
     */
    public function test_admin_can_create_custom_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $payload = [
            'name' => 'Koordinator Lapangan Bencana',
            'permissions' => [
                PermissionEnum::PROGRAMS_VIEW->value,
                PermissionEnum::DISTRIBUTIONS_VIEW->value,
                PermissionEnum::DISTRIBUTIONS_CONFIRM->value,
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/roles', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Koordinator Lapangan Bencana')
            ->assertJsonPath('data.is_system_role', false);

        $this->assertDatabaseHas('roles', [
            'name' => 'Koordinator Lapangan Bencana',
        ]);
    }

    /**
     * Memverifikasi sistem menolak penghapusan role bawaan sistem (Protected Built-in Roles).
     */
    public function test_system_prevents_deletion_of_built_in_roles(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $superAdmin->createToken('superadmin_token')->plainTextToken;

        $role = Role::where('name', RoleEnum::SUPER_ADMIN_PLATFORM->value)->firstOrFail();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/auth/roles/{$role->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => "Role bawaan sistem 'Super Admin Platform' tidak dapat dihapus.",
            ]);

        $this->assertDatabaseHas('roles', ['name' => RoleEnum::SUPER_ADMIN_PLATFORM->value]);
    }

    /**
     * Memverifikasi sistem menolak pengubahan nama role Super Admin.
     */
    public function test_system_prevents_renaming_super_admin_role(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $superAdmin->createToken('superadmin_token')->plainTextToken;

        $role = Role::where('name', RoleEnum::SUPER_ADMIN_PLATFORM->value)->firstOrFail();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/auth/roles/{$role->id}", [
                'name' => 'Hacker Boss',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Role Super Admin Platform tidak dapat diubah.',
            ]);
    }

    /**
     * Memverifikasi custom role dapat dihapus jika tidak ada user yang terhubung.
     */
    public function test_admin_can_delete_unassigned_custom_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $customRole = Role::create(['name' => 'Temporary Volunteer', 'guard_name' => 'web']);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/auth/roles/{$customRole->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => "Role 'Temporary Volunteer' berhasil dihapus.",
            ]);

        $this->assertDatabaseMissing('roles', ['name' => 'Temporary Volunteer']);
    }

    /**
     * Memverifikasi custom role ditolak dihapus jika masih ada user yang menggunakannya.
     */
    public function test_custom_role_with_assigned_users_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $customRole = Role::create(['name' => 'Active Volunteer Leader', 'guard_name' => 'web']);
        $assignedUser = User::factory()->create();
        $assignedUser->assignRole('Active Volunteer Leader');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/auth/roles/{$customRole->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => "Role 'Active Volunteer Leader' tidak dapat dihapus karena masih ditugaskan kepada 1 pengguna.",
            ]);

        $this->assertDatabaseHas('roles', ['name' => 'Active Volunteer Leader']);
    }

    /**
     * Memverifikasi sinkronisasi permission pada custom role.
     */
    public function test_admin_can_sync_permissions_on_custom_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $customRole = Role::create(['name' => 'Mitra Kampus', 'guard_name' => 'web']);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/auth/roles/{$customRole->id}/permissions", [
                'permissions' => [
                    PermissionEnum::PROGRAMS_VIEW->value,
                    PermissionEnum::REPORTS_VIEW->value,
                ],
            ]);

        $response->assertStatus(200);
        $this->assertTrue($customRole->fresh()->hasPermissionTo(PermissionEnum::PROGRAMS_VIEW->value));
        $this->assertTrue($customRole->fresh()->hasPermissionTo(PermissionEnum::REPORTS_VIEW->value));
    }

    /**
     * Memverifikasi admin dapat memberikan dan mencabut role pada user lain.
     */
    public function test_admin_can_assign_and_remove_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);
        $adminToken = $admin->createToken('admin_token')->plainTextToken;

        $targetUser = User::factory()->create();

        // 1. Berikan role Petugas Sosial
        $assignResponse = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/auth/users/{$targetUser->id}/assign-role", [
                'role' => RoleEnum::PETUGAS_SOSIAL->value,
            ]);

        $assignResponse->assertStatus(200);
        $this->assertTrue($targetUser->fresh()->hasRole(RoleEnum::PETUGAS_SOSIAL->value));

        // 2. Cabut role Petugas Sosial
        $removeResponse = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/auth/users/{$targetUser->id}/remove-role", [
                'role' => RoleEnum::PETUGAS_SOSIAL->value,
            ]);

        $removeResponse->assertStatus(200);
        $this->assertFalse($targetUser->fresh()->hasRole(RoleEnum::PETUGAS_SOSIAL->value));
    }

    /**
     * Memverifikasi bahwa registrasi publik secara otomatis menetapkan role Donatur.
     */
    public function test_registration_assigns_donatur_role_by_default(): void
    {
        $payload = [
            'name' => 'Donatur Dermawan',
            'email' => 'dermawan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201);

        $user = User::where('email', 'dermawan@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(RoleEnum::DONATUR->value));
    }
}
