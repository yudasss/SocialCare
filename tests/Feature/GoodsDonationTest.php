<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationProgram;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoodsDonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper membuat donatur dengan token.
     */
    protected function createDonor(): array
    {
        $user = User::factory()->create([
            'name' => 'Donatur Dermawan',
            'email' => 'donatur.barang@example.com',
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);
        $token = $user->createToken('donor_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat admin organisasi dengan token.
     */
    protected function createAdminOrg(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat petugas sosial dengan token.
     */
    protected function createPetugasSosial(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $user->createToken('petugas_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Admin Organisasi dapat melakukan CRUD kategori barang donasi.
     */
    public function test_admin_organisasi_can_crud_item_categories(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // 1. Create
        $responseCreate = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/admin/item-categories', [
                'name' => 'Pakaian & Selimut',
                'description' => 'Pakaian layak pakai dan selimut hangat untuk pengungsi bencana.',
            ]);

        $responseCreate->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Pakaian & Selimut',
                    'slug' => 'pakaian-selimut',
                ],
            ]);

        $categoryId = $responseCreate->json('data.id');

        // 2. Read / Index
        $responseIndex = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/item-categories');

        $responseIndex->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // 3. Update
        $responseUpdate = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/admin/item-categories/{$categoryId}", [
                'name' => 'Pakaian, Jaket & Selimut',
            ]);

        $responseUpdate->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Pakaian, Jaket & Selimut',
                ],
            ]);

        // 4. Delete
        $responseDelete = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/item-categories/{$categoryId}");

        $responseDelete->assertStatus(200);
        $this->assertSoftDeleted('item_categories', ['id' => $categoryId]);
    }

    /**
     * Donatur tamu (guest) dapat menginisiasi donasi barang dengan multi-item.
     */
    public function test_guest_can_initiate_goods_donation_with_multiple_items(): void
    {
        $org = Organization::factory()->create();
        $catSembako = ItemCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Bahan Pokok']);
        $catMedis = ItemCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Obat & Medis']);

        $payload = [
            'organization_id' => $org->id,
            'delivery_method' => 'courier',
            'courier_name' => 'JNE Express',
            'tracking_number' => 'JNE987654321',
            'donor_name' => 'Hamba Dermawan',
            'donor_email' => 'tamu.barang@example.com',
            'donor_phone' => '081234567890',
            'is_anonymous' => false,
            'donor_notes' => 'Donasi sembako dan obat-obatan untuk posko.',
            'items' => [
                [
                    'item_category_id' => $catSembako->id,
                    'item_name' => 'Beras Ramos 5kg',
                    'quantity' => 20,
                    'unit' => 'karung',
                    'estimated_value' => 1500000,
                    'condition' => 'new',
                    'notes' => 'Beras kualitas super tertutup rapat.',
                ],
                [
                    'item_category_id' => $catMedis->id,
                    'item_name' => 'Kotak P3K Lengkap',
                    'quantity' => 10,
                    'unit' => 'paket',
                    'estimated_value' => 500000,
                    'condition' => 'new',
                    'notes' => 'Expired masih 2 tahun lagi.',
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/donations/goods', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'type' => 'goods',
                    'status' => 'pending',
                    'delivery_method' => 'courier',
                    'courier_name' => 'JNE Express',
                ],
            ]);

        $donationCode = $response->json('data.donation_code');
        $this->assertStringStartsWith('DON-BRG-', $donationCode);

        $this->assertDatabaseHas('donations', [
            'donation_code' => $donationCode,
            'type' => 'goods',
            'status' => 'pending',
            'user_id' => null,
        ]);

        $this->assertDatabaseHas('donation_items', [
            'item_name' => 'Beras Ramos 5kg',
            'quantity' => 20,
            'unit' => 'karung',
        ]);
        $this->assertDatabaseHas('donation_items', [
            'item_name' => 'Kotak P3K Lengkap',
            'quantity' => 10,
            'unit' => 'paket',
        ]);
    }

    /**
     * Donatur terdaftar dapat menginisiasi donasi barang dan terhubung otomatis ke akun.
     */
    public function test_authenticated_donor_can_initiate_goods_donation(): void
    {
        [$donor, $token] = $this->createDonor();
        $org = Organization::factory()->create();
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $payload = [
            'organization_id' => $org->id,
            'delivery_method' => 'dropoff',
            'items' => [
                [
                    'item_category_id' => $category->id,
                    'item_name' => 'Pakaian Dewasa',
                    'quantity' => 50,
                    'unit' => 'pcs',
                    'condition' => 'good',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/donations/goods', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'donor_name' => 'Donatur Dermawan',
                    'delivery_method' => 'dropoff',
                ],
            ]);

        $data = $response->json('data');
        $this->assertDatabaseHas('donations', [
            'donation_code' => $data['donation_code'],
            'user_id' => $donor->id,
        ]);
    }

    /**
     * Donatur dapat memperbarui nomor resi pengiriman setelah memesan ekspedisi kurir.
     */
    public function test_donor_can_update_courier_and_tracking_number(): void
    {
        $org = Organization::factory()->create();
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'goods',
            'status' => 'pending',
            'donation_code' => 'DON-BRG-RESI123',
            'courier_name' => null,
            'tracking_number' => null,
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        $response = $this->postJson("/api/v1/donations/{$donation->donation_code}/delivery", [
            'delivery_method' => 'courier',
            'courier_name' => 'SiCepat Ekspres',
            'tracking_number' => '001234567890',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'courier_name' => 'SiCepat Ekspres',
                    'tracking_number' => '001234567890',
                ],
            ]);

        $this->assertDatabaseHas('donations', [
            'donation_code' => 'DON-BRG-RESI123',
            'courier_name' => 'SiCepat Ekspres',
            'tracking_number' => '001234567890',
        ]);
    }

    /**
     * Donasi barang anonim menyamarkan identitas donatur saat dicek publik.
     */
    public function test_anonymous_goods_donation_masks_donor_name_on_public_show(): void
    {
        $org = Organization::factory()->create();
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'goods',
            'status' => 'pending',
            'donation_code' => 'DON-BRG-ANON123',
            'donor_name' => 'Bapak Sudirman',
            'is_anonymous' => true,
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        $response = $this->getJson("/api/v1/donations/goods/{$donation->donation_code}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'donation_code' => 'DON-BRG-ANON123',
                    'is_anonymous' => true,
                    'donor_name' => 'Hamba Allah (Anonim)',
                    'donor_email' => null,
                ],
            ]);
    }

    /**
     * Admin Organisasi dapat mengonfirmasi penerimaan fisik barang dan mencatat lokasi rak gudang.
     */
    public function test_admin_organisasi_can_receive_and_verify_goods_donation_with_storage(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'goods',
            'status' => 'pending',
            'received_at' => null,
            'verified_at' => null,
        ]);

        $item1 = DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
            'item_name' => 'Karton Sembako',
            'storage_location' => null,
            'status' => 'received',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/goods/{$donation->id}/receive", [
                'items' => [
                    [
                        'id' => $item1->id,
                        'storage_location' => 'Gudang Utama - Rak B2',
                        'status' => 'in_storage',
                    ],
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'verified',
                ],
            ]);

        $this->assertDatabaseHas('donations', [
            'id' => $donation->id,
            'status' => 'verified',
            'verified_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('donation_items', [
            'id' => $item1->id,
            'storage_location' => 'Gudang Utama - Rak B2',
            'status' => 'in_storage',
        ]);
    }

    /**
     * Petugas Sosial dapat mengonfirmasi penerimaan donasi barang.
     */
    public function test_petugas_sosial_can_receive_and_verify_goods_donation(): void
    {
        $org = Organization::factory()->create();
        [$petugas, $tokenPetugas] = $this->createPetugasSosial($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'goods',
            'status' => 'pending',
        ]);
        DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenPetugas}")
            ->postJson("/api/v1/admin/donations/goods/{$donation->id}/receive");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'verified',
                ],
            ]);
    }

    /**
     * Admin Organisasi dilarang mengonfirmasi donasi barang milik yayasan lain (404 anti-IDOR).
     */
    public function test_admin_organisasi_cannot_verify_other_organization_goods_donation(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        [$adminA, $tokenAdminA] = $this->createAdminOrg($orgA);

        $donationB = Donation::factory()->create([
            'organization_id' => $orgB->id,
            'type' => 'goods',
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdminA}")
            ->postJson("/api/v1/admin/donations/goods/{$donationB->id}/receive");

        $response->assertStatus(404);
    }

    /**
     * Admin Organisasi dapat menolak donasi barang dengan menyertakan alasan.
     */
    public function test_admin_organisasi_can_reject_goods_donation_with_reason(): void
    {
        $org = Organization::factory()->create();
        [$admin, $tokenAdmin] = $this->createAdminOrg($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'goods',
            'status' => 'pending',
        ]);
        $item = DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson("/api/v1/admin/donations/goods/{$donation->id}/reject", [
                'reason' => 'Barang basah dan rusak parah saat diterima.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'rejected',
                ],
            ]);

        $this->assertDatabaseHas('donations', [
            'id' => $donation->id,
            'status' => 'rejected',
            'verified_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('donation_items', [
            'id' => $item->id,
            'status' => 'disposed',
        ]);
    }

    /**
     * Kategori barang tidak dapat dihapus jika masih digunakan pada transaksi donasi barang (422).
     */
    public function test_cannot_delete_category_with_existing_items(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);
        $category = ItemCategory::factory()->create(['organization_id' => $org->id]);

        $donation = Donation::factory()->create(['organization_id' => $org->id, 'type' => 'goods']);
        DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $category->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/admin/item-categories/{$category->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Staf yang berwenang dapat melihat stok inventaris gudang secara real-time dari database.
     */
    public function test_admin_and_staff_can_view_real_time_warehouse_inventory(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Peduli Insan']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan Amanah Mandiri']);
        [$adminA, $tokenA] = $this->createAdminOrg($orgA);
        [$adminB, $tokenB] = $this->createAdminOrg($orgB);

        $catA = ItemCategory::factory()->create(['organization_id' => $orgA->id, 'name' => 'Bahan Pangan Pokok']);

        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'type' => 'goods',
            'status' => 'verified',
        ]);

        // Item 1: Beras 50 kg (belum disalurkan sama sekali)
        $item1 = DonationItem::factory()->create([
            'donation_id' => $donationA->id,
            'item_category_id' => $catA->id,
            'item_name' => 'Beras Rojolele Super',
            'quantity' => 50.00,
            'distributed_quantity' => 0.00,
            'unit' => 'kg',
            'storage_location' => 'Gudang Utama - Rak B1',
            'status' => 'in_storage',
        ]);

        // Item 2: Mi Instan 20 dus (sudah disalurkan 5 dus, sisa 15 dus)
        $item2 = DonationItem::factory()->create([
            'donation_id' => $donationA->id,
            'item_category_id' => $catA->id,
            'item_name' => 'Mi Instan Kaldu Ayam',
            'quantity' => 20.00,
            'distributed_quantity' => 5.00,
            'unit' => 'dus',
            'storage_location' => 'Gudang Utama - Rak B2',
            'status' => 'in_storage',
        ]);

        // Item 3: Biskuit 10 kaleng (sudah disalurkan seluruhnya, sisa 0, status distributed -> tidak boleh muncul di stok tersedia)
        $item3 = DonationItem::factory()->create([
            'donation_id' => $donationA->id,
            'item_category_id' => $catA->id,
            'item_name' => 'Biskuit Gandum',
            'quantity' => 10.00,
            'distributed_quantity' => 10.00,
            'unit' => 'kaleng',
            'storage_location' => 'Gudang Utama',
            'status' => 'distributed',
        ]);

        // 1. Admin Org A mengakses endpoint inventaris gudang
        \Laravel\Sanctum\Sanctum::actingAs($adminA);
        $responseA = $this->getJson('/api/v1/admin/donations/goods/inventory');

        $responseA->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Daftar stok inventaris barang di gudang berhasil dimuat.',
            ]);

        // Harus ada tepat 2 item yang tersedia
        $data = $responseA->json('data');
        $this->assertCount(2, $data);

        // Validasi akurasi perhitungan sisa kuantitas di database
        $remainingQuantities = collect($data)->pluck('remaining_quantity', 'item_name');
        $this->assertEquals(50.00, $remainingQuantities['Beras Rojolele Super']);
        $this->assertEquals(15.00, $remainingQuantities['Mi Instan Kaldu Ayam']);

        // 2. Isolasi Tenant: Admin Org B mengakses inventaris gudang -> Harus kosong (0 item)
        \Laravel\Sanctum\Sanctum::actingAs($adminB);
        $responseB = $this->getJson('/api/v1/admin/donations/goods/inventory');

        $responseB->assertStatus(200);
        $this->assertCount(0, $responseB->json('data'));
    }
}

