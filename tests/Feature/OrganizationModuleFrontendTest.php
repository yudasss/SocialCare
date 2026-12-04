<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Organization\OrganizationTable;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizationModuleFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test tamu yang belum login diarahkan ke login saat mengakses daftar organisasi.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/organizations');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Test pengguna tanpa permission organizations.view dilarang mengakses (403 Forbidden).
     */
    public function test_user_without_permission_is_forbidden(): void
    {
        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donor, 'web')->get('/admin/organizations');

        $response->assertStatus(403);
    }

    /**
     * Test Super Admin dapat mengakses dan melihat seluruh organisasi di database.
     */
    public function test_super_admin_can_view_all_organizations(): void
    {
        $superAdmin = User::factory()->create(['organization_id' => null]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $org1 = Organization::create([
            'name' => 'Yayasan Amal Peduli',
            'slug' => 'yayasan-amal-peduli',
            'email' => 'amal@socialcare.org',
            'city' => 'Bandung',
            'status' => 'active',
        ]);

        $org2 = Organization::create([
            'name' => 'Lembaga Bina Umat',
            'slug' => 'lembaga-bina-umat',
            'email' => 'bina@socialcare.org',
            'city' => 'Surabaya',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($superAdmin, 'web')->get('/admin/organizations');

        $response->assertStatus(200);
        $response->assertSeeText('Direktori Organisasi & Yayasan');
        $response->assertSeeText('Yayasan Amal Peduli');
        $response->assertSeeText('Lembaga Bina Umat');
        $response->assertSeeText('Daftarkan Organisasi Baru');
    }

    /**
     * Test Admin Organisasi hanya melihat organisasinya sendiri (multi-tenant scoping).
     */
    public function test_admin_organisasi_only_sees_their_own_organization(): void
    {
        $orgA = Organization::create([
            'name' => 'Yayasan Alfa Mandiri',
            'slug' => 'yayasan-alfa-mandiri',
            'email' => 'alfa@socialcare.org',
            'city' => 'Jakarta',
            'status' => 'active',
        ]);

        $orgB = Organization::create([
            'name' => 'Yayasan Beta Sejahtera',
            'slug' => 'yayasan-beta-sejahtera',
            'email' => 'beta@socialcare.org',
            'city' => 'Medan',
            'status' => 'active',
        ]);

        $adminA = User::factory()->create(['organization_id' => $orgA->id]);
        $adminA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($adminA, 'web')->get('/admin/organizations');

        $response->assertStatus(200);
        $response->assertSeeText('Yayasan Alfa Mandiri');
        $response->assertDontSeeText('Yayasan Beta Sejahtera');
        // Admin organisasi tidak boleh melihat tombol pendaftaran organisasi platform
        $response->assertDontSeeText('Daftarkan Organisasi Baru');
    }

    /**
     * Test pencarian dan penyaringan data secara reaktif menggunakan Livewire component.
     */
    public function test_livewire_organization_table_search_and_filters(): void
    {
        $superAdmin = User::factory()->create(['organization_id' => null]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        Organization::create([
            'name' => 'Yayasan Cahaya Ummat',
            'slug' => 'yayasan-cahaya-ummat',
            'email' => 'cahaya@socialcare.org',
            'city' => 'Semarang',
            'legal_number' => 'AHU-00123.AH.01.04',
            'status' => 'active',
        ]);

        Organization::create([
            'name' => 'Komunitas Sahabat Dhuafa',
            'slug' => 'komunitas-sahabat-dhuafa',
            'email' => 'sahabat@socialcare.org',
            'city' => 'Yogyakarta',
            'legal_number' => 'AHU-00999.AH.01.04',
            'status' => 'pending',
        ]);

        // 1. Livewire rendering awal memuat kedua organisasi
        Livewire::actingAs($superAdmin)
            ->test(OrganizationTable::class)
            ->assertSee('Yayasan Cahaya Ummat')
            ->assertSee('Komunitas Sahabat Dhuafa')

            // 2. Filter berdasarkan kata kunci nama
            ->set('search', 'Cahaya')
            ->assertSee('Yayasan Cahaya Ummat')
            ->assertDontSee('Komunitas Sahabat Dhuafa')

            // 3. Filter berdasarkan kota
            ->set('search', 'Yogyakarta')
            ->assertSee('Komunitas Sahabat Dhuafa')
            ->assertDontSee('Yayasan Cahaya Ummat')

            // 4. Reset filter
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSee('Yayasan Cahaya Ummat')
            ->assertSee('Komunitas Sahabat Dhuafa')

            // 5. Filter status
            ->set('statusFilter', 'pending')
            ->assertSee('Komunitas Sahabat Dhuafa')
            ->assertDontSee('Yayasan Cahaya Ummat');
    }

    /**
     * Test pengurutan (sorting) data organisasi pada Livewire component.
     */
    public function test_livewire_organization_table_sorting(): void
    {
        $superAdmin = User::factory()->create(['organization_id' => null]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        Livewire::actingAs($superAdmin)
            ->test(OrganizationTable::class)
            ->assertSet('sortField', 'created_at')
            ->assertSet('sortDirection', 'desc')
            ->call('sortBy', 'name')
            ->assertSet('sortField', 'name')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'name')
            ->assertSet('sortDirection', 'desc');
    }
}

