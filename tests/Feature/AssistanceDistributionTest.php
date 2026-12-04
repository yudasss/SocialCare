<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssistanceDistributionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper membuat Admin Organisasi dengan token.
     */
    protected function createAdminOrg(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_org_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat Petugas Sosial dengan token.
     */
    protected function createPetugasSosial(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $user->createToken('petugas_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat Penerima Bantuan dengan token.
     */
    protected function createPenerimaBantuan(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PENERIMA_BANTUAN->value);
        $token = $user->createToken('beneficiary_token')->plainTextToken;

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'status' => 'verified',
        ]);

        return [$user, $beneficiary, $token];
    }

    /**
     * 1. Admin Organisasi dapat menjadwalkan penyaluran bantuan sosial dengan status 'planned'.
     */
    public function test_admin_organisasi_can_schedule_distribution_with_planned_status(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id, 'category' => 'goods']);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'approved',
            'approved_amount' => 1000000.00,
        ]);

        $payload = [
            'distribution_date' => now()->addDays(3)->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'planned',
            'notes' => 'Dijadwalkan diantar langsung oleh tim relawan pada hari Sabtu pagi.',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/distributions", $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'planned')
            ->assertJsonPath('data.channel', 'direct_goods');

        $this->assertDatabaseHas('assistance_distributions', [
            'assistance_application_id' => $application->id,
            'status' => 'planned',
            'channel' => 'direct_goods',
        ]);

        // Status permohonan bantuan beralih menjadi 'distributed'
        $this->assertEquals('distributed', $application->fresh()->status);
    }

    /**
     * 2. Petugas Sosial dapat mencatat penyaluran langsung 'completed' dengan rincian barang, dana, dan bukti serah terima.
     */
    public function test_petugas_sosial_can_record_completed_distribution_with_items_funds_and_proofs(): void
    {
        Storage::fake('public');

        $org = Organization::factory()->create();
        [$petugas, $token] = $this->createPetugasSosial($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'approved',
        ]);

        $handoverProof = UploadedFile::fake()->image('serah_terima.jpg', 800, 600);
        $signature = UploadedFile::fake()->image('tanda_tangan.png', 400, 200);

        $payload = [
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'completed',
            'notes' => 'Bantuan sembako dan santunan tunai diserahkan langsung kepada penerima.',
            'handover_proof' => $handoverProof,
            'recipient_signature' => $signature,
            'items' => [
                [
                    'item_name' => 'Beras Premium 10kg',
                    'quantity' => 1,
                    'unit' => 'karung',
                    'notes' => 'Kondisi baik dan tersegel',
                ],
                [
                    'item_name' => 'Minyak Goreng 2L',
                    'quantity' => 2,
                    'unit' => 'pouch',
                    'notes' => 'Exp 2027',
                ],
            ],
            'funds' => [
                [
                    'amount' => 500000.00,
                    'payment_method' => 'cash',
                    'disbursement_reference' => 'KW-BANSOS-001',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/distributions", $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonCount(1, 'data.funds');

        // Status permohonan bantuan otomatis selesai (completed)
        $this->assertEquals('completed', $application->fresh()->status);

        $this->assertDatabaseHas('distribution_items', [
            'item_name' => 'Beras Premium 10kg',
            'unit' => 'karung',
        ]);

        $this->assertDatabaseHas('distribution_funds', [
            'amount' => 500000.00,
            'payment_method' => 'cash',
            'disbursement_reference' => 'KW-BANSOS-001',
        ]);
    }

    /**
     * 3. Penyaluran bantuan ditolak jika status permohonan belum 'approved' (misal masih 'submitted' atau 'rejected').
     */
    public function test_cannot_create_distribution_for_unapproved_application(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'submitted', // Belum di-review atau di-approve
        ]);

        $payload = [
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/distributions", $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 4. Menyalurkan barang yang terhubung ke stok donasi (donation_items) mengupdate distributed_quantity dan status stok.
     */
    public function test_distribution_with_donation_item_updates_stock_and_status(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'approved',
        ]);

        // Stok donasi barang masuk
        $itemCategory = ItemCategory::factory()->create(['organization_id' => $org->id]);
        $donation = Donation::factory()->create(['organization_id' => $org->id, 'type' => 'goods']);
        $donationItem = DonationItem::factory()->create([
            'donation_id' => $donation->id,
            'item_category_id' => $itemCategory->id,
            'item_name' => 'Selimut Hangat',
            'quantity' => 10.00,
            'distributed_quantity' => 2.00,
            'status' => 'received',
        ]);

        $payload = [
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'completed',
            'items' => [
                [
                    'donation_item_id' => $donationItem->id,
                    'item_name' => 'Selimut Hangat',
                    'quantity' => 8.00, // Menyalurkan sisa 8 unit
                    'unit' => 'pcs',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/distributions", $payload);

        $response->assertStatus(201);

        $donationItem->refresh();
        $this->assertEquals(10.00, (float) $donationItem->distributed_quantity);
        $this->assertEquals('distributed', $donationItem->status);
    }

    /**
     * 5. Admin atau Petugas dapat memperbarui status penyaluran ke 'completed' dan melampirkan berkas bukti serah terima.
     */
    public function test_admin_can_update_distribution_status_to_completed_with_handover_proof(): void
    {
        Storage::fake('public');

        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'distributed',
        ]);

        $distribution = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'in_transit',
        ]);

        $proof = UploadedFile::fake()->image('bukti_antar.jpg', 640, 480);
        $sig = UploadedFile::fake()->image('ttd_penerima.png', 300, 150);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/assistance-distributions/{$distribution->id}/status", [
                'status' => 'completed',
                'notes' => 'Paket telah diterima dengan baik oleh bapak kepala keluarga.',
                'handover_proof' => $proof,
                'recipient_signature' => $sig,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'completed');

        $this->assertNotNull($response->json('data.handover_proof_url'));
        $this->assertNotNull($response->json('data.recipient_signature_url'));

        // Permohonan bantuan otomatis menjadi 'completed'
        $this->assertEquals('completed', $application->fresh()->status);
    }

    /**
     * 6. Admin dapat melihat daftar seluruh penyaluran dengan filter status.
     */
    public function test_admin_can_list_and_filter_distributions(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'approved',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'planned',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/assistance-distributions?status=completed');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'completed');
    }

    /**
     * 7. Anti-IDOR: Admin Organisasi tidak dapat membuat penyaluran atau mengakses data penyaluran yayasan lain (404 tenant isolation).
     */
    public function test_anti_idor_cannot_distribute_or_access_other_organization_application(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        [$adminA, $tokenA] = $this->createAdminOrg($orgA);

        $beneficiaryB = Beneficiary::factory()->create(['organization_id' => $orgB->id]);
        $typeB = AssistanceType::factory()->create(['organization_id' => $orgB->id]);
        $applicationB = AssistanceApplication::factory()->create([
            'organization_id' => $orgB->id,
            'beneficiary_id' => $beneficiaryB->id,
            'assistance_type_id' => $typeB->id,
            'status' => 'approved',
        ]);

        // Coba jadwalkan penyaluran untuk pengajuan milik Org B menggunakan token Admin Org A
        $responseCreate = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationB->id}/distributions", [
                'distribution_date' => now()->toDateString(),
                'channel' => 'direct_goods',
            ]);

        $responseCreate->assertStatus(404);

        // Buat penyaluran sah milik Org B
        $distributionB = AssistanceDistribution::factory()->create([
            'organization_id' => $orgB->id,
            'assistance_application_id' => $applicationB->id,
        ]);

        // Coba akses detail penyaluran Org B oleh Admin Org A
        $responseShow = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/admin/assistance-distributions/{$distributionB->id}");

        $responseShow->assertStatus(404);
    }

    /**
     * 8. Penerima Bantuan dapat melihat riwayat penyaluran atas pengajuannya sendiri lewat portal.
     */
    public function test_beneficiary_can_view_distributions_of_own_application_via_portal(): void
    {
        $org = Organization::factory()->create();
        [$userBen, $beneficiary, $tokenBen] = $this->createPenerimaBantuan($org);

        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'completed',
        ]);

        $distribution = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$tokenBen}")
            ->getJson("/api/v1/beneficiary-portal/applications/{$application->id}/distributions");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.distribution_code', $distribution->distribution_code);
    }

    /**
     * 9. Penerima Bantuan tidak dapat melihat penyaluran milik penerima bantuan lain.
     */
    public function test_beneficiary_cannot_view_distributions_of_another_beneficiary_application(): void
    {
        $org = Organization::factory()->create();
        [$userA, $beneficiaryA, $tokenA] = $this->createPenerimaBantuan($org);
        [$userB, $beneficiaryB, $tokenB] = $this->createPenerimaBantuan($org);

        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $applicationB = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiaryB->id,
            'assistance_type_id' => $type->id,
            'status' => 'completed',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $applicationB->id,
            'status' => 'completed',
        ]);

        // User A mencoba melihat penyaluran milik pengajuan User B
        $response = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson("/api/v1/beneficiary-portal/applications/{$applicationB->id}/distributions");

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
