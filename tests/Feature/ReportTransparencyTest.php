<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DistributionFund;
use App\Models\DistributionItem;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTransparencyTest extends TestCase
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
     * 1. Publik dapat mengakses laporan transparansi program donasi dengan identitas tersamar (masked).
     */
    public function test_public_can_view_program_transparency_report_with_masked_identities(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Peduli Umat']);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Bantu Renovasi Sekolah Pelosok',
            'slug' => 'bantu-renovasi-sekolah-pelosok',
            'target_amount' => 50000000.00,
            'collected_amount' => 15000000.00,
            'status' => 'active',
            'is_published' => true,
        ]);

        // Donasi 1 (non-anonim)
        $donation1 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donor_name' => 'Budi Santoso',
            'is_anonymous' => false,
            'status' => 'verified',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation1->id,
            'nominal_amount' => 1000000.00,
            'payment_status' => 'paid',
        ]);

        // Donasi 2 (anonim)
        $donation2 = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donor_name' => 'Agus Priyono',
            'is_anonymous' => true,
            'status' => 'verified',
            'type' => 'money',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $donation2->id,
            'nominal_amount' => 500000.00,
            'payment_status' => 'paid',
        ]);

        // Penyaluran bantuan yang terhubung ke program
        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Siti Rahmawati',
        ]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'donation_program_id' => $program->id,
            'status' => 'completed',
        ]);
        $distribution = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'completed',
            'channel' => 'direct_goods',
        ]);
        DistributionItem::factory()->create([
            'assistance_distribution_id' => $distribution->id,
            'item_name' => 'Paket Semen 20 Sak',
            'quantity' => 20,
            'unit' => 'sak',
        ]);
        DistributionFund::factory()->create([
            'assistance_distribution_id' => $distribution->id,
            'amount' => 2500000.00,
        ]);

        // Akses tanpa token autentikasi (publik)
        $response = $this->getJson("/api/v1/transparency/programs/{$program->slug}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.program.slug', 'bantu-renovasi-sekolah-pelosok')
            ->assertJsonPath('data.statistics.verified_donations_count', 2)
            ->assertJsonPath('data.statistics.beneficiaries_served_count', 1);

        // Verifikasi penyamaran nama donatur
        $donors = $response->json('data.recent_donors');
        $this->assertEquals('Hamba Allah', $donors[0]['donor_name']);
        $this->assertStringContainsString('*', $donors[1]['donor_name']); // B*** S***

        // Verifikasi penyamaran nama penerima manfaat
        $distributions = $response->json('data.recent_distributions');
        $this->assertStringContainsString('*', $distributions[0]['beneficiary_name']); // S*** R***
    }

    /**
     * 2. Publik dapat mengakses ringkasan transparansi kinerja organisasi.
     */
    public function test_public_can_view_organization_transparency_report(): void
    {
        $org = Organization::factory()->create([
            'name' => 'Yayasan Berkah Nusantara',
            'slug' => 'yayasan-berkah-nusantara',
        ]);

        DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'status' => 'active',
            'is_published' => true,
        ]);

        $response = $this->getJson("/api/v1/transparency/organizations/{$org->slug}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.organization.slug', 'yayasan-berkah-nusantara')
            ->assertJsonPath('data.statistics.total_programs', 1);
    }

    /**
     * 3. Admin Organisasi dapat mengakses laporan arus kas (Cash Flow) dengan saldo awal, mutasi, dan saldo akhir.
     */
    public function test_admin_organisasi_can_view_cash_flow_report(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // Mutasi sebelum periode filter (misal 5 hari lalu)
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 3000000.00,
            'balance_after' => 3000000.00,
            'transaction_date' => now()->subDays(5),
        ]);

        // Mutasi dalam periode (hari ini)
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 2000000.00,
            'balance_after' => 5000000.00,
            'transaction_date' => now(),
        ]);
        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'debit_expense',
            'amount' => 1000000.00,
            'balance_after' => 4000000.00,
            'transaction_date' => now(),
        ]);

        $dateFrom = now()->subDays(2)->toDateString();
        $dateTo = now()->addDay()->toDateString();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/admin/reports/cash-flow?date_from={$dateFrom}&date_to={$dateTo}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.opening_balance', 3000000)
            ->assertJsonPath('data.summary.total_credit', 2000000)
            ->assertJsonPath('data.summary.total_debit', 1000000)
            ->assertJsonPath('data.summary.net_change', 1000000)
            ->assertJsonPath('data.summary.closing_balance', 4000000);
    }

    /**
     * 4. Admin Organisasi dapat melihat laporan donasi masuk dengan ringkasan agregat.
     */
    public function test_admin_organisasi_can_view_donations_report_with_aggregates(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $don1 = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'money',
            'status' => 'verified',
            'donor_email' => 'donatur1@example.com',
        ]);
        DonationPayment::factory()->create([
            'donation_id' => $don1->id,
            'nominal_amount' => 1000000.00,
        ]);

        $don2 = Donation::factory()->create([
            'organization_id' => $org->id,
            'type' => 'goods',
            'status' => 'verified',
            'donor_email' => 'donatur2@example.com',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/reports/donations');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.total_donations', 2)
            ->assertJsonPath('data.summary.verified_money_total', 1000000)
            ->assertJsonPath('data.summary.verified_goods_total', 1)
            ->assertJsonPath('data.summary.unique_donors_count', 2);
    }

    /**
     * 5. Admin Organisasi dapat melihat laporan penyaluran bantuan sosial.
     */
    public function test_admin_organisasi_can_view_distributions_report_with_aggregates(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $beneficiary = Beneficiary::factory()->create(['organization_id' => $org->id]);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id]);
        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'status' => 'completed',
        ]);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'status' => 'completed',
            'channel' => 'direct_goods',
        ]);

        DistributionFund::factory()->create([
            'assistance_distribution_id' => $dist->id,
            'amount' => 750000.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/reports/distributions');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.total_distributions', 1)
            ->assertJsonPath('data.summary.total_funds_disbursed', 750000)
            ->assertJsonPath('data.summary.beneficiaries_served_count', 1);
    }

    /**
     * 6. Admin Organisasi dapat melihat laporan pengeluaran dengan breakdown kategori.
     */
    public function test_admin_organisasi_can_view_expenses_report_with_category_breakdown(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        $cat = ExpenseCategory::factory()->create(['organization_id' => $org->id, 'name' => 'Operasional']);
        Expense::factory()->create([
            'organization_id' => $org->id,
            'expense_category_id' => $cat->id,
            'amount' => 500000.00,
            'status' => 'approved',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/reports/expenses');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.total_expense_amount', 500000)
            ->assertJsonPath('data.summary.approved_expense_amount', 500000);
    }

    /**
     * 7. Admin dapat mengunduh berkas ekspor CSV arus kas.
     */
    public function test_admin_organisasi_can_export_cash_flow_csv(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        FundTransaction::factory()->create([
            'organization_id' => $org->id,
            'type' => 'credit_donation',
            'amount' => 1000000.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->get('/api/v1/admin/reports/export/cash-flow');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('cash_flow_', $response->headers->get('content-disposition'));
    }

    /**
     * 8. Admin dapat mengunduh berkas ekspor CSV donasi, distribusi, dan pengeluaran.
     */
    public function test_admin_organisasi_can_export_other_reports_csv(): void
    {
        $org = Organization::factory()->create();
        [$admin, $token] = $this->createAdminOrg($org);

        // Donasi CSV
        $resDon = $this->withHeader('Authorization', "Bearer {$token}")
            ->get('/api/v1/admin/reports/export/donations');
        $resDon->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resDon->headers->get('content-type'));

        // Penyaluran CSV
        $resDist = $this->withHeader('Authorization', "Bearer {$token}")
            ->get('/api/v1/admin/reports/export/distributions');
        $resDist->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resDist->headers->get('content-type'));

        // Pengeluaran CSV
        $resExp = $this->withHeader('Authorization', "Bearer {$token}")
            ->get('/api/v1/admin/reports/export/expenses');
        $resExp->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resExp->headers->get('content-type'));
    }

    /**
     * 9. Pengguna unauthenticated ditolak mengakses laporan admin (401).
     */
    public function test_unauthenticated_user_cannot_access_admin_reports(): void
    {
        $response = $this->getJson('/api/v1/admin/reports/cash-flow');
        $response->assertStatus(401);
    }
}

