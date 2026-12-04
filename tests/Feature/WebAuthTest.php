<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * Test login page is displayed for guests.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSeeText('Masuk ke Portal');
        $response->assertSeeText('Alamat Email Akun');
        $response->assertSeeText('Kata Sandi');
        $response->assertSeeText('Ingat Sesi Saya');
    }

    /**
     * Test user can authenticate using the login screen.
     */
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna@socialcare.org',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole(RoleEnum::DONATUR->value);

        $response = $this->post('/login', [
            'email' => 'pengguna@socialcare.org',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated('web');
        $response->assertRedirect('/dashboard');

        // Verifikasi audit log login tercatat di database
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'login',
        ]);
    }

    /**
     * Test users cannot authenticate with invalid password.
     */
    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna@socialcare.org',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'pengguna@socialcare.org',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest('web');
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test multi-role login operates seamlessly (Staff Organisasi: Finance).
     */
    public function test_multi_role_staff_can_login_successfully(): void
    {
        $org = Organization::create([
            'name' => 'Yayasan Peduli Nusantara',
            'slug' => 'yayasan-peduli-nusantara',
            'email' => 'finance@pedulinusantara.org',
            'type' => 'foundation',
            'phone' => '081234567890',
            'address' => 'Jakarta Pusat',
            'status' => 'verified',
        ]);

        $financeUser = User::factory()->create([
            'organization_id' => $org->id,
            'email' => 'bendahara@pedulinusantara.org',
            'password' => Hash::make('rahasiaFinance2026!'),
        ]);
        $financeUser->assignRole(RoleEnum::FINANCE->value);

        $response = $this->post('/login', [
            'email' => 'bendahara@pedulinusantara.org',
            'password' => 'rahasiaFinance2026!',
        ]);

        $this->assertAuthenticatedAs($financeUser, 'web');
        $this->assertTrue(Auth::guard('web')->user()->hasRole(RoleEnum::FINANCE->value));
        $response->assertRedirect('/dashboard');
    }

    /**
     * Test registration screen can be rendered.
     */
    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSeeText('Pendaftaran Akun Baru');
        $response->assertSeeText('Donatur');
        $response->assertSeeText('Penerima Bantuan');
    }

    /**
     * Test new donors can register.
     */
    public function test_new_donors_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Donatur Dermawan Baru',
            'email' => 'donatur.baru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'account_type' => 'donatur',
            'terms' => '1',
        ]);

        $this->assertAuthenticated('web');
        $response->assertRedirect('/dashboard');

        // Pastikan akun tersimpan di database MySQL
        $this->assertDatabaseHas('users', [
            'email' => 'donatur.baru@example.com',
            'name' => 'Donatur Dermawan Baru',
        ]);

        // Pastikan role Donatur terpasang
        $registeredUser = User::where('email', 'donatur.baru@example.com')->first();
        $this->assertNotNull($registeredUser);
        $this->assertTrue($registeredUser->hasRole(RoleEnum::DONATUR->value));

        // Verifikasi audit log registrasi
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $registeredUser->id,
            'action' => 'register',
        ]);
    }

    /**
     * Test new beneficiaries can register.
     */
    public function test_new_beneficiaries_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Mustahik Dhuafa',
            'email' => 'mustahik@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'account_type' => 'penerima_bantuan',
            'terms' => '1',
        ]);

        $this->assertAuthenticated('web');
        $response->assertRedirect(route('beneficiary.apply'));

        $registeredUser = User::where('email', 'mustahik@example.com')->first();
        $this->assertNotNull($registeredUser);
        $this->assertTrue($registeredUser->hasRole(RoleEnum::PENERIMA_BANTUAN->value));
    }

    /**
     * Test registration fails with duplicate email.
     */
    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'duplikat@example.com']);

        $response = $this->post('/register', [
            'name' => 'User Kedua',
            'email' => 'duplikat@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * Test authenticated user can logout.
     */
    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $response = $this->post('/logout');

        $this->assertGuest('web');
        $response->assertRedirect('/login');

        // Verifikasi audit log logout
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'logout',
        ]);
    }

    /**
     * Test authenticated user is redirected away from login page.
     */
    public function test_authenticated_user_cannot_view_login_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')->get('/login');

        $response->assertRedirect('/dashboard');
    }

    /**
     * Test forgot password screen can be rendered.
     */
    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSeeText('Lupa Kata Sandi');
        $response->assertSeeText('Alamat Email Terdaftar');
    }

    /**
     * Test reset password link can be requested.
     */
    public function test_reset_password_link_can_be_requested(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $user = User::factory()->create([
            'email' => 'user.reset@example.com',
        ]);

        $response = $this->post('/forgot-password', [
            'email' => 'user.reset@example.com',
        ]);

        $response->assertSessionHas('status');
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $user,
            \Illuminate\Auth\Notifications\ResetPassword::class
        );
    }

    /**
     * Test reset password screen can be rendered.
     */
    public function test_reset_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/reset-password/sample-token?email=user.reset@example.com');

        $response->assertStatus(200);
        $response->assertSeeText('Atur Ulang Kata Sandi');
    }

    /**
     * Test password can be reset with valid token.
     */
    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user.valid@example.com',
            'password' => Hash::make('oldPassword123!'),
        ]);

        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'user.valid@example.com',
            'password' => 'newSecretPassword2026!',
            'password_confirmation' => 'newSecretPassword2026!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('newSecretPassword2026!', $user->password));
    }
}

