<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    /**
     * Memverifikasi pendaftaran user baru berhasil.
     */
    public function test_user_can_register_successfully(): void
    {
        $payload = [
            'name' => 'Budi Pratama',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'TestDevice',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'email_verified',
                        'created_at',
                    ],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'name' => 'Budi Pratama',
                        'email' => 'budi@example.com',
                        'email_verified' => false,
                    ],
                    'token_type' => 'Bearer',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'name' => 'Budi Pratama',
        ]);
    }

    /**
     * Memverifikasi validasi form registrasi ketika data tidak lengkap.
     */
    public function test_registration_validation_fails_with_invalid_data(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => '',
            'email' => 'bukan-email',
            'password' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => [
                    'name',
                    'email',
                    'password',
                ],
            ])
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Memverifikasi login berhasil dengan kredensial yang valid.
     */
    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'ahmad@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ahmad@example.com',
            'password' => 'secret1234',
            'device_name' => 'MobileApp',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => 'ahmad@example.com',
                    ],
                    'token_type' => 'Bearer',
                ],
            ]);
    }

    /**
     * Memverifikasi login gagal ketika kata sandi salah.
     */
    public function test_user_cannot_login_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'ahmad@example.com',
            'password' => Hash::make('secret1234'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ahmad@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Memverifikasi akses ke profil dengan Bearer token.
     */
    public function test_authenticated_user_can_access_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Nurhaliza',
            'email' => 'siti@example.com',
        ]);

        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/profile');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Siti Nurhaliza',
                    'email' => 'siti@example.com',
                ],
            ]);
    }

    /**
     * Memverifikasi request tanpa token ditolak (401 Unauthorized).
     */
    public function test_unauthenticated_user_cannot_access_profile(): void
    {
        $response = $this->getJson('/api/v1/auth/profile');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Sesi login tidak valid atau token otentikasi belum disertakan.',
            ]);
    }

    /**
     * Memverifikasi pembaruan profil pengguna.
     */
    public function test_authenticated_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
        ]);

        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/auth/profile', [
                'name' => 'Nama Baru Terverifikasi',
                'email' => 'baru@example.com',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Nama Baru Terverifikasi',
                    'email' => 'baru@example.com',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru Terverifikasi',
            'email' => 'baru@example.com',
        ]);
    }

    /**
     * Memverifikasi perubahan kata sandi pengguna.
     */
    public function test_authenticated_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'email' => 'andi@example.com',
            'password' => Hash::make('oldpassword123'),
        ]);

        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'oldpassword123',
                'new_password' => 'newpassword456',
                'new_password_confirmation' => 'newpassword456',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diubah.',
            ]);

        // Verifikasi login dengan kata sandi baru
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'andi@example.com',
            'password' => 'newpassword456',
        ]);

        $loginResponse->assertStatus(200);
    }

    /**
     * Memverifikasi pengelolaan token (daftar token & revocations).
     */
    public function test_authenticated_user_can_manage_tokens(): void
    {
        $user = User::factory()->create();
        $token1 = $user->createToken('Device 1');
        $token2 = $user->createToken('Device 2');

        $response = $this->withHeader('Authorization', 'Bearer '.$token1->plainTextToken)
            ->getJson('/api/v1/auth/tokens');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => ['id', 'name', 'last_used_at', 'created_at', 'is_current'],
                ],
            ]);

        // Cabut token2
        $deleteResponse = $this->withHeader('Authorization', 'Bearer '.$token1->plainTextToken)
            ->deleteJson('/api/v1/auth/tokens/'.$token2->accessToken->id);

        $deleteResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Token berhasil dicabut.',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token2->accessToken->id,
        ]);
    }

    /**
     * Memverifikasi logout mencabut token aktif saat ini.
     */
    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('LoginDevice');

        $response = $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logout berhasil. Sesi token telah dicabut.',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }
}

