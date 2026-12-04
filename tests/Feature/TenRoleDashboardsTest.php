<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenRoleDashboardsTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $orgA;
    protected Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->orgA = Organization::factory()->create([
            'name' => 'Yayasan Peduli Sahabat',
            'slug' => 'yayasan-peduli-sahabat',
            'status' => 'verified',
        ]);

        $this->orgB = Organization::factory()->create([
            'name' => 'Yayasan Berkah Bersama',
            'slug' => 'yayasan-berkah-bersama',
            'status' => 'verified',
        ]);
    }

    /**
     * 1. Dashboard Super Admin Platform: Menampilkan Pusat Kendali Global, agregat seluruh platform,
     * dan antrean verifikasi yayasan baru.
     */
    public function test_super_admin_dashboard_renders_platform_master_control(): void
    {
        $superAdmin = User::factory()->create([
            'email' => 'superadmin@socialcare.org',
            'organization_id' => null,
        ]);
        $superAdmin->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        $response = $this->actingAs($superAdmin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Pusat Kendali Platform SocialCare');
        $response->assertSee('Super Admin Platform');
        $response->assertSee('Total Yayasan');
        $response->assertSee('Audit Trail Global');
    }

    /**
     * 2. Dashboard Admin Organisasi: Menampilkan metrik operasional organisasi internal,
     * tren 6 bulan, dan antrean verifikasi internal.
     */
    public function test_admin_organisasi_dashboard_renders_organization_operations(): void
    {
        $adminOrg = User::factory()->create([
            'email' => 'admin.peduli@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $adminOrg->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($adminOrg)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Sistem Operasional SocialCare');
        $response->assertSee('Yayasan Peduli Sahabat');
        $response->assertSee('Program Aktif');
        $response->assertSee('Penyaluran Selesai');
    }

    /**
     * 3. Dashboard Finance / Bendahara: Menampilkan Pusat Keuangan & Buku Kas, saldo kas berjalan,
     * Maker-Checker pengeluaran, dan TIDAK menampilkan dokumen pribadi mustahik.
     */
    public function test_finance_dashboard_renders_financial_cashbook_and_protects_beneficiary_privacy(): void
    {
        $finance = User::factory()->create([
            'email' => 'finance.dewi@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $finance->assignRole(RoleEnum::FINANCE->value);

        $response = $this->actingAs($finance)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Pusat Keuangan & Buku Kas Operasional', false);
        $response->assertSee('Maker-Checker Active');
        $response->assertSee('Saldo Kas Berjalan');
        $response->assertSee('Antrean Persetujuan Pengeluaran Kas (Maker-Checker)', false);
        // Integritas data: tidak menampilkan dokumen survei / NIK / KK mustahik
        $response->assertDontSee('Survei Kelayakan');
        $response->assertDontSee('Kartu Keluarga');
    }

    /**
     * 4. Dashboard Verifikator Donasi: Menampilkan antrean verifikasi transfer bank manual
     * dan inspeksi fisik logistik barang.
     */
    public function test_verifikator_dashboard_renders_verification_queues(): void
    {
        $verifikator = User::factory()->create([
            'email' => 'verifikator.eko@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $verifikator->assignRole(RoleEnum::VERIFIKATOR_DONASI->value);

        $response = $this->actingAs($verifikator)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Antrean Verifikasi Donasi Uang & Barang', false);
        $response->assertSee('Antrean Transfer Manual');
        $response->assertSee('Antrean Donasi Barang');
        $response->assertSee('Terverifikasi Hari Ini');
    }

    /**
     * 5. Dashboard Manajer Program: Menampilkan capaian kampanye donasi, target dana,
     * dan progres persentase program aktif.
     */
    public function test_manajer_program_dashboard_renders_campaign_impact_metrics(): void
    {
        $manajer = User::factory()->create([
            'email' => 'manajer.hendro@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $manajer->assignRole(RoleEnum::MANAJER_PROGRAM->value);

        $response = $this->actingAs($manajer)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Monitoring Dampak & Kampanye Sosial', false);
        $response->assertSee('Program Aktif');
        $response->assertSee('Total Terkumpul');
        $response->assertSee('Capaian Rata-Rata');
    }

    /**
     * 6. Dashboard Petugas Sosial: Menampilkan jadwal survei lapangan dan tugas asesmen kelayakan.
     */
    public function test_petugas_sosial_dashboard_renders_field_survey_tasks(): void
    {
        $petugas = User::factory()->create([
            'email' => 'petugas.budi@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $petugas->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $response = $this->actingAs($petugas)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Jadwal Survei & Penilaian Mustahik', false);
        $response->assertSee('Survei Menunggu Kunjungan');
        $response->assertSee('Survei Selesai Diverifikasi');
        $response->assertSee('Antrean Asesmen Permohonan Bansos');
    }

    /**
     * 7. Dashboard Auditor Independen: STRICTLY READ-ONLY, tidak memiliki tombol mutasi,
     * menampilkan jejak audit log dan sampling transaksi.
     */
    public function test_auditor_dashboard_is_strictly_read_only_with_no_mutation_actions(): void
    {
        $auditor = User::factory()->create([
            'email' => 'auditor.syam@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $auditor->assignRole(RoleEnum::AUDITOR->value);

        $response = $this->actingAs($auditor)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Portal Kepatuhan & Transparansi Akuntabilitas', false);
        $response->assertSee('AKSES STRICTLY READ-ONLY');
        $response->assertSee('Audit Donasi Masuk');
        $response->assertSee('Sampel Aktivitas Sistem (Activity Log Audit Trail)');
        // Memastikan tidak ada tombol manipulasi/mutasi status
        $response->assertDontSee('Setujui Pengeluaran');
        $response->assertDontSee('Tolak Pengeluaran');
        $response->assertDontSee('Buat Kampanye Baru');
    }

    /**
     * 8. Dashboard Relawan Lapangan: Menampilkan tugas distribusi personal dan status BAST digital.
     */
    public function test_relawan_dashboard_renders_distribution_tasks(): void
    {
        $relawan = User::factory()->create([
            'email' => 'relawan.fajar@socialcare.org',
            'organization_id' => $this->orgA->id,
        ]);
        $relawan->assignRole(RoleEnum::RELAWAN->value);

        $response = $this->actingAs($relawan)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Tugas Penyaluran Bantuan Hari Ini');
        $response->assertSee('Tugas Penyaluran Aktif');
        $response->assertSee('Penyaluran Selesai (BAST)');
        $response->assertSee('Antrean Penyaluran yang Ditugaskan kepada Anda');
    }

    /**
     * 9. Dashboard Donatur Publik: Menampilkan kontribusi personal, riwayat kuitansi donasi,
     * dan jelajah kampanye donasi.
     */
    public function test_donatur_dashboard_renders_personal_donation_history(): void
    {
        $donatur = User::factory()->create([
            'name' => 'Ahmad Donatur',
            'email' => 'donatur.ahmad@gmail.com',
            'organization_id' => null,
        ]);
        $donatur->assignRole(RoleEnum::DONATUR->value);

        $response = $this->actingAs($donatur)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Kebaikan Anda Menghidupkan Harapan');
        $response->assertSee('Sahabat Dermawan');
        $response->assertSee('Total Donasi Anda');
        $response->assertSee('Transaksi Donasi Terakhir Saya');
    }

    /**
     * 10. Dashboard Penerima Bantuan (Mustahik): Menampilkan permohonan bantuan aktif,
     * live tracking stepper verifikasi, dan riwayat bantuan.
     */
    public function test_mustahik_dashboard_renders_application_tracking_stepper(): void
    {
        $mustahikUser = User::factory()->create([
            'name' => 'Joko Mustahik',
            'email' => 'mustahik.joko@gmail.com',
            'organization_id' => null,
        ]);
        $mustahikUser->assignRole(RoleEnum::PENERIMA_BANTUAN->value);

        $ben = Beneficiary::factory()->create([
            'user_id' => $mustahikUser->id,
            'organization_id' => $this->orgA->id,
            'full_name' => 'Joko Mustahik',
        ]);

        $type = AssistanceType::factory()->create(['organization_id' => $this->orgA->id]);

        AssistanceApplication::factory()->create([
            'organization_id' => $this->orgA->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'status' => 'survey_scheduled',
        ]);

        $response = $this->actingAs($mustahikUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang di Portal Penerima Bantuan');
        $response->assertSee('Pengajuan Aktif');
        $response->assertSee('Pelacakan Status Pengajuan Terbaru');
        $response->assertSee('2. Verifikasi & Survei', false);
    }

    /**
     * 11. Isolasi Data Multi-Tenant: Admin Organisasi A tidak boleh melihat program organisasi B.
     */
    public function test_dashboard_multi_tenant_isolation_between_organizations(): void
    {
        DonationProgram::factory()->create([
            'organization_id' => $this->orgA->id,
            'title' => 'Program Bantuan Pangan Org A',
        ]);

        DonationProgram::factory()->create([
            'organization_id' => $this->orgB->id,
            'title' => 'Program Bantuan Pendidikan Org B',
        ]);

        $adminA = User::factory()->create([
            'organization_id' => $this->orgA->id,
        ]);
        $adminA->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($adminA)->get('/dashboard');

        $response->assertStatus(200);
        // Metric total program untuk Org A harusnya 1, bukan 2
        $response->assertViewHas('metrics', function ($metrics) {
            return $metrics['total_programs'] === 1;
        });
    }
}
