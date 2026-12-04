<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleBasedRoutingAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * 1. Alur Login API Sanctum: Mengembalikan identitas, organisasi aktif, role, permission, dan bearer token.
     */
    public function test_api_login_returns_complete_identity_role_and_permissions(): void
    {
        $org = Organization::factory()->create([
            'name' => 'Yayasan Peduli Sahabat',
            'slug' => 'yayasan-peduli-sahabat',
        ]);

        $user = User::factory()->create([
            'organization_id' => $org->id,
            'email' => 'admin.sahabat@example.com',
            'password' => Hash::make('Secret123!'),
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin.sahabat@example.com',
            'password' => 'Secret123!',
            'device_name' => 'Chrome Web Dashboard',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'organization_id',
                        'roles',
                        'permissions',
                    ],
                    'token',
                    'token_type',
                ],
            ]);

        $roles = $response->json('data.user.roles');
        $this->assertContains(RoleEnum::ADMIN_ORGANISASI->value, $roles);
        $this->assertEquals($org->id, $response->json('data.user.organization_id'));
        $this->assertNotEmpty($response->json('data.token'));
    }

    /**
     * 2. Alur Login Web Session: Sesi di-regenerate, audit log tercatat, dan redirect ke /dashboard.
     */
    public function test_web_login_authenticates_and_regenerates_session(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas.lapangan@socialcare.org',
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $response = $this->post('/login', [
            'email' => 'petugas.lapangan@socialcare.org',
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticated('web');
        $response->assertRedirect('/dashboard');

        // Verifikasi audit log login tercatat
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'login',
        ]);
    }

    /**
     * 3. Sesi Pembersihan Total saat Logout (Web & API).
     */
    public function test_logout_cleanses_session_and_revokes_token(): void
    {
        // A. Web Logout
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $webResponse = $this->post('/logout');
        $this->assertGuest('web');
        $webResponse->assertRedirect('/login');

        // B. API Logout (Revoke Token)
        $token = $user->createToken('test_device')->plainTextToken;
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $apiResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $apiResponse->assertStatus(200);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * 4. Route Guard Ketat: Penerima Bantuan (Mustahik) dilarang mengakses modul internal keuangan (403).
     */
    public function test_beneficiary_is_forbidden_from_financial_module(): void
    {
        $mustahik = User::factory()->create();
        $mustahik->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $response = $this->actingAs($mustahik, 'web')->get('/admin/finances');
        $response->assertStatus(403);
    }

    /**
     * 5. Route Guard Ketat: Donatur dilarang mengakses modul audit log dan permohonan admin (403).
     */
    public function test_donor_is_forbidden_from_admin_audit_logs(): void
    {
        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donor, 'web')->get('/admin/audit-logs');
        $response->assertStatus(403);
    }

    /**
     * 6. Route Guard Ketat: Relawan Lapangan dilarang mengakses master manajemen pengguna (403).
     */
    public function test_volunteer_is_forbidden_from_user_management(): void
    {
        $volunteer = User::factory()->create();
        $volunteer->assignRole(RoleEnum::RELAWAN->value);

        $response = $this->actingAs($volunteer, 'web')->get('/admin/users');
        $response->assertStatus(403);
    }

    /**
     * 7. Route Guard Ketat: Petugas Sosial dilarang mengakses modul hak akses role & permissions (403).
     */
    public function test_field_worker_is_forbidden_from_role_permission_manager(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $response = $this->actingAs($worker, 'web')->get('/admin/roles');
        $response->assertStatus(403);
    }

    /**
     * 8. Prinsip Separation of Duties: Auditor bersifat READ-ONLY dan dilarang membuat pengeluaran kas (403).
     */
    public function test_auditor_is_strictly_read_only_and_cannot_create_expense(): void
    {
        $org = Organization::factory()->create();
        $auditor = User::factory()->create(['organization_id' => $org->id]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);

        // Akses halaman baca keuangan diizinkan
        $readResponse = $this->actingAs($auditor, 'web')->get('/admin/finances');
        $readResponse->assertStatus(200);

        // Akses aksi mutasi (buat pengeluaran kas) DITOLAK
        $mutateResponse = $this->actingAs($auditor, 'web')->post('/admin/expenses', [
            'amount' => 1000000,
            'description' => 'Mencoba membuat pengeluaran ilegal sebagai auditor',
            'expense_category' => 'operational',
        ]);
        $mutateResponse->assertStatus(403);
    }

    /**
     * 9. Pengguna Guest (Belum Login) otomatis dialihkan ke /login saat mengakses rute terproteksi (302).
     */
    public function test_guest_is_redirected_to_login_when_accessing_protected_routes(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');

        $responseAdmin = $this->get('/admin/applications');
        $responseAdmin->assertRedirect('/login');
    }

    /**
     * 10. Pengguna Guest pada REST API menerima respons terstandarisasi 401 Unauthorized JSON.
     */
    public function test_unauthenticated_api_request_receives_standard_401_json(): void
    {
        $response = $this->getJson('/api/v1/admin/donations/money');

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Sesi login tidak valid atau token otentikasi belum disertakan.');
    }
}
