<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Registrasi pengguna baru.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->successResponse([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Registrasi akun berhasil. Silakan cek email untuk verifikasi.', Response::HTTP_CREATED);
    }

    /**
     * Login pengguna dan terbitkan token Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        app(AuditLogService::class)->logAuthEvent('login', $result['user'], $request);

        return $this->successResponse([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Login berhasil.');
    }

    /**
     * Logout pengguna (mencabut access token saat ini).
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authService->logout($user);

        app(AuditLogService::class)->logAuthEvent('logout', $user, $request);

        return $this->successResponse(null, 'Logout berhasil. Sesi token telah dicabut.');
    }

    /**
     * Mengambil data profil pengguna yang sedang login.
     */
    public function profile(Request $request): JsonResponse
    {
        return $this->successResponse(
            new UserResource($request->user()),
            'Data profil berhasil diambil.'
        );
    }

    /**
     * Memperbarui profil pengguna.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile($request->user(), $request->validated());

        return $this->successResponse(
            new UserResource($user),
            'Profil berhasil diperbarui.'
        );
    }

    /**
     * Mengubah kata sandi pengguna.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->authService->changePassword(
            $user,
            $request->validated('current_password'),
            $request->validated('new_password')
        );

        app(AuditLogService::class)->logAuthEvent('password_changed', $user, $request);

        return $this->successResponse(null, 'Kata sandi berhasil diubah.');
    }

    /**
     * Mendapatkan daftar token aktif milik pengguna.
     */
    public function tokens(Request $request): JsonResponse
    {
        $tokens = $this->authService->getTokens($request->user());

        return $this->successResponse($tokens, 'Daftar token aktif berhasil diambil.');
    }

    /**
     * Mencabut token spesifik berdasarkan ID token.
     */
    public function revokeToken(Request $request, int|string $tokenId): JsonResponse
    {
        $this->authService->revokeToken($request->user(), $tokenId);

        return $this->successResponse(null, 'Token berhasil dicabut.');
    }

    /**
     * Mengirimkan link reset kata sandi ke email.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->forgotPassword($request->validated('email'));

        return $this->successResponse(null, 'Tautan reset kata sandi telah dikirim ke email Anda.');
    }

    /**
     * Mereset kata sandi dengan token reset.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword($request->validated());

        return $this->successResponse(null, 'Kata sandi berhasil direset. Silakan login kembali.');
    }

    /**
     * Mengirim ulang tautan verifikasi email.
     */
    public function sendVerificationEmail(Request $request): JsonResponse
    {
        $this->authService->sendEmailVerificationNotification($request->user());

        return $this->successResponse(null, 'Tautan verifikasi email berhasil dikirim ulang.');
    }

    /**
     * Memverifikasi email pengguna.
     */
    public function verifyEmail(Request $request, int|string $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $id, (string) $user->getKey())) {
            throw new BusinessException('Identitas pengguna tidak cocok.', Response::HTTP_FORBIDDEN);
        }

        $this->authService->verifyEmail($user, $hash);

        return $this->successResponse(null, 'Email berhasil diverifikasi.');
    }
}

