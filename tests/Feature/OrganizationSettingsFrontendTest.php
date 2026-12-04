<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationSettingsFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk membuat Super Admin Platform terautentikasi session web.
     */
    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        return $user;
    }

    /**
     * Helper untuk membuat Admin Organisasi pada yayasan tertentu.
     */
    protected function createOrganizationAdmin(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        return $user;
    }

    /**
     * Memverifikasi pengguna tamu (guest) dialihkan ke login saat mengakses pengaturan.
     */
    public function test_guest_is_redirected_to_login_when_accessing_settings(): void
    {
        $organization = Organization::factory()->create();

        $response = $this->get(route('admin.organizations.settings', $organization));

        $response->assertRedirect(route('login'));
    }

    /**
     * Memverifikasi pengguna tanpa izin organizations.manage dilarang mengakses (403).
     */
    public function test_user_without_manage_permission_cannot_access_settings(): void
    {
        $organization = Organization::factory()->create();
        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donor)->get(route('admin.organizations.settings', $organization));

        $response->assertStatus(403);
    }

    /**
     * Memverifikasi Anti-IDOR: Admin Org A ditolak (403) saat mengakses form pengaturan Org B.
     */
    public function test_anti_idor_admin_organisasi_cannot_access_other_organization_settings(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Kasih A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan Kasih B']);

        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)->get(route('admin.organizations.settings', $orgB));

        $response->assertStatus(403);
    }

    /**
     * Memverifikasi Admin Organisasi dapat membuka layar pengaturan organisasinya sendiri.
     */
    public function test_admin_organisasi_can_view_own_organization_settings_screen(): void
    {
        $org = Organization::factory()->create([
            'name' => 'Yayasan Harapan Bangsa',
            'email' => 'admin@harapanbangsa.org',
            'phone' => '021-77889900',
            'legal_number' => 'AHU-009988.AH.01.04.2023',
            'settings' => [
                'bank_accounts' => [
                    [
                        'bank_name' => 'Bank Mandiri',
                        'account_number' => '1270001234567',
                        'account_holder' => 'Yayasan Harapan Bangsa',
                        'branch' => 'KC Sudirman'
                    ]
                ],
                'npwp' => '01.234.567.8-012.000',
                'receipt_prefix' => 'HB-REC/'
            ]
        ]);

        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.organizations.settings', $org));

        $response->assertStatus(200);
        $response->assertSeeText('Pengaturan Organisasi: Yayasan Harapan Bangsa');
        $response->assertSee('admin@harapanbangsa.org');
        $response->assertSee('AHU-009988.AH.01.04.2023');
        $response->assertSee('Bank Mandiri');
        $response->assertSee('1270001234567');
    }

    /**
     * Memverifikasi Admin Organisasi dapat memperbarui profil, legalitas, rekening bank, dan audit log terekam.
     */
    public function test_admin_organisasi_can_update_organization_profile_legal_and_bank_accounts(): void
    {
        $org = Organization::factory()->create([
            'name' => 'Nama Lama Lembaga',
            'email' => 'lama@organisasi.org',
            'phone' => '021-11112222',
        ]);

        $admin = $this->createOrganizationAdmin($org);

        $payload = [
            'name' => 'Nama Baru Lembaga Peduli',
            'email' => 'baru@organisasi.org',
            'phone' => '081234567890',
            'address' => 'Jl. Kemanusiaan Raya No. 12',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'postal_code' => '12345',
            'legal_number' => 'AHU-554433.AH.01.04.2026',
            'settings' => [
                'npwp' => '99.888.777.6-555.000',
                'receipt_prefix' => 'NBLP-REC/',
                'receipt_header' => 'Tanda Terima Resmi NBLP'
            ],
            'bank_accounts' => [
                [
                    'bank_name' => 'Bank Syariah Indonesia',
                    'account_number' => '7123456789',
                    'account_holder' => 'Nama Baru Lembaga Peduli',
                    'branch' => 'KCP Tebet'
                ],
                [
                    'bank_name' => 'Bank BCA',
                    'account_number' => '8881234567',
                    'account_holder' => 'Nama Baru Lembaga Peduli',
                    'branch' => 'KCU Thamrin'
                ]
            ]
        ];

        $response = $this->actingAs($admin)
            ->put(route('admin.organizations.update', $org), $payload);

        $response->assertRedirect(route('admin.organizations.settings', $org));
        $response->assertSessionHas('success');

        $org->refresh();

        $this->assertEquals('Nama Baru Lembaga Peduli', $org->name);
        $this->assertEquals('baru@organisasi.org', $org->email);
        $this->assertEquals('081234567890', $org->phone);
        $this->assertEquals('AHU-554433.AH.01.04.2026', $org->legal_number);
        $this->assertEquals('99.888.777.6-555.000', $org->getSetting('npwp'));
        $this->assertEquals('NBLP-REC/', $org->getSetting('receipt_prefix'));

        $savedBanks = $org->getSetting('bank_accounts');
        $this->assertIsArray($savedBanks);
        $this->assertCount(2, $savedBanks);
        $this->assertEquals('Bank Syariah Indonesia', $savedBanks[0]['bank_name']);
        $this->assertEquals('7123456789', $savedBanks[0]['account_number']);

        // Verifikasi audit log terekam
        $this->assertDatabaseHas('activity_logs', [
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'organization_updated',
        ]);
    }

    /**
     * Memverifikasi Anti-IDOR: Admin Org A dilarang memperbarui Org B via PUT (403 Forbidden).
     */
    public function test_anti_idor_admin_organisasi_cannot_update_other_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Organisasi Asli A']);
        $orgB = Organization::factory()->create(['name' => 'Organisasi Target B']);

        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)
            ->put(route('admin.organizations.update', $orgB), [
                'name' => 'Upaya Pembajakan Nama',
                'email' => 'hacked@target.org'
            ]);

        $response->assertStatus(403);
        $this->assertEquals('Organisasi Target B', $orgB->fresh()->name);
    }

    /**
     * Memverifikasi Admin Organisasi tidak bisa memanipulasi status organisasi (hanya Super Admin).
     */
    public function test_non_super_admin_cannot_alter_organization_status(): void
    {
        $org = Organization::factory()->create(['status' => 'active']);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)
            ->put(route('admin.organizations.update', $org), [
                'name' => $org->name,
                'email' => $org->email,
                'status' => 'suspended', // Upaya manipulasi status
            ]);

        $response->assertRedirect(route('admin.organizations.settings', $org));
        $this->assertEquals('active', $org->fresh()->status);
    }

    /**
     * Memverifikasi unggah logo baru berhasil dan tersimpan di storage.
     */
    public function test_admin_organisasi_can_upload_logo(): void
    {
        Storage::fake('public');

        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $logoFile = UploadedFile::fake()->image('yayasan-logo.png', 400, 400);

        $response = $this->actingAs($admin)
            ->put(route('admin.organizations.update', $org), [
                'name' => $org->name,
                'email' => $org->email,
                'logo' => $logoFile,
            ]);

        $response->assertRedirect(route('admin.organizations.settings', $org));
        $org->refresh();

        $this->assertNotNull($org->logo_path);
        Storage::disk('public')->assertExists($org->logo_path);
    }

    /**
     * Memverifikasi Super Admin Platform dapat mengakses dan mengubah status organisasi apapun.
     */
    public function test_super_admin_can_access_and_update_any_organization_including_status(): void
    {
        $org = Organization::factory()->create(['status' => 'pending']);
        $superAdmin = $this->createSuperAdmin();

        // 1. Akses halaman pengaturan
        $response = $this->actingAs($superAdmin)
            ->get(route('admin.organizations.settings', $org));
        $response->assertStatus(200);

        // 2. Pembaruan status menjadi aktif
        $updateResponse = $this->actingAs($superAdmin)
            ->put(route('admin.organizations.update', $org), [
                'name' => $org->name,
                'email' => $org->email,
                'status' => 'active',
            ]);

        $updateResponse->assertRedirect(route('admin.organizations.settings', $org));
        $this->assertEquals('active', $org->fresh()->status);
    }

    /**
     * Memverifikasi endpoint updateSettings khusus dapat menyimpan konfigurasi JSON.
     */
    public function test_update_settings_dedicated_endpoint(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)
            ->put(route('admin.organizations.settings.update', $org), [
                'settings' => [
                    'custom_note' => 'Catatan operasional khusus lembaga',
                    'auto_verify' => false,
                ]
            ]);

        $response->assertRedirect(route('admin.organizations.settings', $org));
        $response->assertSessionHas('success');

        $this->assertEquals('Catatan operasional khusus lembaga', $org->fresh()->getSetting('custom_note'));
        $this->assertFalse($org->fresh()->getSetting('auto_verify'));

        $this->assertDatabaseHas('activity_logs', [
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'organization_settings_updated',
        ]);
    }
}

