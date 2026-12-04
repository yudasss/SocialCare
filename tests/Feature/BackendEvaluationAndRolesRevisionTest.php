<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Exceptions\BusinessException;
use App\Models\Complaint;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Organization;
use App\Models\PaymentReconciliation;
use App\Models\User;
use App\Services\FinancialReconciliationService;
use App\Services\FinancialService;
use App\Services\MoneyDonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendEvaluationAndRolesRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $orgA;
    protected Organization $orgB;
    protected User $superAdmin;
    protected User $adminOrgA;
    protected User $financeOrgA;
    protected User $verifikatorOrgA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->orgA = Organization::factory()->create(['name' => 'Yayasan Peduli Kasih']);
        $this->orgB = Organization::factory()->create(['name' => 'Lembaga Amanah Mandiri']);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $this->adminOrgA = User::factory()->create(['organization_id' => $this->orgA->id]);
        $this->adminOrgA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $this->financeOrgA = User::factory()->create(['organization_id' => $this->orgA->id]);
        $this->financeOrgA->assignRole(RoleEnum::FINANCE->value);

        $this->verifikatorOrgA = User::factory()->create(['organization_id' => $this->orgA->id]);
        $this->verifikatorOrgA->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);
    }

    /**
     * 1. MAKER-CHECKER TEST: Finance yang membuat pengeluaran TIDAK BISA menyetujui miliknya sendiri.
     */
    public function test_maker_checker_forbids_expense_creator_from_self_approving(): void
    {
        $category = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);

        // Finance membuat pengeluaran (Maker)
        $expense = Expense::create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $category->id,
            'created_by' => $this->financeOrgA->id,
            'expense_code' => 'EXP-TEST-0001',
            'amount' => 500000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Toko Alat Tulis',
            'description' => 'Pembelian ATK Operasional',
            'status' => 'pending',
        ]);

        // Finance mencoba meng-approve pengeluarannya sendiri -> HARUS GAGAL
        $financialService = app(FinancialService::class);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('Prinsip Pemisahan Wewenang (Maker-Checker)');

        $financialService->approveExpense($expense, $this->financeOrgA);
    }

    /**
     * 2. MAKER-CHECKER TEST: Pejabat lain (Admin Organisasi / Pimpinan) BISA menyetujui pengeluaran Finance.
     */
    public function test_maker_checker_allows_another_officer_to_approve_expense(): void
    {
        $financialService = app(FinancialService::class);

        // Berikan saldo awal kas yayasan
        $financialService->recordTransaction(
            $this->orgA->id,
            'credit_donation',
            2000000,
            'Saldo Kas Awal',
            $this->superAdmin
        );

        $category = ExpenseCategory::factory()->create(['organization_id' => $this->orgA->id]);

        $expense = Expense::create([
            'organization_id' => $this->orgA->id,
            'expense_category_id' => $category->id,
            'created_by' => $this->financeOrgA->id,
            'expense_code' => 'EXP-TEST-0002',
            'amount' => 250000,
            'expense_date' => now()->toDateString(),
            'paid_to' => 'Jasa Kurir',
            'description' => 'Ongkos kirim berkas bantuan',
            'status' => 'pending',
        ]);

        // Checker (Admin Organisasi) menyetujui pengeluaran yang dibuat oleh Finance
        $approved = $financialService->approveExpense($expense, $this->adminOrgA);

        $this->assertEquals('approved', $approved->status);
        $this->assertEquals($this->adminOrgA->id, $approved->approved_by);
        $this->assertNotNull($approved->approved_at);
    }

    /**
     * 3. VERIFIKATOR DONASI TEST: Verifikasi manual DITOLAK untuk transaksi Payment Gateway Realtime.
     */
    public function test_verifikator_cannot_manually_verify_realtime_gateway_payment(): void
    {
        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);

        $donation = Donation::factory()->pending()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_method' => 'qris',
            'payment_gateway' => 'simulator',
            'nominal_amount' => 100000,
            'payment_status' => 'pending',
        ]);

        $moneyService = app(MoneyDonationService::class);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('Pemisahan Verifikasi: Transaksi ini menggunakan Payment Gateway Realtime');

        $moneyService->verifyDonation($donation, $this->verifikatorOrgA);
    }

    /**
     * 4. VERIFIKATOR DONASI TEST: Verifikasi manual BERHASIL untuk transfer bank manual.
     */
    public function test_verifikator_can_manually_verify_manual_bank_transfer(): void
    {
        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);

        $donation = Donation::factory()->pending()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_method' => 'manual_bank_transfer',
            'payment_gateway' => 'manual',
            'nominal_amount' => 100000,
            'payment_status' => 'pending',
        ]);

        $moneyService = app(MoneyDonationService::class);
        $verified = $moneyService->verifyDonation($donation, $this->verifikatorOrgA);

        $this->assertEquals('verified', $verified->status);
        $this->assertEquals($this->verifikatorOrgA->id, $verified->verified_by);
    }

    /**
     * 5. REKONSILIASI KEUANGAN TEST: Preview rekonsiliasi gateway vs buku kas.
     */
    public function test_reconciliation_service_matches_gateway_payments_and_ledger(): void
    {
        $financialService = app(FinancialService::class);
        $reconService = app(FinancialReconciliationService::class);

        // 1 donasi gateway lunas
        $program = DonationProgram::factory()->create(['organization_id' => $this->orgA->id]);
        $donation = Donation::factory()->create([
            'organization_id' => $this->orgA->id,
            'donation_program_id' => $program->id,
            'status' => 'verified',
            'type' => 'money',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'payment_method' => 'qris',
            'payment_gateway' => 'simulator',
            'nominal_amount' => 100000,
            'payment_status' => 'paid',
            'paid_at' => now(),
            'gateway_payload' => ['fee' => 700],
        ]);

        // Catat dana masuk ke buku kas
        $financialService->recordTransaction(
            $this->orgA->id,
            'credit_donation',
            100000,
            'Donasi QRIS Masuk',
            $this->superAdmin,
            $program->id,
            'DonationPayment',
            1
        );

        $preview = $reconService->previewReconciliation(
            $this->orgA->id,
            now()->subDays(1)->toDateString(),
            now()->addDays(1)->toDateString()
        );

        $this->assertEquals(1, $preview['total_gateway_transactions']);
        $this->assertEquals(100000, $preview['total_gateway_amount']);
        $this->assertEquals(100000, $preview['total_ledger_amount']);
        $this->assertEquals(0, $preview['discrepancy_amount']);
        $this->assertEquals('matched', $preview['status']);

        // Finalisasi Berita Acara Rekonsiliasi
        $record = $reconService->commitReconciliation(
            $this->orgA->id,
            now()->subDays(1)->toDateString(),
            now()->addDays(1)->toDateString(),
            $this->financeOrgA,
            'Rekonsiliasi berkala mingguan'
        );

        $this->assertInstanceOf(PaymentReconciliation::class, $record);
        $this->assertStringStartsWith('REC-', $record->reconciliation_code);
        $this->assertEquals('matched', $record->status);
    }

    /**
     * 6. LAYANAN PENGADUAN TEST: Alur aduan publik, pelacakan tiket, dan tindak lanjut staf yayasan.
     */
    public function test_public_complaint_submission_tracking_and_resolution(): void
    {
        // 1. Submit aduan via Web POST
        $postRes = $this->post(route('public.complaints.store'), [
            'organization_id' => $this->orgA->id,
            'reporter_name' => 'Siti Khadijah',
            'reporter_email' => 'siti@example.com',
            'reporter_phone' => '081234567890',
            'category' => 'donation_issue',
            'subject' => 'Kendala Bukti Donasi Belum Muncul',
            'description' => 'Saya telah transfer donasi lewat QRIS tetapi bukti pembayaran digital belum tampil di email.',
        ]);

        $postRes->assertRedirect();

        $complaint = Complaint::where('reporter_email', 'siti@example.com')->first();
        $this->assertNotNull($complaint);
        $this->assertStringStartsWith('TKT-', $complaint->ticket_code);
        $this->assertEquals('submitted', $complaint->status);

        // 2. Lacak tiket via Web GET
        $trackRes = $this->get(route('public.complaints.track', [
            'ticket_code' => $complaint->ticket_code,
            'email' => 'siti@example.com',
        ]));
        $trackRes->assertStatus(200);
        $trackRes->assertSee($complaint->ticket_code);
        $trackRes->assertSee('Menunggu Tindak Lanjut');

        // 3. Staf Yayasan menindaklanjuti dan memberi solusi
        $updateRes = $this->actingAs($this->adminOrgA)->post(
            route('admin.complaints.update_status', $complaint),
            [
                'status' => 'resolved',
                'resolution_notes' => 'Kwitansi digital donasi telah diterbitkan ulang dan dikirimkan ke email pelapor.',
            ]
        );
        $updateRes->assertRedirect();

        $complaint->refresh();
        $this->assertEquals('resolved', $complaint->status);
        $this->assertEquals($this->adminOrgA->id, $complaint->handled_by);
        $this->assertNotNull($complaint->resolved_at);

        // 4. Pelapor melacak kembali dan melihat solusi
        $trackAgainRes = $this->get(route('public.complaints.track', [
            'ticket_code' => $complaint->ticket_code,
            'email' => 'siti@example.com',
        ]));
        $trackAgainRes->assertStatus(200);
        $trackAgainRes->assertSee('Tanggapan Resmi Tim Investigasi');
        $trackAgainRes->assertSee('Kwitansi digital donasi telah diterbitkan ulang');
    }

    /**
     * 7. LAYANAN PENGADUAN API TEST: REST API Endpoints untuk pengaduan & rekonsiliasi.
     */
    public function test_api_complaint_and_reconciliation_endpoints(): void
    {
        $token = $this->financeOrgA->createToken('finance_token')->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $token];

        // API Rekonsiliasi Preview
        $reconRes = $this->withHeaders($headers)->getJson(
            '/api/v1/admin/finances/reconciliation?period_start=' . now()->subDays(7)->toDateString() . '&period_end=' . now()->toDateString()
        );
        $reconRes->assertStatus(200);
        $reconRes->assertJsonStructure(['success', 'message', 'data' => ['total_gateway_amount', 'total_ledger_amount', 'status']]);

        // API Public Complaint Store
        $apiCompRes = $this->postJson('/api/v1/complaints', [
            'organization_id' => $this->orgA->id,
            'reporter_name' => 'Budi Auditor',
            'reporter_email' => 'budi.auditor@example.com',
            'category' => 'transparency',
            'subject' => 'Permohonan Data Realisasi Dana Ramadhan',
            'description' => 'Mohon transparansi alokasi dana program Ramadhan untuk audit independen.',
        ]);
        $apiCompRes->assertStatus(201);
        $ticketCode = $apiCompRes->json('data.ticket_code');

        // API Public Complaint Track
        $trackApiRes = $this->getJson("/api/v1/complaints/track?ticket_code={$ticketCode}&reporter_email=budi.auditor@example.com");
        $trackApiRes->assertStatus(200);
        $this->assertEquals($ticketCode, $trackApiRes->json('data.ticket_code'));
    }
}

