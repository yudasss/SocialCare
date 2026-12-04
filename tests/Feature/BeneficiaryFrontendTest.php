<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Beneficiary\BeneficiaryTable;
use App\Models\Beneficiary;
use App\Models\BeneficiaryFamily;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BeneficiaryFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk membuat Super Admin Platform.
     */
    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        return $user;
    }

    /**
     * Helper untuk membuat Admin Organisasi.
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
     * Helper untuk membuat Petugas Sosial.
     */
    protected function createPetugasSosial(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        return $user;
    }

    /**
     * Helper untuk membuat Donatur biasa (tanpa izin admin).
     */
    protected function createRegularDonor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        return $user;
    }

    /**
     * 1. Pengguna tamu (guest) dialihkan ke halaman login saat mengakses /admin/beneficiaries.
     */
    public function test_guest_is_redirected_to_login_when_accessing_beneficiaries_page(): void
    {
        $response = $this->get(route('admin.beneficiaries.index'));
        $response->assertRedirect(route('login'));

        $responseShow = $this->get('/admin/beneficiaries/1');
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin 'beneficiaries.view' ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_beneficiaries_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.beneficiaries.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses direktori penerima manfaat.
     */
    public function test_super_admin_can_access_beneficiaries_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.beneficiaries.index'));
        $response->assertOk();
        $response->assertSeeText('Direktori Penerima Manfaat (Mustahik)');
        $response->assertSeeLivewire(BeneficiaryTable::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses direktori penerima manfaat.
     */
    public function test_admin_organisasi_can_access_beneficiaries_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.beneficiaries.index'));
        $response->assertOk();
        $response->assertSeeText('Direktori Penerima Manfaat (Mustahik)');
        $response->assertSeeLivewire(BeneficiaryTable::class);
    }

    /**
     * 5. Petugas Sosial dapat mengakses direktori penerima manfaat.
     */
    public function test_petugas_sosial_can_access_beneficiaries_page(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $response = $this->actingAs($petugas)->get(route('admin.beneficiaries.index'));
        $response->assertOk();
        $response->assertSeeText('Direktori Penerima Manfaat (Mustahik)');
        $response->assertSeeLivewire(BeneficiaryTable::class);
    }

    /**
     * 6. Isolasi multi-tenant: Admin Organisasi hanya melihat mustahik milik organisasinya sendiri.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_beneficiaries(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Kasih Ibu']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga Harapan Bangsa']);

        $adminA = $this->createOrganizationAdmin($orgA);

        $beneficiaryA = Beneficiary::factory()->create([
            'organization_id' => $orgA->id,
            'full_name' => 'Slamet Riyadi Mustahik A',
            'nik' => '3171011111110001',
        ]);

        $beneficiaryB = Beneficiary::factory()->create([
            'organization_id' => $orgB->id,
            'full_name' => 'Joko Widodo Mustahik B',
            'nik' => '3171012222220002',
        ]);

        Livewire::actingAs($adminA)
            ->test(BeneficiaryTable::class)
            ->assertSee('Slamet Riyadi Mustahik A')
            ->assertSee('3171011111110001')
            ->assertDontSee('Joko Widodo Mustahik B')
            ->assertDontSee('3171012222220002');
    }

    /**
     * 7. Super Admin dapat melihat mustahik lintas yayasan dan memfilter per organisasi.
     */
    public function test_super_admin_can_view_all_beneficiaries_and_filter_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        $superAdmin = $this->createSuperAdmin();

        $beneficiaryA = Beneficiary::factory()->create([
            'organization_id' => $orgA->id,
            'full_name' => 'Mustahik Wilayah A',
        ]);

        $beneficiaryB = Beneficiary::factory()->create([
            'organization_id' => $orgB->id,
            'full_name' => 'Mustahik Wilayah B',
        ]);

        Livewire::actingAs($superAdmin)
            ->test(BeneficiaryTable::class)
            ->assertSee('Mustahik Wilayah A')
            ->assertSee('Mustahik Wilayah B')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('Mustahik Wilayah A')
            ->assertDontSee('Mustahik Wilayah B');
    }

    /**
     * 8. Pencarian real-time berdasarkan nama, NIK, No. KK, atau kota.
     */
    public function test_livewire_can_search_by_name_nik_and_city(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $b1 = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Supriyanto Marzuki',
            'nik' => '3276019999990001',
            'city' => 'Depok',
        ]);

        $b2 = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Khadijah Alatas',
            'nik' => '3171018888880002',
            'city' => 'Jakarta Timur',
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            // Cari nama
            ->set('search', 'Supriyanto')
            ->assertSee('Supriyanto Marzuki')
            ->assertDontSee('Khadijah Alatas')
            // Cari NIK
            ->set('search', '3171018888880002')
            ->assertSee('Khadijah Alatas')
            ->assertDontSee('Supriyanto Marzuki')
            // Cari Kota
            ->set('search', 'Depok')
            ->assertSee('Supriyanto Marzuki')
            ->assertDontSee('Khadijah Alatas');
    }

    /**
     * 9. Filter berdasarkan status kelayakan (pending, verified, blacklisted).
     */
    public function test_livewire_can_filter_by_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $pending = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Mustahik Menunggu Survei',
            'status' => 'pending',
        ]);

        $verified = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Mustahik Layak Terverifikasi',
            'status' => 'verified',
        ]);

        $blacklisted = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Mustahik Daftar Hitam',
            'status' => 'blacklisted',
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            ->set('statusFilter', 'verified')
            ->assertSee('Mustahik Layak Terverifikasi')
            ->assertDontSee('Mustahik Menunggu Survei')
            ->assertDontSee('Mustahik Daftar Hitam')
            ->set('statusFilter', 'blacklisted')
            ->assertSee('Mustahik Daftar Hitam')
            ->assertDontSee('Mustahik Layak Terverifikasi');
    }

    /**
     * 10. Filter berdasarkan jenis kelamin (gender).
     */
    public function test_livewire_can_filter_by_gender(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $male = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Bapak Subur',
            'gender' => 'male',
        ]);

        $female = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Ibu Maryam',
            'gender' => 'female',
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            ->set('genderFilter', 'male')
            ->assertSee('Bapak Subur')
            ->assertDontSee('Ibu Maryam')
            ->set('genderFilter', 'female')
            ->assertSee('Ibu Maryam')
            ->assertDontSee('Bapak Subur');
    }

    /**
     * 11. Filter berdasarkan status hunian (housing_status).
     */
    public function test_livewire_can_filter_by_housing_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $rented = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Keluarga Kontrak Petakan',
            'housing_status' => 'rented',
        ]);

        $homeless = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Keluarga Tunawisma Kolong',
            'housing_status' => 'homeless',
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            ->set('housingFilter', 'rented')
            ->assertSee('Keluarga Kontrak Petakan')
            ->assertDontSee('Keluarga Tunawisma Kolong')
            ->set('housingFilter', 'homeless')
            ->assertSee('Keluarga Tunawisma Kolong')
            ->assertDontSee('Keluarga Kontrak Petakan');
    }

    /**
     * 12. Membuka dan menutup modal pratinjau cepat mustahik.
     */
    public function test_livewire_can_open_and_close_quick_view_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Mbah Marto',
            'nik' => '3276011112223334',
        ]);
        BeneficiaryFamily::create([
            'beneficiary_id' => $beneficiary->id,
            'full_name' => 'Nenek Sarinah',
            'relationship' => 'Istri',
            'gender' => 'female',
            'is_dependent' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            ->assertSet('showQuickViewModal', false)
            ->call('quickView', $beneficiary->id)
            ->assertSet('showQuickViewModal', true)
            ->assertSet('quickFullName', 'Mbah Marto')
            ->assertSet('quickNik', '3276011112223334')
            ->assertCount('quickFamilies', 1)
            ->call('closeQuickViewModal')
            ->assertSet('showQuickViewModal', false);
    }

    /**
     * 13. Admin Organisasi dapat menugaskan petugas sosial lapangan untuk mendampingi mustahik.
     */
    public function test_authorized_user_can_assign_field_worker(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $petugas = $this->createPetugasSosial($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Pak Badrun',
            'assigned_to' => null,
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            ->call('openAssignModal', $beneficiary->id)
            ->assertSet('showAssignModal', true)
            ->set('selectedWorkerId', $petugas->id)
            ->call('saveAssignWorker')
            ->assertSet('showAssignModal', false)
            ->assertSeeText('berhasil ditugaskan');

        $beneficiary->refresh();
        $this->assertEquals($petugas->id, $beneficiary->assigned_to);
    }

    /**
     * 14. Admin Organisasi dapat memperbarui status kelayakan mustahik (verified/blacklisted).
     */
    public function test_authorized_user_can_update_beneficiary_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Ibu Munaroh',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(BeneficiaryTable::class)
            ->call('openStatusModal', $beneficiary->id, 'verified')
            ->assertSet('showStatusModal', true)
            ->set('newStatus', 'verified')
            ->call('saveStatusUpdate')
            ->assertSet('showStatusModal', false)
            ->assertSeeText('berhasil diubah');

        $beneficiary->refresh();
        $this->assertEquals('verified', $beneficiary->status);
    }

    /**
     * 15. Halaman profil detail mustahik (/admin/beneficiaries/{id}) dapat diakses dengan benar.
     */
    public function test_admin_can_view_beneficiary_show_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Kakek Sanusi',
            'nik' => '3276015556667778',
        ]);
        BeneficiaryFamily::create([
            'beneficiary_id' => $beneficiary->id,
            'full_name' => 'Cucu Alif',
            'relationship' => 'Cucu',
            'gender' => 'male',
            'is_dependent' => true,
        ]);

        $response = $this->actingAs($admin)->get("/admin/beneficiaries/{$beneficiary->id}");
        $response->assertOk();
        $response->assertSeeText('Profil Mustahik: Kakek Sanusi');
        $response->assertSeeText('3276015556667778');
        $response->assertSeeText('Cucu Alif');
    }

    /**
     * 16. Anti-IDOR: Admin Organisasi A tidak dapat membuka halaman profil mustahik milik Organisasi B (404).
     */
    public function test_anti_idor_admin_cannot_access_other_organization_beneficiary_show(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $beneficiaryB = Beneficiary::factory()->create([
            'organization_id' => $orgB->id,
            'full_name' => 'Mustahik Milik Org B',
        ]);

        $response = $this->actingAs($adminA)->get("/admin/beneficiaries/{$beneficiaryB->id}");
        $response->assertStatus(404);
    }

    /**
     * 17. Anti-IDOR pada Livewire: Admin Organisasi A tidak dapat membuka modal quick view mustahik milik Organisasi B.
     */
    public function test_anti_idor_in_livewire_quick_view_modal(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $beneficiaryB = Beneficiary::factory()->create([
            'organization_id' => $orgB->id,
            'full_name' => 'Mustahik B Rahasia',
        ]);

        Livewire::actingAs($adminA)
            ->test(BeneficiaryTable::class)
            ->call('quickView', $beneficiaryB->id)
            ->assertSet('showQuickViewModal', false)
            ->assertSeeText('tidak ditemukan pada organisasi Anda');
    }
}

