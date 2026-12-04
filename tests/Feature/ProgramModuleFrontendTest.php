<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Admin\Program\ProgramTable;
use App\Models\DonationCategory;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramModuleFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Helper untuk membuat Super Admin Platform.
     */
    protected function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::SUPER_ADMIN_PLATFORM->value);

        return $user;
    }

    /**
     * Helper untuk membuat Admin Organisasi.
     */
    protected function createOrganizationAdmin(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        return $user;
    }

    /**
     * Helper untuk membuat Manajer Program.
     */
    protected function createProgramManager(Organization $organization): User
    {
        $user = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $user->assignRole(RoleEnum::MANAJER_PROGRAM->value);

        return $user;
    }

    /**
     * Memverifikasi pengguna tamu (guest) dialihkan ke login saat mengakses rute /admin/programs.
     */
    public function test_guest_is_redirected_to_login_when_accessing_programs(): void
    {
        $response = $this->get(route('admin.programs.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Memverifikasi pengguna tanpa izin programs.view ditolak dengan status 403 Forbidden.
     */
    public function test_user_without_programs_view_permission_is_forbidden(): void
    {
        $user = User::factory()->create(); // Belum ada role / izin
        $response = $this->actingAs($user)->get(route('admin.programs.index'));

        $response->assertStatus(403);
    }

    /**
     * Memverifikasi Super Admin Platform dapat melihat seluruh program lintas yayasan.
     */
    public function test_super_admin_can_view_all_programs_across_organizations(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Peduli Kasih']);
        $orgB = Organization::factory()->create(['name' => 'Lembaga Amal Sejahtera']);

        $programA = DonationProgram::factory()->create([
            'organization_id' => $orgA->id,
            'title' => 'Program Bantuan Pangan Kasih',
        ]);

        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'title' => 'Program Renovasi Madrasah Sejahtera',
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('admin.programs.index'));

        $response->assertStatus(200);
        $response->assertSeeText('Direktori Program Donasi');
        $response->assertSeeText('Program Bantuan Pangan Kasih');
        $response->assertSeeText('Program Renovasi Madrasah Sejahtera');
        $response->assertSeeText('Yayasan Peduli Kasih');
        $response->assertSeeText('Lembaga Amal Sejahtera');
    }

    /**
     * Memverifikasi Admin Organisasi hanya melihat program milik organisasinya sendiri (Isolasi Multi-Tenant).
     */
    public function test_admin_organisasi_only_sees_their_own_organization_programs(): void
    {
        $orgA = Organization::factory()->create(['name' => 'Yayasan Sahabat Yatim']);
        $orgB = Organization::factory()->create(['name' => 'Yayasan Lingkungan Hidup']);

        $programA = DonationProgram::factory()->create([
            'organization_id' => $orgA->id,
            'title' => 'Santunan 1000 Anak Yatim',
        ]);

        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'title' => 'Penanaman Mangrove Pesisir',
        ]);

        $adminA = $this->createOrganizationAdmin($orgA);

        $response = $this->actingAs($adminA)->get(route('admin.programs.index'));

        $response->assertStatus(200);
        $response->assertSeeText('Santunan 1000 Anak Yatim');
        $response->assertDontSeeText('Penanaman Mangrove Pesisir');
    }

    /**
     * Memverifikasi fungsionalitas pencarian real-time dan filter kategori pada komponen Livewire ProgramTable.
     */
    public function test_livewire_program_table_search_and_filters(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $catPendidikan = DonationCategory::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Pendidikan',
        ]);
        $catKesehatan = DonationCategory::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Kesehatan',
        ]);

        $program1 = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $catPendidikan->id,
            'title' => 'Beasiswa Pelajar Berprestasi',
            'status' => 'active',
            'is_published' => true,
        ]);

        $program2 = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'donation_category_id' => $catKesehatan->id,
            'title' => 'Operasi Katarak Gratis Lansia',
            'status' => 'completed',
            'is_published' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(ProgramTable::class)
            // 1. Tampilan default menampilkan kedua program
            ->assertSeeText('Beasiswa Pelajar Berprestasi')
            ->assertSeeText('Operasi Katarak Gratis Lansia')
            // 2. Pencarian kata kunci
            ->set('search', 'Beasiswa')
            ->assertSeeText('Beasiswa Pelajar Berprestasi')
            ->assertDontSeeText('Operasi Katarak Gratis Lansia')
            // 3. Reset pencarian dan filter kategori
            ->set('search', '')
            ->set('categoryFilter', (string) $catKesehatan->id)
            ->assertDontSeeText('Beasiswa Pelajar Berprestasi')
            ->assertSeeText('Operasi Katarak Gratis Lansia')
            // 4. Filter status operasional
            ->set('categoryFilter', '')
            ->set('statusFilter', 'active')
            ->assertSeeText('Beasiswa Pelajar Berprestasi')
            ->assertDontSeeText('Operasi Katarak Gratis Lansia')
            // 5. Filter status publikasi
            ->set('statusFilter', '')
            ->set('publishFilter', 'unpublished')
            ->assertDontSeeText('Beasiswa Pelajar Berprestasi')
            ->assertSeeText('Operasi Katarak Gratis Lansia');
    }

    /**
     * Memverifikasi pengurutan kolom (sorting) pada Livewire ProgramTable.
     */
    public function test_livewire_program_table_sorting(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $progA = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Alpha Bantuan Pangan',
            'target_amount' => 10000000,
        ]);

        $progZ = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Zeta Renovasi Jembatan',
            'target_amount' => 50000000,
        ]);

        Livewire::actingAs($admin)
            ->test(ProgramTable::class)
            ->call('sortBy', 'title')
            ->assertSet('sortField', 'title')
            ->assertSet('sortDirection', 'asc')
            ->assertSeeInOrder(['Alpha Bantuan Pangan', 'Zeta Renovasi Jembatan'])
            ->call('sortBy', 'title')
            ->assertSet('sortDirection', 'desc')
            ->assertSeeInOrder(['Zeta Renovasi Jembatan', 'Alpha Bantuan Pangan']);
    }

    /**
     * Memverifikasi Admin Organisasi dapat mengubah status publikasi program (togglePublish) dan log audit terekam.
     */
    public function test_admin_organisasi_can_toggle_publish_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Program Donasi Gizi Balita',
            'is_published' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(ProgramTable::class)
            ->call('togglePublish', $program->id)
            ->assertSeeText("Status publikasi program '{$program->title}' berhasil diperbarui.");

        $this->assertFalse($program->fresh()->is_published);

        $this->assertDatabaseHas('activity_logs', [
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'program_unpublished',
        ]);
    }

    /**
     * Memverifikasi Anti-IDOR: Admin Org A tidak dapat mengubah status publikasi program milik Org B.
     */
    public function test_anti_idor_admin_cannot_toggle_publish_other_organization_program(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = $this->createOrganizationAdmin($orgA);

        $programB = DonationProgram::factory()->create([
            'organization_id' => $orgB->id,
            'is_published' => true,
        ]);

        Livewire::actingAs($adminA)
            ->test(ProgramTable::class)
            ->call('togglePublish', $programB->id)
            ->assertSeeText('Program donasi tidak ditemukan atau berada di luar wewenang organisasi Anda.');

        $this->assertTrue($programB->fresh()->is_published);
    }

    /**
     * Memverifikasi Admin Organisasi dapat mengubah status urgensi mendesak program (toggleUrgent).
     */
    public function test_admin_organisasi_can_toggle_urgent_status(): void
    {
        $org = Organization::factory()->create();
        $admin = $this->createOrganizationAdmin($org);

        $program = DonationProgram::factory()->create([
            'organization_id' => $org->id,
            'title' => 'Bantuan Gempa Bumi Darurat',
            'is_urgent' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(ProgramTable::class)
            ->call('toggleUrgent', $program->id)
            ->assertSeeText("Status urgensi program '{$program->title}' berhasil diubah.");

        $this->assertTrue($program->fresh()->is_urgent);
    }
}
