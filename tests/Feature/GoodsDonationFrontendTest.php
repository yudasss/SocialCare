<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Donation\GoodsDonationTable;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationItem;
use App\Models\DonationProgram;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GoodsDonationFrontendTest extends TestCase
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
     * 1. Pengguna tamu (guest) dialihkan ke halaman login saat mengakses /admin/donations/goods.
     */
    public function test_guest_is_redirected_to_login_when_accessing_goods_donations_page(): void
    {
        $response = $this->get(route('admin.donations.goods'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin 'donations.view' ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_donations_view_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.donations.goods'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses halaman donasi barang dan melihat Livewire component.
     */
    public function test_super_admin_can_access_goods_donations_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.donations.goods'));
        $response->assertOk();
        $response->assertSeeText('Daftar Donasi Barang');
        $response->assertSeeLivewire(GoodsDonationTable::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses halaman donasi barang.
     */
    public function test_admin_organisasi_can_access_goods_donations_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.donations.goods'));
        $response->assertOk();
        $response->assertSeeText('Daftar Donasi Barang');
        $response->assertSeeLivewire(GoodsDonationTable::class);
    }

    /**
     * 5. Petugas Sosial dapat mengakses halaman donasi barang.
     */
    public function test_petugas_sosial_can_access_goods_donations_page(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $response = $this->actingAs($petugas)->get(route('admin.donations.goods'));
        $response->assertOk();
        $response->assertSeeText('Daftar Donasi Barang');
        $response->assertSeeLivewire(GoodsDonationTable::class);
    }

    /**
     * 6. Isolasi multi-tenant: Admin Organisasi hanya melihat transaksi donasi barang milik lembaganya sendiri.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_goods_donations(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Kasih Ibu']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga Harapan Bangsa']);

        $catA = ItemCategory::factory()->create(['organization_id' => $orgA->id]);
        $catB = ItemCategory::factory()->create(['organization_id' => $orgB->id]);

        $adminA = $this->createOrganizationAdmin($orgA);

        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'donation_code' => 'DON-BRG-ORGA-111',
            'type' => 'goods',
            'status' => 'pending',
            'donor_name' => 'Donatur Barang Kasih',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationA->id,
            'item_category_id' => $catA->id,
            'item_name' => 'Baju Seragam Sekolah',
        ]);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-BRG-ORGB-222',
            'type' => 'goods',
            'status' => 'pending',
            'donor_name' => 'Donatur Barang Harapan',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationB->id,
            'item_category_id' => $catB->id,
            'item_name' => 'Sepatu Bot Karet',
        ]);

        Livewire::actingAs($adminA)
            ->test(GoodsDonationTable::class)
            ->assertSee('DON-BRG-ORGA-111')
            ->assertSee('Donatur Barang Kasih')
            ->assertSee('Baju Seragam Sekolah')
            ->assertDontSee('DON-BRG-ORGB-222')
            ->assertDontSee('Donatur Barang Harapan')
            ->assertDontSee('Sepatu Bot Karet');
    }

    /**
     * 7. Super Admin dapat melihat donasi barang lintas yayasan dan menyaring berdasarkan organisasi.
     */
    public function test_super_admin_can_view_all_goods_donations_and_filter_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan A']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan B']);

        $catA = ItemCategory::factory()->create(['organization_id' => $orgA->id]);
        $catB = ItemCategory::factory()->create(['organization_id' => $orgB->id]);

        $superAdmin = $this->createSuperAdmin();

        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'donation_code' => 'DON-BRG-AAAAAA',
            'type' => 'goods',
            'status' => 'pending',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationA->id,
            'item_category_id' => $catA->id,
        ]);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-BRG-BBBBBB',
            'type' => 'goods',
            'status' => 'pending',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationB->id,
            'item_category_id' => $catB->id,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(GoodsDonationTable::class)
            ->assertSee('DON-BRG-AAAAAA')
            ->assertSee('DON-BRG-BBBBBB')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('DON-BRG-AAAAAA')
            ->assertDontSee('DON-BRG-BBBBBB');
    }

    /**
     * 8. Pencarian real-time berdasarkan kode transaksi, nama donatur, nomor resi, atau nama barang.
     */
    public function test_livewire_can_search_goods_donations(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation1 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-SRCH-001',
            'donor_name' => 'Hendro Siswanto',
            'delivery_method' => 'courier',
            'courier_name' => 'JNE',
            'tracking_number' => 'JNE-RESI-777',
            'type' => 'goods',
            'status' => 'pending',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation1->id,
            'item_category_id' => $category->id,
            'item_name' => 'Sembako Beras 50kg',
        ]);

        $donation2 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-SRCH-002',
            'donor_name' => 'Ratna Sari',
            'delivery_method' => 'dropoff',
            'tracking_number' => null,
            'type' => 'goods',
            'status' => 'pending',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation2->id,
            'item_category_id' => $category->id,
            'item_name' => 'Peralatan Medis Masker',
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            // Cari nama donatur
            ->set('search', 'Hendro')
            ->assertSee('DON-BRG-SRCH-001')
            ->assertDontSee('DON-BRG-SRCH-002')
            // Cari nomor resi
            ->set('search', 'JNE-RESI-777')
            ->assertSee('DON-BRG-SRCH-001')
            ->assertDontSee('DON-BRG-SRCH-002')
            // Cari nama item barang
            ->set('search', 'Peralatan Medis')
            ->assertSee('DON-BRG-SRCH-002')
            ->assertDontSee('DON-BRG-SRCH-001');
    }

    /**
     * 9. Filter berdasarkan status transaksi (pending vs verified).
     */
    public function test_livewire_can_filter_by_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $pendingDonation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-PEND-1',
            'status' => 'pending',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $pendingDonation->id,
            'item_category_id' => $category->id,
        ]);

        $verifiedDonation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-VERI-1',
            'status' => 'verified',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $verifiedDonation->id,
            'item_category_id' => $category->id,
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->set('statusFilter', 'pending')
            ->assertSee('DON-BRG-PEND-1')
            ->assertDontSee('DON-BRG-VERI-1')
            ->set('statusFilter', 'verified')
            ->assertSee('DON-BRG-VERI-1')
            ->assertDontSee('DON-BRG-PEND-1');
    }

    /**
     * 10. Filter berdasarkan metode pengiriman (Ekspedisi Kurir vs Dropoff).
     */
    public function test_livewire_can_filter_by_delivery_method(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $courierDonation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-COURIER',
            'delivery_method' => 'courier',
            'courier_name' => 'SiCepat',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $courierDonation->id,
            'item_category_id' => $category->id,
        ]);

        $dropoffDonation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-DROPOFF',
            'delivery_method' => 'dropoff',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $dropoffDonation->id,
            'item_category_id' => $category->id,
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->set('deliveryMethodFilter', 'courier')
            ->assertSee('DON-BRG-COURIER')
            ->assertDontSee('DON-BRG-DROPOFF')
            ->set('deliveryMethodFilter', 'dropoff')
            ->assertSee('DON-BRG-DROPOFF')
            ->assertDontSee('DON-BRG-COURIER');
    }

    /**
     * 11. Filter berdasarkan kategori barang donasi.
     */
    public function test_livewire_can_filter_by_item_category(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $categoryFood = ItemCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Sembako']);
        $categoryCloth = ItemCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Pakaian']);

        $donationFood = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-FOOD',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationFood->id,
            'item_category_id' => $categoryFood->id,
            'item_name' => 'Mie Instan 5 Karton',
        ]);

        $donationCloth = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-CLOTH',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationCloth->id,
            'item_category_id' => $categoryCloth->id,
            'item_name' => 'Jaket Hangat Dewasa',
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->set('categoryFilter', (string) $categoryFood->id)
            ->assertSee('DON-BRG-FOOD')
            ->assertDontSee('DON-BRG-CLOTH');
    }

    /**
     * 12. Melihat rincian barang donasi di modal detail.
     */
    public function test_livewire_can_view_details_and_items_in_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Perlengkapan Bayi']);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-DETAIL-01',
            'donor_name' => 'Ibu Halimah',
            'type' => 'goods',
        ]);
        $item = DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
            'item_name' => 'Popok Bayi Ukuran M',
            'quantity' => 10,
            'unit' => 'pack',
            'condition' => 'new',
            'estimated_value' => 500000,
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->assertSet('showDetailModal', false)
            ->call('viewDetails', $donation->id)
            ->assertSet('showDetailModal', true)
            ->assertSet('selectedDonationCode', 'DON-BRG-DETAIL-01')
            ->assertSet('selectedDonorName', 'Ibu Halimah')
            ->assertCount('selectedItems', 1)
            ->call('closeDetailModal')
            ->assertSet('showDetailModal', false);
    }

    /**
     * 13. Petugas Sosial / Admin dapat mengonfirmasi penerimaan fisik dan mencatat lokasi rak gudang.
     */
    public function test_authorized_user_can_receive_and_verify_goods_donation_with_storage(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-RECEIVE',
            'status' => 'pending',
            'type' => 'goods',
        ]);
        $item = DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
            'item_name' => 'Genset Darurat 5000W',
            'storage_location' => null,
            'status' => 'received',
        ]);

        Livewire::actingAs($petugas)
            ->test(GoodsDonationTable::class)
            ->call('viewDetails', $donation->id)
            ->set('selectedItems.0.storage_location', 'Gudang Barat - Zona Mesin')
            ->call('confirmReceive', $donation->id)
            ->assertSeeText('berhasil diverifikasi dan dicatat ke inventaris gudang');

        $donation->refresh();
        $this->assertEquals('verified', $donation->status);
        $this->assertEquals($petugas->id, $donation->verified_by);
        $this->assertNotNull($donation->received_at);

        $item->refresh();
        $this->assertEquals('Gudang Barat - Zona Mesin', $item->storage_location);
        $this->assertEquals('in_storage', $item->status);
    }

    /**
     * 14. Admin Organisasi dapat menolak paket donasi barang dengan alasan tertulis.
     */
    public function test_authorized_user_can_reject_goods_donation_with_reason(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-REJECT',
            'status' => 'pending',
            'type' => 'goods',
            'donor_notes' => 'Barang donasi pakaian',
        ]);
        $item = DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->call('openRejectModal', $donation->id)
            ->assertSet('showRejectModal', true)
            ->set('rejectionReason', 'Pakaian kotor dan basah berjamur saat sampai')
            ->call('confirmReject')
            ->assertSet('showRejectModal', false)
            ->assertSeeText('berhasil ditolak');

        $donation->refresh();
        $this->assertEquals('rejected', $donation->status);
        $this->assertStringContainsString('Pakaian kotor dan basah berjamur', $donation->donor_notes);

        $item->refresh();
        $this->assertEquals('disposed', $item->status);
    }

    /**
     * 15. Anti-IDOR: Admin Organisasi A tidak dapat memverifikasi donasi barang milik Organisasi B.
     */
    public function test_anti_idor_admin_organisasi_cannot_receive_other_organization_goods_donation(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $catB = ItemCategory::factory()->create(['organization_id' => $orgB->id]);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-BRG-ORGB-PEND',
            'status' => 'pending',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationB->id,
            'item_category_id' => $catB->id,
        ]);

        Livewire::actingAs($adminA)
            ->test(GoodsDonationTable::class)
            ->call('confirmReceive', $donationB->id)
            ->assertSeeText('di luar wewenang organisasi Anda');

        $donationB->refresh();
        $this->assertEquals('pending', $donationB->status);
    }

    /**
     * 16. Anti-IDOR: Admin Organisasi A tidak dapat menolak donasi barang milik Organisasi B.
     */
    public function test_anti_idor_admin_organisasi_cannot_reject_other_organization_goods_donation(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $catB = ItemCategory::factory()->create(['organization_id' => $orgB->id]);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'donation_code' => 'DON-BRG-ORGB-REJ',
            'status' => 'pending',
            'type' => 'goods',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donationB->id,
            'item_category_id' => $catB->id,
        ]);

        Livewire::actingAs($adminA)
            ->test(GoodsDonationTable::class)
            ->call('openRejectModal', $donationB->id)
            ->assertSeeText('di luar wewenang organisasi Anda');

        $donationB->refresh();
        $this->assertEquals('pending', $donationB->status);
    }

    /**
     * 17. Donatur barang anonim ditampilkan dengan label 'Hamba Allah' dan badge 'Anonim'.
     */
    public function test_anonymous_goods_donor_is_displayed_with_anonymity_badge(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-ANON-007',
            'donor_name' => 'Haji Mansyur',
            'is_anonymous' => true,
            'type' => 'goods',
            'status' => 'pending',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->assertSee('DON-BRG-ANON-007')
            ->assertSee('Hamba Allah')
            ->assertSee('Anonim')
            ->assertSee('Haji Mansyur');
    }

    /**
     * 18. Dapat memperbarui nomor resi pengiriman kurir ekspedisi.
     */
    public function test_can_update_courier_and_tracking_number(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_code' => 'DON-BRG-UPDATE-RESI',
            'type' => 'goods',
            'status' => 'pending',
            'delivery_method' => 'courier',
            'courier_name' => null,
            'tracking_number' => null,
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        Livewire::actingAs($admin)
            ->test(GoodsDonationTable::class)
            ->call('openDeliveryModal', $donation->donation_code)
            ->assertSet('showDeliveryModal', true)
            ->set('deliveryMethod', 'courier')
            ->set('courierName', 'J&T Express')
            ->set('trackingNumber', 'JT123456789ID')
            ->call('saveDeliveryInfo')
            ->assertSet('showDeliveryModal', false)
            ->assertSeeText('berhasil diperbarui');

        $donation->refresh();
        $this->assertEquals('J&T Express', $donation->courier_name);
        $this->assertEquals('JT123456789ID', $donation->tracking_number);
    }
}

