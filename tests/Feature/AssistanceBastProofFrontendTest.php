<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DistributionFund;
use App\Models\DistributionItem;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssistanceBastProofFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        return $user;
    }

    protected function createOrganizationAdmin(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        return $user;
    }

    protected function createPetugasSosial(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        return $user;
    }

    protected function createAuditor(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::AUDITOR->value);

        return $user;
    }

    protected function createRegularDonor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        return $user;
    }

    protected function createDistributionWithDetails(Organization $org, array $distAttributes = []): AssistanceDistribution
    {
        $beneficiary = Beneficiary::factory()->create([
            'organization_id' => $org->id,
            'full_name' => 'Bapak Ahmad Subagyo',
            'nik' => '3201012304950001',
            'family_card_number' => '3201019904950002',
            'address' => 'Jl. Kebon Jeruk No. 45 RT 02/05',
            'phone_number' => '081234567890',
            'city' => 'Kota Jakarta Barat',
        ]);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Program Bantuan Sembako & Tunai Dhuafa',
        ]);

        $type = AssistanceType::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Paket Pangan & Dana Hidup',
        ]);

        $application = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $beneficiary->id,
            'donation_program_id' => $program->id,
            'assistance_type_id' => $type->id,
            'application_code' => 'APP-BAST-TEST-001',
            'status' => 'approved',
        ]);

        $officer = User::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Budi Santoso (Petugas Penyalur)',
        ]);

        $distribution = AssistanceDistribution::create(array_merge([
            'organization_id' => $org->id,
            'assistance_application_id' => $application->id,
            'officer_id' => $officer->id,
            'distribution_code' => 'DST-BAST-' . strtoupper(fake()->bothify('###???')),
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'planned',
            'notes' => 'Diserahkan langsung ke kediaman mustahik.',
        ], $distAttributes));

        // Tambah item barang logistik
        DistributionItem::create([
            'assistance_distribution_id' => $distribution->id,
            'item_name' => 'Beras Premium 10 Kg',
            'quantity' => 2,
            'unit' => 'karung',
            'notes' => 'Kondisi kemasan utuh bersegel.',
        ]);

        DistributionItem::create([
            'assistance_distribution_id' => $distribution->id,
            'item_name' => 'Minyak Goreng 2 Liter',
            'quantity' => 3,
            'unit' => 'pouch',
            'notes' => 'Standar SNI.',
        ]);

        // Tambah dana bantuan sosial
        DistributionFund::create([
            'assistance_distribution_id' => $distribution->id,
            'amount' => 500000,
            'payment_method' => 'cash',
            'disbursement_reference' => 'KW-TUNAI-001',
        ]);

        return $distribution;
    }

    /**
     * 1. Pengguna tamu dialihkan saat mengakses halaman BAST.
     */
    public function test_guest_is_redirected_to_login_when_accessing_bast_page(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org);

        $response = $this->get(route('admin.distributions.bast', $dist));
        $response->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin ditolak saat mengakses halaman BAST.
     */
    public function test_user_without_permission_cannot_access_bast_page(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org);
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin dapat mengakses lembar BAST organisasi manapun.
     */
    public function test_super_admin_can_access_bast_page_of_any_organization(): void
    {
        $org = Organization::factory()->create(['name' => 'Yayasan Amal Kasih Nusantara']);
        $dist = $this->createDistributionWithDetails($org);
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(200);
        $response->assertSee('BERITA ACARA SERAH TERIMA (BAST) BANTUAN SOSIAL');
        $response->assertSee('Yayasan Amal Kasih Nusantara');
        $response->assertSee($dist->distribution_code);
    }

    /**
     * 4. Admin Organisasi dapat mengakses lembar BAST organisasinya sendiri lengkap dengan Kop Surat.
     */
    public function test_admin_organisasi_can_access_own_bast_with_complete_letterhead(): void
    {
        $org = Organization::factory()->create([
            'name' => 'Lembaga Peduli Anak Bangsa',
            'legal_number' => 'AHU-0098124.AH.01.04.2024',
            'address' => 'Jl. Merdeka Barat No. 12',
            'city' => 'Jakarta Pusat',
            'phone' => '021-5551234',
            'email' => 'sekretariat@pedulianak.org',
        ]);
        $dist = $this->createDistributionWithDetails($org);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(200);
        $response->assertSee('Lembaga Peduli Anak Bangsa');
        $response->assertSee('AHU-0098124.AH.01.04.2024');
        $response->assertSee('Jl. Merdeka Barat No. 12');
        $response->assertSee('Bapak Ahmad Subagyo');
        $response->assertSee('3201012304950001');
    }

    /**
     * 5. Anti-IDOR: Admin Organisasi tidak bisa melihat BAST milik organisasi lain.
     */
    public function test_multi_tenant_isolation_admin_cannot_access_other_organization_bast(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Lembaga A']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga B']);

        $distB = $this->createDistributionWithDetails($orgB);
        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)->get(route('admin.distributions.bast', $distB));
        $response->assertStatus(404);
    }

    /**
     * 6. Lembar BAST merender rincian barang dan dana dengan teks terbilang bahasa Indonesia.
     */
    public function test_bast_renders_items_and_funds_with_indonesian_terbilang(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(200);
        // Verifikasi item barang logistik
        $response->assertSee('Beras Premium 10 Kg');
        $response->assertSee('Minyak Goreng 2 Liter');
        // Verifikasi pencairan dana dan terbilang
        $response->assertSee('Rp 500.000');
        $response->assertSee('Lima Ratus Ribu Rupiah');
    }

    /**
     * 7. Lembar BAST menampilkan gambar tanda tangan penerima jika sudah tersimpan.
     */
    public function test_bast_renders_recipient_signature_image_when_available(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org, [
            'recipient_signature_path' => 'distributions/DST-001/signature_test.png',
            'status' => 'completed',
        ]);
        Storage::disk('public')->put('distributions/DST-001/signature_test.png', 'fake-signature-content');

        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(200);
        $response->assertSee('Tanda Tangan Penerima');
        $response->assertSee($dist->recipient_signature_url);
    }

    /**
     * 8. Lembar BAST menampilkan lampiran foto dokumentasi serah terima lapangan.
     */
    public function test_bast_renders_field_photo_proof_attachment_when_available(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org, [
            'handover_proof_path' => 'distributions/DST-001/proof_test.jpg',
            'status' => 'completed',
        ]);
        Storage::disk('public')->put('distributions/DST-001/proof_test.jpg', 'fake-photo-content');

        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(200);
        $response->assertSee('LAMPIRAN DOKUMENTASI FOTO SERAH TERIMA LAPANGAN');
        $response->assertSee($dist->handover_proof_url);
    }

    /**
     * 9. Halaman detail rincian penyaluran (show) menampilkan link ke dokumen cetak BAST resmi.
     */
    public function test_show_page_renders_link_to_official_bast_document(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.show', $dist));
        $response->assertStatus(200);
        $response->assertSee(route('admin.distributions.bast', $dist));
        $response->assertSee('Buka Dokumen Resmi BAST (Cetak / PDF)');
    }

    /**
     * 10. Halaman detail show merender stepper progress alur distribusi.
     */
    public function test_show_page_renders_stepper_timeline_and_distribution_channel(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org, ['status' => 'in_transit']);
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.show', $dist));
        $response->assertStatus(200);
        $response->assertSee('Progres Pelaksanaan Penyaluran');
        $response->assertSee('Penjadwalan');
        $response->assertSee('Pengiriman & Penyerahan');
        $response->assertSee('BAST & Serah Terima');
    }

    /**
     * 11. Pengguna berwenang dapat memperbarui status menggunakan canvas tanda tangan digital (Base64).
     */
    public function test_authorized_user_can_submit_digital_signature_canvas_base64(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org, ['status' => 'in_transit']);
        $petugas = $this->createPetugasSosial($org);

        // Simulasi canvas PNG 1x1 pixel base64 transparan
        $fakePngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $photoFile = UploadedFile::fake()->image('penyerahan_lapangan.jpg');

        $response = $this->actingAs($petugas)->post(route('admin.distributions.update_status', $dist), [
            'status' => 'completed',
            'notes' => 'Bantuan telah diterima langsung oleh Bapak Ahmad dalam keadaan baik.',
            'handover_proof' => $photoFile,
            'recipient_signature_base64' => $fakePngBase64,
        ]);

        $response->assertRedirect(route('admin.distributions.show', $dist));

        $dist->refresh();
        $this->assertEquals('completed', $dist->status);
        $this->assertNotNull($dist->recipient_signature_path);
        $this->assertNotNull($dist->handover_proof_path);
        Storage::disk('public')->assertExists($dist->recipient_signature_path);
        Storage::disk('public')->assertExists($dist->handover_proof_path);

        // Sinkronisasi status aplikasi bantuan menjadi completed
        $this->assertEquals('completed', $dist->application->fresh()->status);
    }

    /**
     * 12. Pengguna berwenang dapat memperbarui status dengan file upload biasa.
     */
    public function test_authorized_user_can_submit_file_uploaded_signature_and_proof(): void
    {
        $org = Organization::factory()->create();
        $dist = $this->createDistributionWithDetails($org, ['status' => 'planned']);
        $admin = $this->createOrganizationAdmin($org);

        $sigFile = UploadedFile::fake()->image('signature_scan.jpg');
        $proofFile = UploadedFile::fake()->image('penyerahan.jpg');

        $response = $this->actingAs($admin)->post(route('admin.distributions.update_status', $dist), [
            'status' => 'completed',
            'notes' => 'Serah terima menggunakan form BAST fisik yang telah discan.',
            'handover_proof' => $proofFile,
            'recipient_signature' => $sigFile,
        ]);

        $response->assertRedirect(route('admin.distributions.show', $dist));

        $dist->refresh();
        $this->assertEquals('completed', $dist->status);
        Storage::disk('public')->assertExists($dist->recipient_signature_path);
        Storage::disk('public')->assertExists($dist->handover_proof_path);
    }

    /**
     * 13. Anti-IDOR: Admin organisasi tidak bisa mengupdate status penyaluran organisasi lain.
     */
    public function test_anti_idor_in_distribution_update_status(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $distB = $this->createDistributionWithDetails($orgB);
        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)->post(route('admin.distributions.update_status', $distB), [
            'status' => 'completed',
            'notes' => 'Ilegal update across tenant',
        ]);

        $response->assertStatus(404);
        $this->assertEquals('planned', $distB->fresh()->status);
    }

    /**
     * 14. Auditor dapat mengakses lembar BAST dalam mode pengawasan/audit.
     */
    public function test_auditor_can_access_and_audit_bast_document(): void
    {
        $org = Organization::factory()->create(['name' => 'Lembaga Audit Sejahtera']);
        $dist = $this->createDistributionWithDetails($org);
        $auditor = $this->createAuditor($org);

        $response = $this->actingAs($auditor)->get(route('admin.distributions.bast', $dist));
        $response->assertStatus(200);
        $response->assertSee('BERITA ACARA SERAH TERIMA (BAST)');
    }
}
