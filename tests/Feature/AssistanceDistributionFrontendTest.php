<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Assistance\DistributionTable;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DistributionFund;
use App\Models\DistributionItem;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AssistanceDistributionFrontendTest extends TestCase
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

    /**
     * 1. Pengguna tamu dialihkan ke halaman login saat mengakses modul penyaluran.
     */
    public function test_guest_is_redirected_to_login_when_accessing_distributions_page(): void
    {
        $response = $this->get(route('admin.distributions.index'));
        $response->assertRedirect(route('login'));

        $responseShow = $this->get('/admin/distributions/1');
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tanpa izin distributions ditolak dengan respon 403 Forbidden.
     */
    public function test_user_without_distributions_permission_is_forbidden(): void
    {
        $donor = $this->createRegularDonor();

        $response = $this->actingAs($donor)->get(route('admin.distributions.index'));
        $response->assertStatus(403);
    }

    /**
     * 3. Super Admin Platform dapat mengakses direktori penyaluran bantuan sosial.
     */
    public function test_super_admin_can_access_distributions_page(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.distributions.index'));
        $response->assertOk();
        $response->assertSeeText('Penyaluran Bantuan Sosial');
        $response->assertSeeLivewire(DistributionTable::class);
    }

    /**
     * 4. Admin Organisasi dapat mengakses direktori penyaluran bantuan sosial.
     */
    public function test_admin_organisasi_can_access_distributions_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $response = $this->actingAs($admin)->get(route('admin.distributions.index'));
        $response->assertOk();
        $response->assertSeeText('Penyaluran Bantuan Sosial');
        $response->assertSeeLivewire(DistributionTable::class);
    }

    /**
     * 5. Petugas Sosial dapat mengakses direktori penyaluran bantuan sosial.
     */
    public function test_petugas_sosial_can_access_distributions_page(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $response = $this->actingAs($petugas)->get(route('admin.distributions.index'));
        $response->assertOk();
        $response->assertSeeLivewire(DistributionTable::class);
    }

    /**
     * 6. Auditor dapat mengakses direktori penyaluran bantuan sosial secara read-only.
     */
    public function test_auditor_can_access_distributions_page(): void
    {
        $org = Organization::factory()->create();
        $auditor = $this->createAuditor($org);

        $response = $this->actingAs($auditor)->get(route('admin.distributions.index'));
        $response->assertOk();
        $response->assertSeeLivewire(DistributionTable::class);
    }

    /**
     * 7. Isolasi multi-tenant: Admin Organisasi hanya melihat penyaluran milik organisasinya.
     */
    public function test_multi_tenant_isolation_admin_organisasi_only_sees_own_organization_distributions(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $userA = $this->createPetugasSosial($orgA);
        $userB = $this->createPetugasSosial($orgB);

        $appA = AssistanceApplication::factory()->create(['organization_id' => $orgA->id]);
        $appB = AssistanceApplication::factory()->create(['organization_id' => $orgB->id]);

        $distA = AssistanceDistribution::factory()->create([
            'organization_id' => $orgA->id,
            'assistance_application_id' => $appA->id,
            'officer_id' => $userA->id,
            'distribution_code' => 'DIST-AAA-001',
        ]);

        $distB = AssistanceDistribution::factory()->create([
            'organization_id' => $orgB->id,
            'assistance_application_id' => $appB->id,
            'officer_id' => $userB->id,
            'distribution_code' => 'DIST-BBB-999',
        ]);

        Livewire::actingAs($adminA)
            ->test(DistributionTable::class)
            ->assertSee('DIST-AAA-001')
            ->assertDontSee('DIST-BBB-999');
    }

    /**
     * 8. Super Admin dapat melihat semua transaksi penyaluran dan memfilter berdasarkan organisasi.
     */
    public function test_super_admin_can_filter_distributions_by_organization(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Lembaga A']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga B']);

        $superAdmin = $this->createSuperAdmin();

        $appA = AssistanceApplication::factory()->create(['organization_id' => $orgA->id]);
        $appB = AssistanceApplication::factory()->create(['organization_id' => $orgB->id]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $orgA->id,
            'assistance_application_id' => $appA->id,
            'distribution_code' => 'DIST-SUPER-A',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $orgB->id,
            'assistance_application_id' => $appB->id,
            'distribution_code' => 'DIST-SUPER-B',
        ]);

        Livewire::actingAs($superAdmin)
            ->test(DistributionTable::class)
            ->assertSee('DIST-SUPER-A')
            ->assertSee('DIST-SUPER-B')
            ->set('organizationFilter', (string) $orgA->id)
            ->assertSee('DIST-SUPER-A')
            ->assertDontSee('DIST-SUPER-B');
    }

    /**
     * 9. Livewire dapat mencari penyaluran berdasarkan kode, nama mustahik, dan petugas.
     */
    public function test_livewire_can_search_distributions(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $ben1 = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Hamdan Sukirno']);
        $ben2 = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Dewi Sartika']);

        $app1 = AssistanceApplication::factory()->create(['organization_id' => $org->id, 'beneficiary_id' => $ben1->id]);
        $app2 = AssistanceApplication::factory()->create(['organization_id' => $org->id, 'beneficiary_id' => $ben2->id]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app1->id,
            'distribution_code' => 'DIST-CARI-01',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app2->id,
            'distribution_code' => 'DIST-CARI-02',
        ]);

        Livewire::actingAs($admin)
            ->test(DistributionTable::class)
            ->set('search', 'CARI-01')
            ->assertSee('DIST-CARI-01')
            ->assertDontSee('DIST-CARI-02')
            ->set('search', 'Sartika')
            ->assertSee('DIST-CARI-02')
            ->assertDontSee('DIST-CARI-01');
    }

    /**
     * 10. Livewire dapat memfilter penyaluran berdasarkan status alur.
     */
    public function test_livewire_can_filter_distributions_by_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $app = AssistanceApplication::factory()->create(['organization_id' => $org->id]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-PLANNED',
            'status' => 'planned',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-COMPLETED',
            'status' => 'completed',
        ]);

        Livewire::actingAs($admin)
            ->test(DistributionTable::class)
            ->set('statusFilter', 'planned')
            ->assertSee('DIST-PLANNED')
            ->assertDontSee('DIST-COMPLETED')
            ->set('statusFilter', 'completed')
            ->assertSee('DIST-COMPLETED')
            ->assertDontSee('DIST-PLANNED');
    }

    /**
     * 11. Livewire dapat memfilter penyaluran berdasarkan kanal distribusi.
     */
    public function test_livewire_can_filter_distributions_by_channel(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $app = AssistanceApplication::factory()->create(['organization_id' => $org->id]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-CASH',
            'channel' => 'cash',
        ]);

        AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-GOODS',
            'channel' => 'direct_goods',
        ]);

        Livewire::actingAs($admin)
            ->test(DistributionTable::class)
            ->set('channelFilter', 'cash')
            ->assertSee('DIST-CASH')
            ->assertDontSee('DIST-GOODS');
    }

    /**
     * 12. Pengguna berwenang dapat menjadwalkan penyaluran bantuan baru via Livewire modal.
     */
    public function test_authorized_user_can_schedule_distribution_via_livewire_modal(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);
        $ben = Beneficiary::factory()->create(['organization_id' => $org->id, 'full_name' => 'Wahyudi']);
        $type = AssistanceType::factory()->create(['organization_id' => $org->id, 'category' => 'goods']);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'beneficiary_id' => $ben->id,
            'assistance_type_id' => $type->id,
            'status' => 'approved',
            'approved_amount' => 1000000.00,
        ]);

        Livewire::actingAs($petugas)
            ->test(DistributionTable::class)
            ->call('openCreateModal', $app->id)
            ->assertSet('showCreateModal', true)
            ->assertSet('selectedAppId', $app->id)
            ->set('distributionDate', now()->toDateString())
            ->set('channel', 'direct_goods')
            ->set('status', 'planned')
            ->set('items', [
                ['item_name' => 'Paket Sembako Lengkap', 'quantity' => 2, 'unit' => 'Paket', 'notes' => 'Beras & Minyak']
            ])
            ->set('notes', 'Pengiriman tahap pertama ke alamat mustahik.')
            ->call('submitCreateDistribution')
            ->assertSet('showCreateModal', false)
            ->assertSet('feedbackType', 'success');

        $this->assertDatabaseHas('assistance_distributions', [
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'channel' => 'direct_goods',
            'status' => 'planned',
        ]);

        $this->assertDatabaseHas('distribution_items', [
            'item_name' => 'Paket Sembako Lengkap',
            'quantity' => 2,
            'unit' => 'Paket',
        ]);
    }

    /**
     * 13. Pengguna berwenang dapat memperbarui status penyaluran dan upload bukti serah terima via Livewire.
     */
    public function test_authorized_user_can_update_status_and_upload_proof_via_livewire_modal(): void
    {
        $org = Organization::factory()->create();
        $petugas = $this->createPetugasSosial($org);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'status' => 'approved',
        ]);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'status' => 'planned',
        ]);

        $fakeProof = UploadedFile::fake()->image('handover_proof.jpg');
        $fakeSig = UploadedFile::fake()->image('signature.jpg');

        Livewire::actingAs($petugas)
            ->test(DistributionTable::class)
            ->call('openUpdateStatusModal', $dist->id)
            ->assertSet('showUpdateStatusModal', true)
            ->set('newStatus', 'completed')
            ->set('updateHandoverProof', $fakeProof)
            ->set('updateRecipientSignature', $fakeSig)
            ->set('updateNotes', 'Serah terima barang selesai dan ditandatangani.')
            ->call('submitUpdateStatus')
            ->assertSet('showUpdateStatusModal', false)
            ->assertSet('feedbackType', 'success');

        $this->assertDatabaseHas('assistance_distributions', [
            'id' => $dist->id,
            'status' => 'completed',
        ]);

        // Verifikasi bahwa status pengajuan bantuan otomatis menjadi completed
        $this->assertDatabaseHas('assistance_applications', [
            'id' => $app->id,
            'status' => 'completed',
        ]);
    }

    /**
     * 14. Livewire dapat membuka dan menutup modal Quick View ringkasan penyaluran.
     */
    public function test_livewire_can_open_and_close_quick_view_modal(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $app = AssistanceApplication::factory()->create(['organization_id' => $org->id]);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-QUICK-TEST',
        ]);

        Livewire::actingAs($admin)
            ->test(DistributionTable::class)
            ->assertSet('showQuickViewModal', false)
            ->call('openQuickView', $dist->id)
            ->assertSet('showQuickViewModal', true)
            ->assertSet('quickDistCode', 'DIST-QUICK-TEST')
            ->call('closeQuickView')
            ->assertSet('showQuickViewModal', false);
    }

    /**
     * 15. Admin dapat melihat halaman detail transaksi penyaluran bantuan sosial.
     */
    public function test_admin_can_view_distribution_show_page(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $app = AssistanceApplication::factory()->create(['organization_id' => $org->id]);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'distribution_code' => 'DIST-DETAIL-PAGE',
            'notes' => 'Catatan penyaluran detail page.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.distributions.show', $dist));
        $response->assertOk();
        $response->assertSeeText('DIST-DETAIL-PAGE');
        $response->assertSeeText('Catatan penyaluran detail page.');
    }

    /**
     * 16. Anti-IDOR: Admin tidak dapat melihat transaksi penyaluran milik organisasi lain.
     */
    public function test_anti_idor_admin_cannot_access_other_organization_distribution_show(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $appB = AssistanceApplication::factory()->create(['organization_id' => $orgB->id]);

        $distB = AssistanceDistribution::factory()->create([
            'organization_id' => $orgB->id,
            'assistance_application_id' => $appB->id,
        ]);

        $response = $this->actingAs($adminA)->get(route('admin.distributions.show', $distB));
        $response->assertStatus(404);
    }

    /**
     * 17. Anti-IDOR pada Livewire: Admin tidak dapat membuka modal update penyaluran organisasi lain.
     */
    public function test_anti_idor_in_livewire_update_status(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);
        $appB = AssistanceApplication::factory()->create(['organization_id' => $orgB->id]);

        $distB = AssistanceDistribution::factory()->create([
            'organization_id' => $orgB->id,
            'assistance_application_id' => $appB->id,
        ]);

        Livewire::actingAs($adminA)
            ->test(DistributionTable::class)
            ->call('openUpdateStatusModal', $distB->id)
            ->assertStatus(404);
    }

    /**
     * 18. Web POST endpoint controller dapat menjadwalkan penyaluran bantuan baru.
     */
    public function test_web_controller_can_store_distribution_via_post(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $app = AssistanceApplication::factory()->create([
            'organization_id' => $org->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.applications.distributions.store', $app), [
            'distribution_date' => now()->toDateString(),
            'channel' => 'direct_goods',
            'status' => 'planned',
            'items' => [
                ['item_name' => 'Beras Organik', 'quantity' => 5, 'unit' => 'Kg']
            ],
            'notes' => 'Penyaluran via web controller post.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assistance_distributions', [
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'notes' => 'Penyaluran via web controller post.',
        ]);
    }

    /**
     * 19. Web POST endpoint controller dapat memperbarui status penyaluran.
     */
    public function test_web_controller_can_update_status_via_post(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);
        $app = AssistanceApplication::factory()->create(['organization_id' => $org->id]);

        $dist = AssistanceDistribution::factory()->create([
            'organization_id' => $org->id,
            'assistance_application_id' => $app->id,
            'status' => 'planned',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.distributions.update_status', $dist), [
            'status' => 'completed',
            'notes' => 'Update status via web controller post.',
        ]);

        $response->assertRedirect(route('admin.distributions.show', $dist));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assistance_distributions', [
            'id' => $dist->id,
            'status' => 'completed',
            'notes' => 'Update status via web controller post.',
        ]);
    }
}

