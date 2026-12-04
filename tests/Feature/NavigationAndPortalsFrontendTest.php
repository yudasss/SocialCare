<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Role\RolePermissionManager;
use App\Livewire\Admin\User\UserTable;
use App\Livewire\Beneficiary\MyApplications;
use App\Livewire\Donor\DonationHistory;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NavigationAndPortalsFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;
    protected User $superAdmin;
    protected User $donor;
    protected User $beneficiaryUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->organization = Organization::create([
            'name' => 'Yayasan Peduli Nusantara',
            'slug' => 'yayasan-peduli-nusantara',
            'email' => 'info@pedulinusantara.org',
            'phone' => '021-5550199',
            'status' => 'active',
        ]);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Platform',
            'email' => 'superadmin@socialcare.org',
            'organization_id' => null,
        ]);
        $this->superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $this->donor = User::factory()->create([
            'name' => 'Budi Donatur',
            'email' => 'donor@example.com',
            'organization_id' => null,
        ]);
        $this->donor->assignRole(RoleEnum::DONATUR->value);

        $this->beneficiaryUser = User::factory()->create([
            'name' => 'Siti Pemohon',
            'email' => 'mustahik@example.com',
            'organization_id' => $this->organization->id,
        ]);
        $this->beneficiaryUser->assignRole(RoleEnum::PENERIMA_BANTUAN->value);
    }

    public function test_super_admin_can_access_users_management_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('Manajemen Pengguna & Staf');
        $response->assertSeeLivewire(UserTable::class);
    }

    public function test_user_table_can_create_new_user(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(UserTable::class)
            ->call('openCreateModal')
            ->set('name', 'Staf Keuangan Baru')
            ->set('email', 'finance.baru@socialcare.org')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('selectedRole', RoleEnum::FINANCE->value)
            ->set('selectedOrganizationId', $this->organization->id)
            ->call('saveUser')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'finance.baru@socialcare.org',
            'organization_id' => $this->organization->id,
        ]);

        $created = User::where('email', 'finance.baru@socialcare.org')->first();
        $this->assertTrue($created->hasRole(RoleEnum::FINANCE->value));
    }

    public function test_super_admin_can_access_roles_management_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.index'));

        $response->assertOk();
        $response->assertSee('Hak Akses Role & Permissions');
        $response->assertSeeLivewire(RolePermissionManager::class);
    }

    public function test_role_permission_manager_can_inspect_role_and_toggle_permission(): void
    {
        $targetRole = Role::findByName(RoleEnum::PETUGAS_SOSIAL->value);

        // Petugas Sosial initially does not have 'finance.approve'
        $this->assertFalse($targetRole->hasPermissionTo('finance.approve'));

        Livewire::actingAs($this->superAdmin)
            ->test(RolePermissionManager::class)
            ->call('openRoleDetail', $targetRole->id)
            ->assertSet('selectedRoleId', $targetRole->id)
            ->call('togglePermission', 'finance.approve');

        $targetRole->refresh();
        $this->assertTrue($targetRole->hasPermissionTo('finance.approve'));
    }

    public function test_donor_can_access_own_donations_history_page(): void
    {
        $category = \App\Models\DonationCategory::create([
            'organization_id' => $this->organization->id,
            'name' => 'Bencana Alam',
            'slug' => 'bencana-alam',
            'is_active' => true,
        ]);

        $program = DonationProgram::create([
            'organization_id' => $this->organization->id,
            'donation_category_id' => $category->id,
            'created_by' => $this->superAdmin->id,
            'title' => 'Bantuan Korban Gempa',
            'slug' => 'bantuan-gempa',
            'description' => 'Program bantuan kemanusiaan darurat untuk korban gempa bumi.',
            'target_amount' => 100000000,
            'collected_amount' => 5000000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'status' => 'active',
        ]);

        $donation = Donation::create([
            'organization_id' => $this->organization->id,
            'donation_program_id' => $program->id,
            'user_id' => $this->donor->id,
            'donation_code' => 'DON-TEST-001',
            'type' => 'money',
            'donor_name' => $this->donor->name,
            'donor_email' => $this->donor->email,
            'status' => 'verified',
        ]);

        DonationPayment::create([
            'donation_id' => $donation->id,
            'nominal_amount' => 500000,
            'total_amount' => 500000,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->donor)->get(route('donor.donations.index'));

        $response->assertOk();
        $response->assertSee('Riwayat Donasi Saya');
        $response->assertSeeLivewire(DonationHistory::class);

        Livewire::actingAs($this->donor)
            ->test(DonationHistory::class)
            ->assertSee('DON-TEST-001')
            ->assertSee('Rp 500.000')
            ->call('viewReceipt', $donation->id)
            ->assertSet('showReceiptModal', true)
            ->assertSee('Tanda Terima Donasi Sah');
    }

    public function test_beneficiary_can_access_own_applications_page(): void
    {
        $response = $this->actingAs($this->beneficiaryUser)->get(route('beneficiary.applications.index'));

        $response->assertOk();
        $response->assertSee('Permohonan Bantuan Saya');
        $response->assertSeeLivewire(MyApplications::class);
    }

    public function test_beneficiary_can_access_and_submit_apply_form(): void
    {
        $type = AssistanceType::create([
            'organization_id' => $this->organization->id,
            'name' => 'Bantuan Paket Pangan Sembako',
            'slug' => 'bantuan-sembako',
            'category' => 'goods',
            'is_active' => true,
        ]);

        // Form apply page
        $pageResponse = $this->actingAs($this->beneficiaryUser)->get(route('beneficiary.apply'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Formulir Pengajuan Bantuan Sosial');

        // Submit apply form
        $postResponse = $this->actingAs($this->beneficiaryUser)->post(route('beneficiary.apply.store'), [
            'organization_id' => $this->organization->id,
            'assistance_type_id' => $type->id,
            'urgency_level' => 'high',
            'reason_of_need' => 'Kepala keluarga sakit menahun dan membutuhkan bantuan pangan segera.',
            'nik' => '3201123456789012',
            'phone_number' => '081298765432',
            'address' => 'Jl. Merpati Putih No. 12, RT 02/05, Jakarta',
        ]);

        $postResponse->assertRedirect(route('beneficiary.applications.index'));
        $postResponse->assertSessionHas('success');

        $this->assertDatabaseHas('assistance_applications', [
            'organization_id' => $this->organization->id,
            'assistance_type_id' => $type->id,
            'urgency_level' => 'high',
            'status' => 'submitted',
        ]);

        $this->assertDatabaseHas('beneficiaries', [
            'user_id' => $this->beneficiaryUser->id,
            'nik' => '3201123456789012',
        ]);
    }

    public function test_super_admin_can_access_create_organization_and_store(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.organizations.create'));
        $response->assertOk();
        $response->assertSee('Daftarkan Organisasi Baru');

        $storeResponse = $this->actingAs($this->superAdmin)->post(route('admin.organizations.store'), [
            'name' => 'Yayasan Amal Indonesia Sejahtera',
            'email' => 'amal@sejahtera.org',
            'phone' => '021-99887766',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'legal_number' => 'AHU-009988.AH.01.04.Tahun 2022',
            'status' => 'active',
        ]);

        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('success');

        $this->assertDatabaseHas('organizations', [
            'email' => 'amal@sejahtera.org',
            'city' => 'Bandung',
            'status' => 'active',
        ]);
    }
}

