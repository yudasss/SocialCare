<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Donation\MoneyDonationTable;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MoneyDonationFrontendTest extends TestCase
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
     * Helper untuk membuat Verifikator Donasi.
     */
    protected function createVerifikator(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);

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
     * 1. Pengguna tamu (guest) dialihkan ke halaman login saat mengakses /admin/donations/money.
     */
    public function test_guest_is_redirected_to_login_when_accessing_money_donations_page(): void
    {
        $response = $this->get(route('admin.donations.money'));
        $response->assertRedirect(route('login'));

        $responseIndex = $this->get(route('admin.donations.index'));
        $responseIndex->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin 'donations.view' ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_donations_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.donations.money'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses halaman daftar donasi uang dan melihat Livewire component.
     */
    public function test_super_admin_can_access_money_donations_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.donations.money'));
        $response->assertOk();
        $response->assertSeeText('Daftar Donasi Uang');
        $response->assertSeeLivewire(MoneyDonationTable::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses halaman daftar donasi uang.
     */
    public function test_admin_organisasi_can_access_money_donations_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.donations.money'));
        $response->assertOk();
        $response->assertSeeText('Daftar Donasi Uang');
        $response->assertSeeLivewire(MoneyDonationTable::class);
    }

    /**
     * 5. Isolasi multi-tenant: Admin Organisasi hanya melihat transaksi donasi milik lembaganya sendiri.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_donations(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Kasih Ibu']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga Harapan Bangsa']);

        $adminA = $this->createOrganizationAdmin($orgA);

        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'donation_code' => 'DON-ORGA-111111',
            'type' => 'money',
            'status' => 'pending',
            'donor_name' => 'Donatur Kasih',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationA->id,
            'payment_status' => 'pending',
        ]);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-ORGB-222222',
            'type' => 'money',
            'status' => 'pending',
            'donor_name' => 'Donatur Harapan',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationB->id,
            'payment_status' => 'pending',
        ]);

        Livewire::actingAs($adminA)
            ->test(MoneyDonationTable::class)
            ->assertSee('DON-ORGA-111111')
            ->assertSee('Donatur Kasih')
            ->assertDontSee('DON-ORGB-222222')
            ->assertDontSee('Donatur Harapan');
    }

    /**
     * 6. Super Admin dapat melihat donasi lintas yayasan dan menyaring berdasarkan organisasi.
     */
    public function test_super_admin_can_view_all_donations_and_filter_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        $superAdmin = $this->createSuperAdmin();

        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'donation_code' => 'DON-ALL-AAAAAA',
            'type' => 'money',
            'status' => 'pending',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donationA->id]);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-ALL-BBBBBB',
            'type' => 'money',
            'status' => 'pending',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donationB->id]);

        Livewire::actingAs($superAdmin)
            ->test(MoneyDonationTable::class)
            ->assertSee('DON-ALL-AAAAAA')
            ->assertSee('DON-ALL-BBBBBB')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('DON-ALL-AAAAAA')
            ->assertDontSee('DON-ALL-BBBBBB');
    }

    /**
     * 7. Pencarian real-time berdasarkan kode transaksi, nama donatur, atau email.
     */
    public function test_livewire_can_search_by_donation_code_and_donor_name(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donation1 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-SEARCH-001',
            'donor_name' => 'Bambang Sudarmono',
            'donor_email' => 'bambang@example.com',
            'type' => 'money',
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donation1->id]);

        $donation2 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-SEARCH-002',
            'donor_name' => 'Dewi Lestari',
            'donor_email' => 'dewi@example.com',
            'type' => 'money',
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donation2->id]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->assertSee('DON-SEARCH-001')
            ->assertSee('DON-SEARCH-002')
            ->set('search', 'Bambang')
            ->assertSee('DON-SEARCH-001')
            ->assertDontSee('DON-SEARCH-002')
            ->set('search', 'DON-SEARCH-002')
            ->assertSee('DON-SEARCH-002')
            ->assertDontSee('DON-SEARCH-001');
    }

    /**
     * 8. Filter berdasarkan status transaksi (pending, verified, rejected).
     */
    public function test_livewire_can_filter_by_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $pendingDonation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-STATUS-PEND',
            'status' => 'pending',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $pendingDonation->id,
            'payment_status' => 'pending',
        ]);

        $verifiedDonation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-STATUS-VERI',
            'status' => 'verified',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $verifiedDonation->id,
            'payment_status' => 'paid',
        ]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->set('statusFilter', 'pending')
            ->assertSee('DON-STATUS-PEND')
            ->assertDontSee('DON-STATUS-VERI')
            ->set('statusFilter', 'verified')
            ->assertSee('DON-STATUS-VERI')
            ->assertDontSee('DON-STATUS-PEND');
    }

    /**
     * 9. Filter berdasarkan program kampanye donasi tujuan.
     */
    public function test_livewire_can_filter_by_donation_program(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        $programA = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Program Renovasi Panti',
        ]);
        $programB = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Program Bantuan Pangan Balita',
        ]);

        $donationA = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $programA->id,
            'donation_code' => 'DON-PROGA-100',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donationA->id]);

        $donationB = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $programB->id,
            'donation_code' => 'DON-PROGB-200',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donationB->id]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->set('programFilter', (string) $programA->id)
            ->assertSee('DON-PROGA-100')
            ->assertDontSee('DON-PROGB-200');
    }

    /**
     * 10. Filter berdasarkan metode pembayaran (Transfer Bank vs QRIS).
     */
    public function test_livewire_can_filter_by_payment_method(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donationManual = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-METHOD-BANK',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationManual->id,
            'payment_method' => 'manual_bank_transfer',
        ]);

        $donationQris = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-METHOD-QRIS',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationQris->id,
            'payment_method' => 'qris',
        ]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->set('paymentMethodFilter', 'manual_bank_transfer')
            ->assertSee('DON-METHOD-BANK')
            ->assertDontSee('DON-METHOD-QRIS')
            ->set('paymentMethodFilter', 'qris')
            ->assertSee('DON-METHOD-QRIS')
            ->assertDontSee('DON-METHOD-BANK');
    }

    /**
     * 11. Membuka dan menutup modal pratinjau bukti transfer.
     */
    public function test_livewire_can_view_and_close_proof_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-PROOF-VIEW',
            'donor_name' => 'Fajar Santoso',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_proof_path' => 'payment_proofs/sample.jpg',
            'nominal_amount' => 750000,
        ]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->assertSet('showProofModal', false)
            ->call('viewProof', $donation->id)
            ->assertSet('showProofModal', true)
            ->assertSet('selectedDonationCode', 'DON-PROOF-VIEW')
            ->assertSet('selectedDonorName', 'Fajar Santoso')
            ->assertSet('selectedNominal', 750000.0)
            ->call('closeProofModal')
            ->assertSet('showProofModal', false);
    }

    /**
     * 12. Verifikator Donasi dapat memverifikasi donasi berstatus pending dan mengupdate collected_amount program.
     */
    public function test_authorized_user_can_verify_pending_donation_and_update_program(): void
    {
        $org = Organization::factory()->create();
        $verifikator = $this->createVerifikator($org);
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'collected_amount' => 100000,
        ]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-VERIFY-NOW',
            'status' => 'pending',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 400000,
            'unique_code' => 500,
            'total_amount' => 400500,
            'payment_status' => 'pending',
        ]);

        Livewire::actingAs($verifikator)
            ->test(MoneyDonationTable::class)
            ->call('confirmVerify', $donation->id)
            ->assertSeeText('berhasil diverifikasi');

        $donation->refresh();
        $this->assertEquals('verified', $donation->status);
        $this->assertEquals($verifikator->id, $donation->verified_by);
        $this->assertNotNull($donation->verified_at);

        $payment = $donation->payment->fresh();
        $this->assertEquals('paid', $payment->payment_status);

        $program->refresh();
        $this->assertEquals(500000.00, (float) $program->collected_amount);
    }

    /**
     * 13. Admin Organisasi dapat menolak transaksi donasi dengan mencantumkan alasan penolakan.
     */
    public function test_authorized_user_can_reject_pending_donation_with_reason(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-REJECT-01',
            'status' => 'pending',
            'type' => 'money',
            'donor_notes' => 'Catatan awal donatur',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->call('openRejectModal', $donation->id)
            ->assertSet('showRejectModal', true)
            ->assertSet('rejectDonationId', $donation->id)
            ->set('rejectionReason', 'Bukti mutasi bank tidak cocok dengan nominal')
            ->call('confirmReject')
            ->assertSet('showRejectModal', false)
            ->assertSeeText('berhasil ditolak');

        $donation->refresh();
        $this->assertEquals('rejected', $donation->status);
        $this->assertStringContainsString('Bukti mutasi bank tidak cocok dengan nominal', $donation->donor_notes);

        $payment = $donation->payment->fresh();
        $this->assertEquals('failed', $payment->payment_status);
    }

    /**
     * 14. Anti-IDOR: Admin Organisasi tidak dapat memverifikasi transaksi milik yayasan lain.
     */
    public function test_anti_idor_admin_organisasi_cannot_verify_other_organization_donation(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-ORGB-PEND',
            'status' => 'pending',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationB->id,
            'payment_status' => 'pending',
        ]);

        Livewire::actingAs($adminA)
            ->test(MoneyDonationTable::class)
            ->call('confirmVerify', $donationB->id)
            ->assertSeeText('di luar wewenang organisasi Anda');

        $donationB->refresh();
        $this->assertEquals('pending', $donationB->status);
    }

    /**
     * 15. Anti-IDOR: Admin Organisasi tidak dapat menolak transaksi milik yayasan lain.
     */
    public function test_anti_idor_admin_organisasi_cannot_reject_other_organization_donation(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-ORGB-REJ',
            'status' => 'pending',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donationB->id,
            'payment_status' => 'pending',
        ]);

        Livewire::actingAs($adminA)
            ->test(MoneyDonationTable::class)
            ->call('openRejectModal', $donationB->id)
            ->assertSeeText('di luar wewenang organisasi Anda');

        $donationB->refresh();
        $this->assertEquals('pending', $donationB->status);
    }

    /**
     * 16. Donatur anonim ditampilkan dengan label 'Hamba Allah' dan badge 'Anonim', serta identitas internal bagi pengelola.
     */
    public function test_anonymous_donor_is_displayed_with_anonymity_badge(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-ANON-999',
            'donor_name' => 'Kurniawan Hidayat',
            'is_anonymous' => true,
            'type' => 'money',
            'status' => 'verified',
        ]);
        DonationPayment::factory()->create(['donation_id' => $donation->id]);

        Livewire::actingAs($admin)
            ->test(MoneyDonationTable::class)
            ->assertSee('DON-ANON-999')
            ->assertSee('Hamba Allah')
            ->assertSee('Anonim')
            ->assertSee('Kurniawan Hidayat');
    }
}

