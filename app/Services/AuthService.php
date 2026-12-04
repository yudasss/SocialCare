<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Symfony\Component\HttpFoundation\Response;

class AuthService extends BaseService
{
    /**
     * Mendaftarkan pengguna baru ke sistem.
     *
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
        ]);

        event(new Registered($user));

        $roleName = $data['role'] ?? \App\Enums\RoleEnum::DONATUR->value;
        $user->assignRole($roleName);

        $deviceName = $data['device_name'] ?? 'auth_token';
        $token = $user->createToken($deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Otentikasi login pengguna dan penerbitan token Sanctum.
     *
     * @param  array<string, mixed>  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw new BusinessException(
                'Email atau kata sandi yang Anda masukkan salah.',
                Response::HTTP_UNAUTHORIZED,
                ['credentials' => ['Kombinasi email dan kata sandi tidak cocok.']]
            );
        }

        $deviceName = $credentials['device_name'] ?? 'auth_token';
        $token = $user->createToken($deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Logout pengguna dengan mencabut access token saat ini.
     */
    public function logout(User $user): void
    {
        $currentToken = $user->currentAccessToken();

        if ($currentToken) {
            $currentToken->delete();
        }
    }

    /**
     * Memperbarui profil pengguna.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $emailChanged = isset($data['email']) && strtolower($data['email']) !== $user->email;

        $user->name = $data['name'] ?? $user->name;

        if ($emailChanged) {
            $user->email = strtolower($data['email']);
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return $user;
    }

    /**
     * Mengubah kata sandi pengguna.
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new BusinessException(
                'Kata sandi saat ini tidak cocok.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['current_password' => ['Kata sandi saat ini salah.']]
            );
        }

        $user->forceFill([
            'password' => Hash::make($newPassword),
        ])->save();
    }

    /**
     * Mendapatkan daftar token aktif milik pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTokens(User $user): array
    {
        $currentTokenId = $user->currentAccessToken()?->id;

        return $user->tokens->map(function ($token) use ($currentTokenId) {
            return [
                'id' => $token->id,
                'name' => $token->name,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
                'is_current' => $token->id === $currentTokenId,
            ];
        })->values()->all();
    }

    /**
     * Mencabut token tertentu milik pengguna.
     */
    public function revokeToken(User $user, int|string $tokenId): void
    {
        $token = $user->tokens()->where('id', $tokenId)->first();

        if (! $token) {
            throw new BusinessException(
                'Token tidak ditemukan atau bukan milik Anda.',
                Response::HTTP_NOT_FOUND
            );
        }

        $token->delete();
    }

    /**
     * Mengirim link reset kata sandi ke email pengguna.
     */
    public function forgotPassword(string $email): void
    {
        $status = Password::sendResetLink(['email' => strtolower($email)]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw new BusinessException(
                __($status),
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Mereset kata sandi dengan token reset.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function resetPassword(array $credentials): void
    {
        $status = Password::reset($credentials, function (User $user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
            ])->save();

            // Cabut seluruh token sesi sebelumnya demi keamanan
            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw new BusinessException(
                __($status),
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Mengirim ulang notifikasi verifikasi email.
     */
    public function sendEmailVerificationNotification(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            throw new BusinessException(
                'Alamat email Anda sudah terverifikasi sebelumnya.',
                Response::HTTP_BAD_REQUEST
            );
        }

        $user->sendEmailVerificationNotification();
    }

    /**
     * Menandai email sebagai terverifikasi.
     */
    public function verifyEmail(User $user, string $hash): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            throw new BusinessException(
                'Tautan verifikasi email tidak valid atau sudah kadaluarsa.',
                Response::HTTP_FORBIDDEN
            );
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }
    }
}

