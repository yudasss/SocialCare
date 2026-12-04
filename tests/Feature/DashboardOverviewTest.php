<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationPayment;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test metrik ringkasan operasional dihitung secara akurat dari basis data MySQL.
     */
    public function test_dashboard_overview_displays_accurate_metrics_from_database(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Insan Mandiri',
            'slug' => 'yayasan-insan-mandiri',
            'email' => 'mandiri@socialcare.org',
            'status' => 'verified',
        ]);

        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $category = DonationCategory::create([
            'organization_id' => $org->id,
            'name' => 'Pendidikan Dhuafa',
            'slug' => 'pendidikan-dhuafa',
        ]);

        $program = DonationProgram::create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'created_by' => $admin->id,
            'title' => 'Beasiswa Santri Dhuafa',
            'slug' => 'beasiswa-santri-dhuafa',
            'target_amount' => 50000000,
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'description' => 'Program bantuan beasiswa santri',
        ]);

        // Donasi uang terverifikasi Rp 5.000.000
        $donationMoney = Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-MONEY-001',
            'type' => 'money',
            'status' => 'verified',
            'donor_name' => 'Hamba Allah',
        ]);

        DonationPayment::create([
            'donation_id' => $donationMoney->id,
            'payment_method' => 'manual_bank_transfer',
            'nominal_amount' => 5000000,
            'total_amount' => 5000000,
            'payment_status' => 'paid',
        ]);

        // 2 Donasi barang terverifikasi
        for ($b = 1; $b <= 2; $b++) {
            Donation::create([
                'organization_id' => $org->id,
                'donation_program_id' => $program->id,
                'donation_code' => "DON-GOODS-00$b",
                'type' => 'goods',
                'status' => 'verified',
                'donor_name' => "Donatur Barang $b",
            ]);
        }

        // Mustahik terdaftar
        Beneficiary::create([
            'organization_id' => $org->id,
            'nik' => '3201998877660001',
            'full_name' => 'Ahmad Mustahik',
            'gender' => 'male',
            'birth_date' => '1985-05-05',
            'phone_number' => '081234567890',
            'address' => 'Jl. Sukajadi No. 12',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'status' => 'verified',
        ]);

        $response = $this->actingAs($admin, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('metrics', function ($metrics) {
            return $metrics['total_donations_verified'] == 5000000
                && $metrics['total_goods_verified'] === 2
                && $metrics['active_programs'] === 1
                && $metrics['total_beneficiaries'] === 1;
        });

        // Verifikasi angka tertera di antarmuka
        $response->assertSeeText('Rp 5.000.000');
        $response->assertSeeText('Pendidikan Dhuafa');
    }

    /**
     * Test dataset Chart.js (tren 6 bulan & sebaran kategori) terisi secara dinamis.
     */
    public function test_dashboard_overview_provides_chartjs_data(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Sejahtera',
            'slug' => 'yayasan-sejahtera',
            'email' => 'sejahtera@socialcare.org',
            'status' => 'verified',
        ]);

        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($admin, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('monthlyTrends', function ($trends) {
            return count($trends['labels']) === 6
                && count($trends['donations']) === 6
                && count($trends['distributions']) === 6;
        });

        $response->assertViewHas('categoryDistribution');

        // Verifikasi elemen canvas Chart.js dirender dalam template Blade
        $response->assertSee('x-ref="trendCanvas"', false);
        $response->assertSee('x-ref="categoryCanvas"', false);
    }

    /**
     * Test antrean tugas prioritas (donasi pending & permohonan masuk) dirender dengan benar.
     */
    public function test_dashboard_priority_task_queue_renders_pending_items(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Amanah',
            'slug' => 'yayasan-amanah',
            'email' => 'amanah@socialcare.org',
            'status' => 'verified',
        ]);

        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $category = DonationCategory::create([
            'organization_id' => $org->id,
            'name' => 'Bencana Gempa',
            'slug' => 'bencana-gempa',
        ]);

        $program = DonationProgram::create([
            'organization_id' => $org->id,
            'donation_category_id' => $category->id,
            'created_by' => $admin->id,
            'title' => 'Tanggap Bencana Gempa',
            'slug' => 'tanggap-bencana-gempa',
            'target_amount' => 100000000,
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'description' => 'Bantuan korban gempa bumi',
        ]);

        // Donasi pending Rp 2.500.000
        $donationPending = Donation::create([
            'organization_id' => $org->id,
            'donation_program_id' => $program->id,
            'donation_code' => 'DON-PENDING-999',
            'type' => 'money',
            'status' => 'pending',
            'donor_name' => 'Donatur Dermawan',
        ]);

        DonationPayment::create([
            'donation_id' => $donationPending->id,
            'payment_method' => 'manual_bank_transfer',
            'nominal_amount' => 2500000,
            'total_amount' => 2500000,
            'payment_status' => 'pending',
        ]);

        // Pengajuan bantuan masuk
        $beneficiary = Beneficiary::create([
            'organization_id' => $org->id,
            'nik' => '3201998877660002',
            'full_name' => 'Ibu Siti Khadijah',
            'gender' => 'female',
            'birth_date' => '1980-01-01',
            'phone_number' => '081298765432',
            'address' => 'Desa Makmur',
            'city' => 'Cianjur',
            'province' => 'Jawa Barat',
            'status' => 'verified',
        ]);

        $asstType = AssistanceType::create([
            'organization_id' => $org->id,
            'name' => 'Hunian Darurat',
            'slug' => 'hunian-darurat',
            'category' => 'goods',
        ]);

        AssistanceApplication::create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $asstType->id,
            'application_code' => 'APP-GEMPA-001',
            'submission_date' => now()->toDateString(),
            'urgency_level' => 'emergency',
            'status' => 'submitted',
            'reason_of_need' => 'Rumah rusak berat akibat gempa',
        ]);

        $response = $this->actingAs($admin, 'web')->get('/dashboard');

        $response->assertStatus(200);

        // Verifikasi tugas donasi pending muncul
        $response->assertSeeText('Donatur Dermawan');
        $response->assertSeeText('DON-PENDING-999');
        $response->assertSeeText('Rp 2.500.000');

        // Verifikasi tugas pengajuan bantuan muncul
        $response->assertSeeText('Ibu Siti Khadijah');
        $response->assertSeeText('Hunian Darurat');
        $response->assertSeeText('Darurat');
        $response->assertSeeText('Cianjur');
    }

    /**
     * Test feed riwayat aktivitas audit trail terbaru muncul dari basis data.
     */
    public function test_dashboard_renders_recent_activity_feed(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Kasih Ibu',
            'slug' => 'yayasan-kasih-ibu',
            'email' => 'kasih@socialcare.org',
            'status' => 'verified',
        ]);

        $user = User::factory()->create([
            'name' => 'Budi Operator',
            'organization_id' => $org->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        ActivityLog::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'action' => 'verified_donation',
            'description' => 'Memverifikasi pembayaran transfer donasi DON-101 senilai Rp 1.000.000',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user, 'web')->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSeeText('Budi Operator');
        $response->assertSeeText('verified_donation');
        $response->assertSeeText('Memverifikasi pembayaran transfer donasi DON-101 senilai Rp 1.000.000');
    }

    /**
     * Test tombol aksi cepat (Quick Actions) muncul sesuai hak akses pengguna.
     */
    public function test_dashboard_quick_actions_respect_permissions(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Gotong Royong',
            'slug' => 'yayasan-gotong-royong',
            'email' => 'gotong@socialcare.org',
            'status' => 'verified',
        ]);

        // User dengan role Petugas Sosial (memiliki izin penyaluran, tapi tidak buat program)
        $petugas = User::factory()->create(['organization_id' => $org->id]);
        $petugas->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $responsePetugas = $this->actingAs($petugas, 'web')->get('/dashboard');
        $responsePetugas->assertStatus(200);
        $responsePetugas->assertSeeText('Salurkan Bantuan');
        $responsePetugas->assertDontSeeText('Buat Program Baru');

        // User dengan role Admin Organisasi (memiliki seluruh izin aksi cepat)
        $admin = User::factory()->create(['organization_id' => $org->id]);
        $admin->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $responseAdmin = $this->actingAs($admin, 'web')->get('/dashboard');
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSeeText('Buat Program Baru');
        $responseAdmin->assertSeeText('Daftarkan Mustahik');
        $responseAdmin->assertSeeText('Salurkan Bantuan');
        $responseAdmin->assertSeeText('Laporan Akuntabilitas');
    }
}

