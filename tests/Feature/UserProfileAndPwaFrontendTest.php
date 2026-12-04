<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Livewire\Profile\UserProfileManager;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UserProfileAndPwaFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    /**
     * 1. Pengguna tamu dialihkan ke login saat mengakses halaman profil.
     */
    public function test_guest_is_redirected_to_login_when_accessing_profile_page(): void
    {
        $response = $this->get(route('profile.edit'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 2. Pengguna tamu dialihkan ke login saat mengakses halaman pengaturan akun.
     */
    public function test_guest_is_redirected_to_login_when_accessing_settings_page(): void
    {
        $response = $this->get(route('profile.settings'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 3. Pengguna terautentikasi dapat mengakses halaman profil dan melihat komponen Livewire.
     */
    public function test_authenticated_user_can_access_profile_page_and_see_livewire_component(): void
    {
        $user = User::factory()->create([
            'name' => 'Fauzan Hidayat',
            'email' => 'fauzan@example.com',
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(UserProfileManager::class);
        $response->assertSee('Fauzan Hidayat');
        $response->assertSee('fauzan@example.com');
    }

    /**
     * 4. Pengguna dapat memperbarui data biodata profil via komponen Livewire.
     */
    public function test_user_can_update_personal_information_via_livewire(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->set('name', 'Nama Baru Terverifikasi')
            ->set('email', 'baru@example.com')
            ->set('phone_number', '081234567899')
            ->set('city', 'Bandung')
            ->set('bio', 'Donatur aktif program kemanusiaan')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertSee('Biodata profil Anda berhasil diperbarui');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru Terverifikasi',
            'email' => 'baru@example.com',
        ]);

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'phone_number' => '081234567899',
            'city' => 'Bandung',
            'bio' => 'Donatur aktif program kemanusiaan',
        ]);
    }

    /**
     * 5. Validasi mencegah penggantian email ke alamat yang sudah digunakan akun lain.
     */
    public function test_user_cannot_update_email_to_an_already_taken_email(): void
    {
        User::factory()->create(['email' => 'terpakai@example.com']);

        $user = User::factory()->create(['email' => 'akun-saya@example.com']);
        $user->assignRole(RoleEnum::DONATUR->value);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->set('email', 'terpakai@example.com')
            ->call('saveProfile')
            ->assertHasErrors(['email']);

        $this->assertEquals('akun-saya@example.com', $user->fresh()->email);
    }

    /**
     * 6. Pengguna dapat mengunggah dan memperbarui foto profil avatar.
     */
    public function test_user_can_update_avatar_image(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::FINANCE->value);

        $file = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->set('avatar', $file)
            ->call('saveProfile')
            ->assertHasNoErrors();

        $profile = UserProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($profile?->avatar_path);
        Storage::disk('public')->assertExists($profile->avatar_path);
    }

    /**
     * 7. Pengguna dapat mengubah kata sandi akun dengan memasukkan kata sandi lama yang benar.
     */
    public function test_user_can_change_password_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordLama123!'),
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->call('setTab', 'security')
            ->set('current_password', 'PasswordLama123!')
            ->set('new_password', 'PasswordBaru456#')
            ->set('new_password_confirmation', 'PasswordBaru456#')
            ->call('savePassword')
            ->assertHasNoErrors()
            ->assertSee('Kata sandi akun Anda berhasil diperbarui');

        $this->assertTrue(Hash::check('PasswordBaru456#', $user->fresh()->password));
    }

    /**
     * 8. Pengubahan kata sandi ditolak jika kata sandi saat ini tidak cocok.
     */
    public function test_user_cannot_change_password_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordAsli123!'),
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->call('setTab', 'security')
            ->set('current_password', 'PasswordSalahTotal')
            ->set('new_password', 'PasswordBaru456#')
            ->set('new_password_confirmation', 'PasswordBaru456#')
            ->call('savePassword')
            ->assertHasErrors(['current_password']);

        $this->assertTrue(Hash::check('PasswordAsli123!', $user->fresh()->password));
    }

    /**
     * 9. Pengubahan kata sandi ditolak jika konfirmasi kata sandi tidak cocok.
     */
    public function test_user_cannot_change_password_when_confirmation_mismatches(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordAsli123!'),
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->call('setTab', 'security')
            ->set('current_password', 'PasswordAsli123!')
            ->set('new_password', 'PasswordBaru456#')
            ->set('new_password_confirmation', 'PasswordBedaLain')
            ->call('savePassword')
            ->assertHasErrors(['new_password']);
    }

    /**
     * 10. Pengguna dapat memperbarui preferensi privasi donasi anonim default.
     */
    public function test_user_can_update_anonymous_donation_preference(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleEnum::DONATUR->value);

        Livewire::actingAs($user)
            ->test(UserProfileManager::class)
            ->call('setTab', 'preferences')
            ->set('is_anonymous_default', true)
            ->call('savePreferences')
            ->assertSee('Preferensi akun berhasil disimpan');

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'is_anonymous_default' => true,
        ]);
    }

    /**
     * 11. Controller web PUT /profile dapat memperbarui biodata pengguna secara mulus.
     */
    public function test_profile_controller_web_put_update_saves_biodata(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
        ]);
        $user->assignRole(RoleEnum::PETUGAS_SOSIAL->value);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Budi Santoso S.Sos',
            'email' => 'budi.santoso@example.com',
            'phone_number' => '089988776655',
            'city' => 'Surabaya',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Budi Santoso S.Sos',
            'email' => 'budi.santoso@example.com',
        ]);
    }

    /**
     * 12. Controller web PUT /profile/password dapat memperbarui kata sandi akun.
     */
    public function test_profile_controller_web_put_password_update_success(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentSecret999!'),
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'CurrentSecret999!',
            'password' => 'BrandNewSecret888@',
            'password_confirmation' => 'BrandNewSecret888@',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('BrandNewSecret888@', $user->fresh()->password));
    }

    /**
     * 13. Controller web PUT /profile/password gagal saat kata sandi lama keliru.
     */
    public function test_profile_controller_web_put_password_update_fails_on_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentSecret999!'),
        ]);
        $user->assignRole(RoleEnum::ADMIN_ORGANISASI->value);

        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'SalahKataSandi',
            'password' => 'BrandNewSecret888@',
            'password_confirmation' => 'BrandNewSecret888@',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        $this->assertTrue(Hash::check('CurrentSecret999!', $user->fresh()->password));
    }

    /**
     * 14. Halaman offline fallback PWA dapat diakses publik tanpa login.
     */
    public function test_offline_fallback_page_is_publicly_accessible(): void
    {
        $response = $this->get(route('offline'));
        $response->assertStatus(200);
        $response->assertSee('Koneksi Internet Terputus');
        $response->assertSee('Mode Offline Aktif');
        $response->assertSee('SocialCare');
    }

    /**
     * 15. Berkas manifest.json PWA valid dan dapat diakses.
     */
    public function test_pwa_manifest_json_is_valid_and_accessible(): void
    {
        $response = $this->get('/manifest.json');
        $response->assertStatus(200);
        $this->assertStringContainsString('SocialCare', $response->getContent());
        $this->assertStringContainsString('standalone', $response->getContent());
    }

    /**
     * 16. Berkas Service Worker sw.js ada dan siap melayani caching offline.
     */
    public function test_pwa_service_worker_file_is_present_and_accessible(): void
    {
        $response = $this->get('/sw.js');
        $response->assertStatus(200);
        $this->assertStringContainsString('socialcare-v1.0.0', $response->getContent());
        $this->assertStringContainsString('/offline', $response->getContent());
    }
}

