<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Donor\DonorTable;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DonorFrontendTest extends TestCase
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
     * Helper untuk membuat Donatur biasa (tanpa izin admin).
     */
    protected function createRegularDonor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        return $user;
    }

    /**
     * 1. Pengguna tamu (guest) dialihkan ke halaman login saat mengakses /admin/donors.
     */
    public function test_guest_is_redirected_to_login_when_accessing_donors_page(): void
    {
        $response = $this->get(route('admin.donors.index'));
        $response->assertRedirect(route('login'));

        $responseShow = $this->get('/admin/donors/1');
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin 'donors.view' ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_donors_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.donors.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses halaman direktori donatur.
     */
    public function test_super_admin_can_access_donors_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.donors.index'));
        $response->assertOk();
        $response->assertSeeText('Direktori Donatur Terdaftar');
        $response->assertSeeLivewire(DonorTable::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses halaman direktori donatur.
     */
    public function test_admin_organisasi_can_access_donors_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.donors.index'));
        $response->assertOk();
        $response->assertSeeText('Direktori Donatur Terdaftar');
        $response->assertSeeLivewire(DonorTable::class);
    }

    /**
     * 5. Isolasi multi-tenant: Admin Organisasi hanya melihat donatur yang berdonasi ke organisasinya.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_donors(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Kasih Ibu']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga Harapan Bangsa']);

        $adminA = $this->createOrganizationAdmin($orgA);

        $donorA = User::factory()->create(['name' => 'Donatur Setia Org A', 'email' => 'donaturA@example.com']);
        $donorA->assignRole(RoleEnum::DONATUR->value);
        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'user_id' => $donorA->id,
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donationA->id]);

        $donorB = User::factory()->create(['name' => 'Donatur Eksklusif Org B', 'email' => 'donaturB@example.com']);
        $donorB->assignRole(RoleEnum::DONATUR->value);
        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'user_id' => $donorB->id,
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donationB->id]);

        Livewire::actingAs($adminA)
            ->test(DonorTable::class)
            ->assertSee('Donatur Setia Org A')
            ->assertSee('donaturA@example.com')
            ->assertDontSee('Donatur Eksklusif Org B')
            ->assertDontSee('donaturB@example.com');
    }

    /**
     * 6. Super Admin dapat melihat donatur lintas seluruh organisasi dan menyaring per organisasi.
     */
    public function test_super_admin_can_view_all_donors_and_filter_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        $superAdmin = $this->createSuperAdmin();

        $donorA = User::factory()->create(['name' => 'Donatur Jakarta']);
        $donorA->assignRole(RoleEnum::DONATUR->value);
        Donation::factory()->create([
            'organization_id' => $orgA->id,
            'user_id' => $donorA->id,
            'status' => 'verified',
        ]);

        $donorB = User::factory()->create(['name' => 'Donatur Surabaya']);
        $donorB->assignRole(RoleEnum::DONATUR->value);
        Donation::factory()->create([
            'organization_id' => $orgB->id,
            'user_id' => $donorB->id,
            'status' => 'verified',
        ]);

        Livewire::actingAs($superAdmin)
            ->test(DonorTable::class)
            ->assertSee('Donatur Jakarta')
            ->assertSee('Donatur Surabaya')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('Donatur Jakarta')
            ->assertDontSee('Donatur Surabaya');
    }

    /**
     * 7. Pencarian real-time berdasarkan nama, email, nomor HP, atau kota domisili.
     */
    public function test_livewire_can_search_by_name_email_phone_and_city(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donor1 = User::factory()->create([
            'name' => 'Irfan Hakim',
            'email' => 'irfan@example.com',
        ]);
        $donor1->profile()->create([
            'phone_number' => '081234567890',
            'city' => 'Surabaya',
        ]);
        Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donor1->id,
        ]);

        $donor2 = User::factory()->create([
            'name' => 'Siti Nurhaliza',
            'email' => 'siti@example.com',
        ]);
        $donor2->profile()->create([
            'phone_number' => '087899998888',
            'city' => 'Bandung',
        ]);
        Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donor2->id,
        ]);

        Livewire::actingAs($admin)
            ->test(DonorTable::class)
            // Cari nama
            ->set('search', 'Irfan')
            ->assertSee('Irfan Hakim')
            ->assertDontSee('Siti Nurhaliza')
            // Cari email
            ->set('search', 'siti@example.com')
            ->assertSee('Siti Nurhaliza')
            ->assertDontSee('Irfan Hakim')
            // Cari kota domisili
            ->set('search', 'Surabaya')
            ->assertSee('Irfan Hakim')
            ->assertDontSee('Siti Nurhaliza')
            // Cari nomor telepon
            ->set('search', '087899998888')
            ->assertSee('Siti Nurhaliza')
            ->assertDontSee('Irfan Hakim');
    }

    /**
     * 8. Filter berdasarkan preferensi donasi anonim (anonymous default vs public).
     */
    public function test_livewire_can_filter_by_anonymous_preference(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donorAnon = User::factory()->create(['name' => 'Donatur Hamba Allah']);
        $donorAnon->profile()->create(['is_anonymous_default' => true]);
        Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donorAnon->id,
        ]);

        $donorPublic = User::factory()->create(['name' => 'Donatur Terbuka']);
        $donorPublic->profile()->create(['is_anonymous_default' => false]);
        Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donorPublic->id,
        ]);

        Livewire::actingAs($admin)
            ->test(DonorTable::class)
            ->set('anonymousFilter', 'anonymous_default')
            ->assertSee('Donatur Hamba Allah')
            ->assertDontSee('Donatur Terbuka')
            ->set('anonymousFilter', 'public')
            ->assertSee('Donatur Terbuka')
            ->assertDontSee('Donatur Hamba Allah');
    }

    /**
     * 9. Membuka dan menutup modal detail donatur.
     */
    public function test_livewire_can_open_and_close_detail_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donor = User::factory()->create(['name' => 'Hendra Setiawan', 'email' => 'hendra@example.com']);
        $donor->profile()->create([
            'phone_number' => '081122334455',
            'city' => 'Semarang',
        ]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donor->id,
            'status' => 'verified',
            'donation_code' => 'DON-HENDRA-01',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 300000,
            'payment_status' => 'paid',
        ]);

        Livewire::actingAs($admin)
            ->test(DonorTable::class)
            ->assertSet('showDetailModal', false)
            ->call('viewDonor', $donor->id)
            ->assertSet('showDetailModal', true)
            ->assertSet('selectedDonorName', 'Hendra Setiawan')
            ->assertSet('selectedDonorEmail', 'hendra@example.com')
            ->assertSet('selectedDonorPhone', '081122334455')
            ->assertSet('selectedTotalVerifiedDonations', 1)
            ->call('closeDetailModal')
            ->assertSet('showDetailModal', false);
    }

    /**
     * 10. Halaman profil detail donatur (/admin/donors/{donor}) dapat diakses oleh admin berwenang.
     */
    public function test_admin_can_view_donor_show_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donor = User::factory()->create(['name' => 'Rina Gunawan']);
        $donor->profile()->create([
            'phone_number' => '081298765432',
            'city' => 'Jakarta Selatan',
        ]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $donor->id,
            'status' => 'verified',
            'donation_code' => 'DON-RINA-100',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 500000,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($admin)->get("/admin/donors/{$donor->id}");
        $response->assertOk();
        $response->assertSeeText('Profil Donatur: Rina Gunawan');
        $response->assertSeeText('Jakarta Selatan');
        $response->assertSeeText('DON-RINA-100');
    }

    /**
     * 11. Anti-IDOR: Admin Organisasi A tidak dapat mengakses detail donatur yang hanya berdonasi ke Organisasi B.
     */
    public function test_anti_idor_admin_cannot_access_other_organization_donor_show(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $donorB = User::factory()->create(['name' => 'Donatur Milik B']);
        Donation::factory()->create([
            'organization_id' => $orgB->id,
            'user_id' => $donorB->id,
        ]);

        $response = $this->actingAs($adminA)->get("/admin/donors/{$donorB->id}");
        $response->assertStatus(404);
    }

    /**
     * 12. Anti-IDOR pada Livewire: Admin Organisasi A tidak dapat membuka modal detail donatur milik Organisasi B.
     */
    public function test_anti_idor_in_livewire_view_donor_modal(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $donorB = User::factory()->create(['name' => 'Donatur B']);
        Donation::factory()->create([
            'organization_id' => $orgB->id,
            'user_id' => $donorB->id,
        ]);

        Livewire::actingAs($adminA)
            ->test(DonorTable::class)
            ->call('viewDonor', $donorB->id)
            ->assertSet('showDetailModal', false)
            ->assertSeeText('tidak ditemukan pada organisasi Anda');
    }
}

