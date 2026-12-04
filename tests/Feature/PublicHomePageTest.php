<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test home page renders 200 with real database statistics and empty states.
     */
    public function test_homepage_renders_with_real_database_aggregates(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Platform Manajemen Donasi & Bantuan Sosial Akuntabel');
        $response->assertSeeText('Salurkan Kepedulian, Pastikan Bantuan Sampai ke yang Berhak.');
        $response->assertSeeText('Total Donasi Terverifikasi');
        $response->assertSeeText('Bagaimana SocialCare Bekerja?');
    }

    /**
     * Test home page renders active donation programs from database.
     */
    public function test_homepage_renders_active_programs_from_database(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Amal Indonesia',
            'slug' => 'yayasan-amal-indonesia',
            'email' => 'amal@socialcare.org',
            'type' => 'foundation',
            'phone' => '081122334455',
            'address' => 'Bandung',
            'status' => 'verified',
        ]);

        $category = DonationCategory::create([
            'organization_id' => $org->id,
            'name' => 'Tanggap Bencana',
            'slug' => 'tanggap-bencana',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Admin Amal',
        ]);

        $program = DonationProgram::create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'created_by' => $user->id,
            'title' => 'Bantuan Logistik Gempa Bumi',
            'slug' => 'bantuan-logistik-gempa-bumi',
            'summary' => 'Penyaluran sembako dan selimut bagi korban terdampak gempa.',
            'description' => 'Program tanggap darurat bencana gempa bumi.',
            'target_amount' => 50000000,
            'collected_amount' => 15000000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
            'is_published' => true,
            'is_urgent' => true,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSeeText('Bantuan Logistik Gempa Bumi');
        $response->assertSeeText('Tanggap Bencana');
        $response->assertSeeText('Mendesak');
        $response->assertSeeText('Yayasan Amal Indonesia');
        $response->assertSee('Rp 15.000.000');
        $response->assertSee('Rp 50.000.000');
    }

    /**
     * Test home page displays recent distributions with masked beneficiary names.
     */
    public function test_homepage_renders_recent_distributions_with_masked_names(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Berkah Sejahtera',
            'slug' => 'yayasan-berkah-sejahtera',
            'email' => 'berkah@socialcare.org',
            'type' => 'foundation',
            'phone' => '089988776655',
            'address' => 'Surabaya',
            'status' => 'verified',
        ]);

        $officer = User::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Petugas Hasan',
        ]);

        $beneficiary = Beneficiary::create([
            'organization_id' => $org->id,
            'nik' => '3201234567890001',
            'family_card_number' => '3201234567890002',
            'full_name' => 'Siti Nurhaliza',
            'gender' => 'female',
            'birth_date' => '1985-05-12',
            'address' => 'Jl. Mawar',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'phone_number' => '0812345678',
            'status' => 'verified',
        ]);

        $type = AssistanceType::create([
            'organization_id' => $org->id,
            'name' => 'Paket Sembako Dhuafa',
            'slug' => 'paket-sembako-dhuafa',
            'category' => 'goods',
            'is_active' => true,
        ]);

        $application = AssistanceApplication::create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-2026-0001',
            'reason_of_need' => 'Kebutuhan pokok keluarga pra-sejahtera',
            'submission_date' => now()->toDateString(),
            'status' => 'approved',
            'requested_amount' => 500000,
            'approved_amount' => 500000,
        ]);

        AssistanceDistribution::create([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'officer_id' => $officer->id,
            'distribution_code' => 'DIST-2026-0001',
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'completed',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSeeText('Penyaluran Bantuan Terkini');
        $response->assertSeeText('Paket Sembako Dhuafa');
        $response->assertSeeText('Yayasan Berkah Sejahtera');
        // Verifikasi nama disamarkan (Siti Nurhaliza => S*** N***)
        $response->assertSeeText('S*** N***');
        $response->assertDontSeeText('Siti Nurhaliza');
    }

    /**
     * Test filtering programs by category slug.
     */
    public function test_category_filter_filters_programs(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Mitra Kemanusiaan',
            'slug' => 'yayasan-mitra-kemanusiaan',
            'email' => 'mitra@socialcare.org',
            'type' => 'foundation',
            'phone' => '087766554433',
            'address' => 'Semarang',
            'status' => 'verified',
        ]);

        $catMedis = DonationCategory::create([
            'organization_id' => $org->id,
            'name' => 'Kesehatan',
            'slug' => 'kesehatan',
            'is_active' => true,
        ]);

        $catEdukasi = DonationCategory::create([
            'organization_id' => $org->id,
            'name' => 'Pendidikan',
            'slug' => 'pendidikan',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['organization_id' => $org->id]);

        DonationProgram::create([
            'organization_id' => $org->id,
            'donation_category_id' => $catMedis->id,
            'created_by' => $user->id,
            'title' => 'Operasi Jantung Balita Dhuafa',
            'slug' => 'operasi-jantung-balita-dhuafa',
            'description' => 'Program bantuan biaya operasi medis jantung balita.',
            'target_amount' => 40000000,
            'collected_amount' => 10000000,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'is_published' => true,
        ]);

        DonationProgram::create([
            'organization_id' => $org->id,
            'donation_category_id' => $catEdukasi->id,
            'created_by' => $user->id,
            'title' => 'Beasiswa Pelajar Berprestasi',
            'slug' => 'beasiswa-pelajar-berprestasi',
            'description' => 'Program beasiswa pendidikan anak yatim dan dhuafa.',
            'target_amount' => 20000000,
            'collected_amount' => 5000000,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'is_published' => true,
        ]);

        // Filter Kesehatan: harus menampilkan Operasi Jantung dan tidak menampilkan Beasiswa Pelajar
        $response = $this->get('/?category=kesehatan');
        $response->assertStatus(200);
        $response->assertSeeText('Operasi Jantung Balita Dhuafa');
        $response->assertDontSeeText('Beasiswa Pelajar Berprestasi');
    }
}
