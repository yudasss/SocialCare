<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransaction;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Cache::flush();
    }

    /**
     * 1. Verifikasi Keberadaan Composite Index pada Seluruh Tabel Inti Sistem.
     */
    public function test_composite_indexes_exist_on_core_tables(): void
    {
        // 1. donation_programs
        $programIndexes = array_column(Schema::getIndexes('donation_programs'), 'name');
        $this->assertContains('idx_programs_published_status', $programIndexes);
        $this->assertContains('idx_programs_org_published_status', $programIndexes);

        // 2. donations
        $donationIndexes = array_column(Schema::getIndexes('donations'), 'name');
        $this->assertContains('idx_donations_program_status', $donationIndexes);
        $this->assertContains('idx_donations_org_type_status', $donationIndexes);

        // 3. assistance_applications
        $appIndexes = array_column(Schema::getIndexes('assistance_applications'), 'name');
        $this->assertContains('idx_applications_program_status', $appIndexes);
        $this->assertContains('idx_applications_org_urgency_status', $appIndexes);

        // 4. expenses
        $expenseIndexes = array_column(Schema::getIndexes('expenses'), 'name');
        $this->assertContains('idx_expenses_org_status_date', $expenseIndexes);

        // 5. fund_transactions
        $fundIndexes = array_column(Schema::getIndexes('fund_transactions'), 'name');
        $this->assertContains('idx_fund_tx_org_type_date', $fundIndexes);

        // 6. assistance_distributions
        $distIndexes = array_column(Schema::getIndexes('assistance_distributions'), 'name');
        $this->assertContains('idx_distributions_org_status_date', $distIndexes);
    }

    /**
     * 2. Eliminasi N+1 Problem pada Listing Program Donasi Publik.
     * Menguji bahwa eager loading category dan organization menjaga query count konstan.
     */
    public function test_public_programs_listing_eliminates_n_plus_one_queries(): void
    {
        Cache::flush();
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        // Buat 10 program donasi aktif
        DonationProgram::factory()->count(10)->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'status' => 'active',
            'is_published' => true,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/api/v1/programs?per_page=10');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Dengan eager loading: 1 query count + 1 query programs + 1 query category + 1 query organization = <= 5 queries
        // Tanpa eager loading: 1 + 1 + 10 (category) + 10 (org) = 22 queries (N+1)
        $this->assertLessThanOrEqual(5, count($queries), 'Query count must not exceed 5 for 10 programs due to eager loading.');
    }

    /**
     * 3. Eliminasi N+1 Problem pada Listing Donasi Uang Admin.
     * Menguji bahwa eager loading program, payment, dan user menjaga query count konstan.
     */
    public function test_admin_money_donations_listing_eliminates_n_plus_one_queries(): void
    {
        $org = Organization::factory()->create();
        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $program = DonationProgram::factory()->create(['organization_id' => $org->id]);

        // Buat 8 transaksi donasi uang dengan payment dan user
        for ($i = 0; $i < 8; $i++) {
            $user = User::factory()->create();
            $donation = Donation::factory()->create([
                'organization_id' => $org->id,
                'donation_program_id' => $program->id,
                'user_id' => $user->id,
                'type' => 'money',
                'status' => 'verified',
            ]);

            DonationPayment::factory()->create([
                'donation_id' => $donation->id,
                'payment_status' => 'paid',
                'nominal_amount' => 50000,
            ]);
        }

        $this->app['auth']->forgetGuards();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/donations/money?per_page=10');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Eager loading membatasi kueri <= 11 (user, sanctum token, count, donations, programs, payments, users)
        // Tanpa eager loading akan mengeksekusi 8 x 3 = 24+ kueri tambahan
        $this->assertLessThanOrEqual(11, count($queries), 'Query count must remain bounded regardless of donation rows.');
    }

    /**
     * 4. Caching Layer Katalog Program Publik (Cache Hit pada Request Berulang).
     */
    public function test_public_programs_catalog_caching_layer(): void
    {
        Cache::flush();
        $org = Organization::factory()->create();
        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);

        DonationProgram::factory()->count(3)->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'status' => 'active',
            'is_published' => true,
        ]);

        // Request 1: Mengambil dari database dan menyimpan ke cache
        $firstResponse = $this->getJson('/api/v1/programs');
        $firstResponse->assertStatus(200);

        // Request 2: Mengambil langsung dari Cache (0 kueri ke donation_programs)
        DB::flushQueryLog();
        DB::enableQueryLog();

        $secondResponse = $this->getJson('/api/v1/programs');
        $secondResponse->assertStatus(200)
            ->assertJson($firstResponse->json());

        $programQueries = collect(DB::getQueryLog())->filter(function ($query) {
            return str_contains($query['query'], 'donation_programs');
        });
        DB::disableQueryLog();

        $this->assertCount(0, $programQueries, 'Second request must be served directly from cache without querying donation_programs table.');
    }

    /**
     * 5. Caching Layer Detail Program Publik & Otomasi Invalidasi saat Admin Update.
     */
    public function test_public_program_detail_caching_and_invalidation(): void
    {
        Cache::flush();
        $org = Organization::factory()->create();
        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'title' => 'Program Bantuan Pendidikan Awal',
            'slug' => 'program-bantuan-pendidikan-awal',
            'status' => 'active',
            'is_published' => true,
        ]);

        // 1. Request Pertama: Simpan ke cache
        $resp1 = $this->getJson("/api/v1/programs/{$program->slug}");
        $resp1->assertStatus(200)
            ->assertJsonPath('data.title', 'Program Bantuan Pendidikan Awal');

        // 2. Request Kedua: Cache hit (0 query ke tabel donation_programs)
        DB::flushQueryLog();
        DB::enableQueryLog();

        $resp2 = $this->getJson("/api/v1/programs/{$program->slug}");
        $resp2->assertStatus(200);

        $programQueries = collect(DB::getQueryLog())->filter(function ($query) {
            return str_contains($query['query'], 'donation_programs');
        });
        DB::disableQueryLog();

        $this->assertCount(0, $programQueries, 'Detail program must be retrieved from cache.');

        // 3. Admin memperbarui judul program -> cache diinvalidasi secara otomatis
        $this->app['auth']->forgetGuards();
        $updateResp = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/admin/programs/{$program->id}", [
                'title' => 'Program Bantuan Pendidikan Terkini',
                'description' => 'Deskripsi program yang telah diperbarui.',
            ]);

        $updateResp->assertStatus(200);
        $newSlug = $updateResp->json('data.slug');

        // 4. Request Ketiga: Mengambil data segar yang telah diperbarui
        $resp3 = $this->getJson("/api/v1/programs/{$newSlug}");
        $resp3->assertStatus(200)
            ->assertJsonPath('data.title', 'Program Bantuan Pendidikan Terkini');
    }

    /**
     * 6. Caching Layer Transparansi Publik & Otomasi Invalidasi saat Donasi Diverifikasi.
     */
    public function test_public_transparency_caching_and_invalidation_upon_donation_verification(): void
    {
        Cache::flush();
        $org = Organization::factory()->create();
        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);
        $token = $admin->createToken('admin_token')->plainTextToken;

        $category = DonationCategory::factory()->create(['organization_id' => $org->id]);
        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'target_amount' => 10000000,
            'collected_amount' => 0,
            'status' => 'active',
            'is_published' => true,
        ]);

        // 1. Request Transparansi Awal (Tersimpan ke cache)
        $resp1 = $this->getJson("/api/v1/transparency/programs/{$program->slug}");
        $resp1->assertStatus(200)
            ->assertJsonPath('data.statistics.verified_donations_count', 0);

        // 2. Request Kedua: Cache hit
        DB::flushQueryLog();
        DB::enableQueryLog();

        $resp2 = $this->getJson("/api/v1/transparency/programs/{$program->slug}");
        $resp2->assertStatus(200);

        $transparencyQueries = collect(DB::getQueryLog())->filter(function ($query) {
            return str_contains($query['query'], 'donations');
        });
        DB::disableQueryLog();

        $this->assertCount(0, $transparencyQueries, 'Transparency data must be served from cache on repeat requests.');

        // 3. Admin memverifikasi donasi baru sebesar Rp 2.500.000 -> Cache diinvalidasi secara otomatis
        $donation = Donation::factory()->create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'type' => 'money',
            'status' => 'pending',
        ]);

        DonationPayment::factory()->create([
            'donation_id' => $donation->id,
            'nominal_amount' => 2500000,
            'payment_status' => 'pending',
        ]);

        $this->app['auth']->forgetGuards();
        $verifyResp = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/admin/donations/money/{$donation->id}/verify");
        $verifyResp->assertStatus(200);

        // 4. Request Ketiga: Mengambil data transparansi baru yang memuat donasi terverifikasi
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $resp3 = $this->getJson("/api/v1/transparency/programs/{$program->slug}");
        $resp3->assertStatus(200)
            ->assertJsonPath('data.statistics.verified_donations_count', 1);
    }
}
