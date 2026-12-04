<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationItem;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\ItemCategory;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndUserJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * 1. Pengujian Master Seeder Pipeline:
     * Memastikan DatabaseSeeder & DemoDataSeeder mengisi seluruh data master dan relasi
     * multi-tenant, pengguna, program, transaksi, bansos, dan buku besar secara konsisten.
     */
    public function test_seeder_pipeline_populates_full_demo_database_correctly(): void
    {
        $this->seed(DemoDataSeeder::class);

        // Verifikasi Organisasi Demo
        $this->assertDatabaseHas('organizations', ['slug' => 'yayasan-peduli-kasih-nusantara', 'status' => 'active']);
        $this->assertDatabaseHas('organizations', ['slug' => 'lembaga-amanah-sosial-mandiri', 'status' => 'active']);

        // Verifikasi Akun Pengguna Demo
        $this->assertDatabaseHas('users', ['email' => 'admin.peduli@socialcare.org']);
        $this->assertDatabaseHas('users', ['email' => 'petugas.budi@socialcare.org']);
        $this->assertDatabaseHas('users', ['email' => 'donatur.ahmad@gmail.com']);
        $this->assertDatabaseHas('users', ['email' => 'mustahik.joko@gmail.com']);

        // Verifikasi Program Donasi & Kategori
        $this->assertDatabaseHas('donation_programs', ['slug' => 'paket-sembako-ramadhan-1447h', 'status' => 'active']);
        $this->assertDatabaseHas('item_categories', ['slug' => 'paket-sembako-pokok']);
        $this->assertDatabaseHas('assistance_types', ['slug' => 'paket-sembako-keluarga']);

        // Verifikasi Transaksi Donasi & Ledger Kas Masuk
        $this->assertDatabaseHas('donations', ['donation_code' => 'DON-202611-0001', 'status' => 'verified']);
        $this->assertDatabaseHas('fund_transactions', ['transaction_code' => 'TXN-202611-0001', 'type' => 'credit_donation']);

        // Verifikasi Penerima Bansos & Alur Penyaluran
        $this->assertDatabaseHas('beneficiaries', ['nik' => '3201011205800001', 'status' => 'verified']);
        $this->assertDatabaseHas('assistance_applications', ['application_code' => 'APP-202611-0001', 'status' => 'approved']);
        $this->assertDatabaseHas('beneficiary_surveys', ['housing_score' => 85.00]);
        $this->assertDatabaseHas('assistance_distributions', ['distribution_code' => 'DST-202611-0001', 'status' => 'completed']);
        $this->assertDatabaseHas('expenses', ['expense_code' => 'EXP-202611-0001', 'status' => 'approved']);
        $this->assertDatabaseHas('fund_transactions', ['transaction_code' => 'TXN-202611-0002', 'type' => 'debit_expense']);

        // Uji Login menggunakan kredensial hasil seed
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin.peduli@socialcare.org',
            'password' => 'Password123!@#',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'admin.peduli@socialcare.org');
    }

    /**
     * 2. Pengujian Full User Journey E2E (Uang):
     * Donatur checkout donasi uang -> Verifikasi admin -> Kas bertambah ->
     * Mustahik apply bansos via portal -> Petugas survei & skor kelayakan ->
     * Admin approve bansos -> Jadwal & Penyaluran bantuan -> Transparansi publik & Arus kas terupdate.
     */
    public function test_e2e_complete_money_donation_to_assistance_distribution_flow(): void
    {
        $org = Organization::factory()->create();

        // 1. Setup Akun Aktor
        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $adminToken = $admin->createToken('admin_token')->plainTextToken;

        $petugas = User::factory()->create(['organization_id' => $org->id]);
        $petugas->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $petugasToken = $petugas->createToken('petugas_token')->plainTextToken;

        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);
        $donorToken = $donor->createToken('donor_token')->plainTextToken;

        $beneficiaryUser = User::factory()->create();
        $beneficiaryUser->assignRole(RoleEnum::PENERIMA_BANTUAN->value);
        $benToken = $beneficiaryUser->createToken('ben_token')->plainTextToken;

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $beneficiaryUser->id,
            'full_name' => 'Joko Susanto',
            'status' => 'verified',
        ]);

        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'target_amount' => 10000000,
            'collected_amount' => 0,
            'status' => 'active',
            'is_published' => true,
        ]);

        $assistanceType = AssistanceType::factory()->create([
            'organization_id' => $org->id,
            'category' => 'cash',
            'standard_amount' => 500000,
        ]);

        // LANGKAH A: Donatur melihat katalog program publik
        $catalogResponse = $this->getJson('/api/v1/programs');
        $catalogResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // LANGKAH B: Donatur melakukan donasi uang
        $this->app['auth']->forgetGuards();
        $donateResponse = $this->withHeader('Authorization', "Bearer {$donorToken}")
            ->postJson('/api/v1/donations/money', [
                'organization_id' => $org->id,
                'donation_program_id' => $program->id,
                'nominal_amount' => 1000000,
                'donor_name' => 'Ahmad Fauzi',
                'donor_email' => 'donatur.ahmad@gmail.com',
                'donor_phone' => '081234567890',
                'payment_method' => 'manual_bank_transfer',
            ]);

        $donateResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $donationCode = $donateResponse->json('data.donation_code');
        $donationId = $donateResponse->json('data.id');

        // LANGKAH C: Donatur mengunggah bukti transfer
        $proofFile = UploadedFile::fake()->image('bukti_transfer.jpg');
        $proofResponse = $this->withHeader('Authorization', "Bearer {$donorToken}")
            ->postJson("/api/v1/donations/{$donationCode}/payment-proof", [
                'proof' => $proofFile,
            ]);

        $proofResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // LANGKAH D: Admin Organisasi memverifikasi donasi
        $this->app['auth']->forgetGuards();
        $verifyResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson("/api/v1/admin/donations/money/{$donationId}/verify");

        $verifyResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'verified');

        // Verifikasi saldo program bertambah secara atomik
        $program->refresh();
        $this->assertEquals(1000000.00, (float) $program->collected_amount);

        // LANGKAH E: Penerima Bantuan mengajukan permohonan bantuan via Portal
        $this->app['auth']->forgetGuards();
        $applyResponse = $this->withHeader('Authorization', "Bearer {$benToken}")
            ->postJson('/api/v1/beneficiary-portal/applications', [
                'organization_id' => $org->id,
                'assistance_type_id' => $assistanceType->id,
                'donation_program_id' => $program->id,
                'requested_amount' => 500000,
                'urgency_level' => 'high',
                'reason_of_need' => 'Membutuhkan bantuan darurat untuk biaya pengobatan.',
            ]);

        $applyResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $applicationId = $applyResponse->json('data.id');
        $application = AssistanceApplication::find($applicationId);

        // LANGKAH F: Petugas Sosial melakukan survei lapangan
        $this->app['auth']->forgetGuards();
        $surveyResponse = $this->withHeader('Authorization', "Bearer {$petugasToken}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationId}/surveys", [
                'survey_date' => now()->toDateString(),
                'location_address' => 'Jl. Mawar No. 12',
                'housing_score' => 85,
                'economic_score' => 90,
                'recommendation' => 'highly_recommended',
                'field_findings' => 'Kondisi ekonomi keluarga prasejahtera dan mendesak.',
            ]);

        $surveyResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        // LANGKAH G: Petugas Sosial / Asesor melakukan penilaian kelayakan
        $assessResponse = $this->withHeader('Authorization', "Bearer {$petugasToken}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationId}/assessments", [
                'final_score' => 87.5,
                'eligibility_decision' => 'eligible',
                'assessment_summary' => 'Sangat layak menerima bantuan dana tunai.',
            ]);

        $assessResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.eligibility_decision', 'eligible');

        // LANGKAH H: Admin mereview dan menyetujui pengajuan bansos
        $this->app['auth']->forgetGuards();
        $reviewResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationId}/review", [
                'status' => 'approved',
                'approved_amount' => 500000,
                'officer_notes' => 'Disetujui penuh sesuai rekomendasi survei.',
            ]);

        $reviewResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'approved');

        // LANGKAH I: Petugas sosial mencatat penyaluran langsung dengan dokumentasi serah terima
        $handoverProof = UploadedFile::fake()->image('serah_terima.jpg');
        $recipientSign = UploadedFile::fake()->image('tanda_tangan.png');

        $this->app['auth']->forgetGuards();
        $distResponse = $this->withHeader('Authorization', "Bearer {$petugasToken}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationId}/distributions", [
                'distribution_date' => now()->toDateString(),
                'channel' => 'direct_goods',
                'status' => 'completed',
                'notes' => 'Bantuan telah diserahkan di kediaman penerima.',
                'funds' => [
                    [
                        'amount' => 500000,
                        'payment_method' => 'cash',
                        'disbursement_reference' => 'CASH-OUT-001',
                    ],
                ],
                'handover_proof' => $handoverProof,
                'recipient_signature' => $recipientSign,
            ]);

        $distResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'completed');

        // Status permohonan bansos otomatis menjadi completed
        $this->assertEquals('completed', $application->fresh()->status);

        // LANGKAH J: Verifikasi Transparansi Publik (Nama disamarkan untuk privasi)
        $transparencyResponse = $this->getJson("/api/v1/transparency/programs/{$program->slug}");
        $transparencyResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.program.slug', $program->slug)
            ->assertJsonPath('data.statistics.verified_donations_count', 1);

        // LANGKAH K: Verifikasi Laporan Donasi Admin
        $this->app['auth']->forgetGuards();
        $donationReportResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->getJson('/api/v1/admin/reports/donations');

        $donationReportResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.verified_money_total', 1000000);
    }

    /**
     * 3. Pengujian Full User Journey E2E (Barang Donasi):
     * Donatur input donasi barang -> Update resi kurir -> Admin terima & masukkan ke rak gudang ->
     * Penerima bantuan apply -> Penyaluran barang memotong stok gudang secara otomatis.
     */
    public function test_e2e_complete_goods_donation_to_inventory_distribution_flow(): void
    {
        $org = Organization::factory()->create();

        [$admin, $adminToken] = $this->createAdminUser($org);
        [$petugas, $petugasToken] = $this->createPetugasUser($org);

        $donor = User::factory()->create();
        $donor->assignRole(RoleEnum::DONATUR->value);
        $donorToken = $donor->createToken('donor_token')->plainTextToken;

        $beneficiaryUser = User::factory()->create();
        $beneficiaryUser->assignRole(RoleEnum::PENERIMA_BANTUAN->value);
        $benToken = $beneficiaryUser->createToken('ben_token')->plainTextToken;

        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'user_id' => $beneficiaryUser->id,
            'status' => 'verified',
        ]);

        $itemCat = ItemCategory::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create([
            'organization_id' => $org->id,
            'category' => 'goods',
        ]);

        // 1. Donatur membuat donasi barang
        $this->app['auth']->forgetGuards();
        $donateGoodsResponse = $this->withHeader('Authorization', "Bearer {$donorToken}")
            ->postJson('/api/v1/donations/goods', [
                'organization_id' => $org->id,
                'donor_name' => 'Siti Rahmawati',
                'donor_email' => 'donatur.siti@gmail.com',
                'donor_phone' => '081298765432',
                'delivery_method' => 'courier',
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE12345678',
                'items' => [
                    [
                        'item_category_id' => $itemCat->id,
                        'item_name' => 'Paket Beras Premium 5kg',
                        'quantity' => 50,
                        'unit' => 'karung',
                        'estimated_value' => 3500000,
                        'condition' => 'new',
                        'notes' => 'Beras kualitas super dalam karung kedap udara.',
                    ],
                ],
            ]);

        $donateGoodsResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $donationCode = $donateGoodsResponse->json('data.donation_code');
        $donationId = $donateGoodsResponse->json('data.id');

        // 2. Donatur update informasi resi pengiriman
        $deliveryResponse = $this->withHeader('Authorization', "Bearer {$donorToken}")
            ->postJson("/api/v1/donations/{$donationCode}/delivery", [
                'delivery_method' => 'courier',
                'courier_name' => 'JNE Express',
                'tracking_number' => 'JNE99887766',
            ]);

        $deliveryResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        // 3. Admin menerima barang di gudang dan verifikasi lokasi simpan
        $donationItem = DonationItem::where('donation_id', $donationId)->first();

        $this->app['auth']->forgetGuards();
        $receiveResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson("/api/v1/admin/donations/goods/{$donationId}/receive", [
                'items' => [
                    [
                        'id' => $donationItem->id,
                        'storage_location' => 'Gudang Utama - Rak B02',
                        'status' => 'in_storage',
                    ],
                ],
                'notes' => 'Barang diterima lengkap 50 karung dalam kondisi baik.',
            ]);

        $receiveResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $donationItem->refresh();
        $this->assertEquals('in_storage', $donationItem->status);
        $this->assertEquals('Gudang Utama - Rak B02', $donationItem->storage_location);

        // 4. Pengajuan bansos barang dibuat dan disetujui
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'approved',
            'approved_amount' => 10,
        ]);

        // 5. Penyaluran barang mengeksekusi pemotongan stok gudang
        $this->app['auth']->forgetGuards();
        $distResponse = $this->withHeader('Authorization', "Bearer {$petugasToken}")
            ->postJson("/api/v1/admin/assistance-applications/{$application->id}/distributions", [
                'distribution_date' => now()->toDateString(),
                'channel' => 'direct_goods',
                'status' => 'completed',
                'items' => [
                    [
                        'donation_item_id' => $donationItem->id,
                        'item_name' => 'Paket Beras Premium 5kg',
                        'quantity' => 10,
                        'unit' => 'karung',
                    ],
                ],
            ]);

        $distResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $donationItem->refresh();
        $this->assertEquals(10.00, (float) $donationItem->distributed_quantity);
        $this->assertEquals(40.00, (float) $donationItem->remaining_quantity);
        $this->assertEquals('in_storage', $donationItem->status);
    }

    /**
     * 4. Pengujian Tata Kelola Keuangan & Proteksi Overdraft:
     * Pengeluaran operasional dicatat (status pending), disetujui admin,
     * mutasi debit kas terbentuk, dan pengeluaran melebihi sisa saldo kas (overdraft) ditolak tegas dengan HTTP 422.
     */
    public function test_e2e_operational_expense_and_financial_governance_flow(): void
    {
        $org = Organization::factory()->create();
        [$admin, $adminToken] = $this->createAdminUser($org);
        [$finance, $financeToken] = $this->createFinanceUser($org);

        // Suntik saldo awal kas organisasi sebesar Rp 1.000.000 melalui transaksi donasi
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 1000000,
            'balance_after' => 1000000,
            'transaction_date' => now()->subDay(),
        ]);

        $expCat = ExpenseCategory::factory()->create(['organization_id' => $org->id]);

        // 1. Buat catatan pengeluaran operasional pending sebesar Rp 300.000 oleh Finance (Maker)
        $this->app['auth']->forgetGuards();
        $expenseResponse = $this->withHeader('Authorization', "Bearer {$financeToken}")
            ->postJson('/api/v1/admin/expenses', [
                'expense_category_id' => $expCat->id,
                'amount' => 300000,
                'status' => 'pending',
                'expense_date' => now()->toDateString(),
                'paid_to' => 'Jasa Angkut Logistik',
                'description' => 'Biaya armada pengangkutan bantuan sembako ke pelosok.',
            ]);

        $expenseResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending');

        $expenseId = $expenseResponse->json('data.id');

        // 2. Setujui pengeluaran operasional oleh Admin (Checker - Two-phase approval Maker-Checker)
        $this->app['auth']->forgetGuards();
        $approveResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson("/api/v1/admin/expenses/{$expenseId}/approve");

        $approveResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'approved');

        // 3. Verifikasi saldo berkurang di ringkasan keuangan
        $summaryResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->getJson('/api/v1/admin/finances/summary');

        $summaryResponse->assertStatus(200)
            ->assertJsonPath('data.current_balance', 700000);

        // 4. Proteksi Overdraft: Ajukan pengeluaran Rp 2.000.000 (melebihi sisa kas Rp 700.000)
        $overdraftResponse = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson('/api/v1/admin/expenses', [
                'expense_category_id' => $expCat->id,
                'amount' => 2000000,
                'status' => 'approved',
                'expense_date' => now()->toDateString(),
                'paid_to' => 'Pihak Ketiga',
                'description' => 'Upaya pengeluaran melebihi kas yang tersedia.',
            ]);

        $overdraftResponse->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 5. Pengujian Isolasi Multi-Tenant Anti-IDOR Sepanjang Siklus Hidup:
     * Menjamin organisasi lain tidak dapat mengakses, mengubah, menyetujui,
     * maupun menyalurkan data milik organisasi lain (HTTP 404 Not Found).
     */
    public function test_e2e_multi_tenant_anti_idor_isolation_throughout_lifecycle(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        [$adminA, $tokenA] = $this->createAdminUser($orgA);
        [$adminB, $tokenB] = $this->createAdminUser($orgB);

        // Program milik Org A
        $programA = DonationProgram::factory()->create(['organization_id' => $orgA->id]);

        // Donasi milik Org A
        $donationA = Donation::factory()->create([
            'organization_id' => $orgA->id,
            'donation_program_id' => $programA->id,
            'status' => 'pending',
        ]);

        // Permohonan bantuan milik Org A
        $applicationA = AssistanceApplication::factory()->create([
            'organization_id' => $orgA->id,
            'status' => 'in_review',
        ]);

        // Admin Org B mencoba verifikasi donasi milik Org A -> 404
        $this->app['auth']->forgetGuards();
        $idorDonation = $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->postJson("/api/v1/admin/donations/money/{$donationA->id}/verify");
        $idorDonation->assertStatus(404);

        // Admin Org B mencoba mereview pengajuan milik Org A -> 404
        $this->app['auth']->forgetGuards();
        $idorReview = $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationA->id}/review", [
                'status' => 'approved',
                'approved_amount' => 100000,
            ]);
        $idorReview->assertStatus(404);

        // Admin Org B mencoba menjadwalkan penyaluran untuk pengajuan milik Org A -> 404
        $this->app['auth']->forgetGuards();
        $idorDist = $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->postJson("/api/v1/admin/assistance-applications/{$applicationA->id}/distributions", [
                'distribution_date' => now()->toDateString(),
                'channel' => 'direct_goods',
            ]);
        $idorDist->assertStatus(404);
    }

    /**
     * Helper membuat Admin Organisasi.
     */
    private function createAdminUser(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $user->createToken('admin_token')->plainTextToken;

        return [$user, $token];
    }

    private function createFinanceUser(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::FINANCE->value);
        $token = $user->createToken('finance_token')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Helper membuat Petugas Sosial.
     */
    private function createPetugasUser(Organization $org): array
    {
        $user = User::factory()->create(['organization_id' => $org->id]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);
        $token = $user->createToken('petugas_token')->plainTextToken;

        return [$user, $token];
    }
}
