<?php

namespace App\Http\Controllers\Web;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Menampilkan form login berbasis web session.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->intended('/dashboard');
        }

        return view('auth.login');
    }

    /**
     * Memproses autentikasi login multi-role.
     */
    public function login(Request $request): RedirectResponse
    {
        // 1. Rate Limiting login attempts
        $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        // 2. Validasi Input
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // 3. Otentikasi Web Guard
        $remember = $request->boolean('remember');

        if (Auth::guard('web')->attempt([
            'email' => strtolower($credentials['email']),
            'password' => $credentials['password'],
        ], $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::guard('web')->user();

            // 4. Catat Audit Trail Login
            $this->auditLogService->logAuthEvent('login', $user, $request);

            $roleName = $user->getRoleNames()->first() ?? 'Member';

            return redirect()->intended('/dashboard')
                ->with('success', "Selamat datang kembali, {$user->name}! Login berhasil sebagai {$roleName}.");
        }

        // Hit Rate Limiter bila gagal
        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors([
                'email' => 'Kombinasi email dan kata sandi yang Anda masukkan tidak sesuai dengan data kami.',
            ]);
    }

    /**
     * Menampilkan form registrasi publik (Donatur atau Penerima Bantuan).
     */
    public function showRegisterForm(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->intended('/dashboard');
        }

        $defaultRole = $request->query('role') === 'penerima_bantuan' ? 'penerima_bantuan' : 'donatur';

        return view('auth.register', [
            'defaultRole' => $defaultRole,
        ]);
    }

    /**
     * Memproses registrasi akun publik baru (Donatur atau Penerima Bantuan).
     */
    public function register(Request $request): RedirectResponse
    {
        // Tetapkan fallback tipe akun ke donatur jika tidak disertakan
        if (! $request->filled('account_type')) {
            $request->merge(['account_type' => 'donatur']);
        }

        // 1. Validasi Input Registrasi
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_type' => ['required', 'string', 'in:donatur,penerima_bantuan'],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar di platform SocialCare.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal harus terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'account_type.required' => 'Pilih jenis akun yang ingin didaftarkan.',
            'account_type.in' => 'Jenis akun tidak valid.',
            'terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Privasi SocialCare.',
        ]);

        // 2. Simpan Data Pengguna Baru
        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
        ]);

        // 3. Tetapkan Role Berdasarkan Pilihan Akun Publik
        $isBeneficiary = ($validated['account_type'] === 'penerima_bantuan');
        $assignedRole = $isBeneficiary ? RoleEnum::PENERIMA_BANTUAN->value : RoleEnum::DONATUR->value;

        $user->assignRole($assignedRole);

        // 4. Login Otomatis dan Regenerasi Sesi
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        // 5. Catat Audit Log
        $this->auditLogService->logAuthEvent('register', $user, $request);

        if ($isBeneficiary) {
            return redirect()->route('beneficiary.apply')
                ->with('success', 'Akun Penerima Bantuan berhasil didaftarkan! Silakan lengkapi formulir pengajuan bantuan sosial di bawah ini.');
        }

        return redirect()->intended('/dashboard')
            ->with('success', 'Akun Donatur berhasil didaftarkan! Selamat datang di platform SocialCare.');
    }

    /**
     * Memproses logout pengguna secara aman dengan CSRF protection.
     */
    public function logout(Request $request): RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            /** @var User $user */
            $user = Auth::guard('web')->user();
            $this->auditLogService->logAuthEvent('logout', $user, $request);

            Auth::guard('web')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah berhasil keluar dari sistem SocialCare.');
    }

    /**
     * Menampilkan formulir permohonan reset kata sandi (Lupa Password).
     */
    public function showForgotPasswordForm(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->intended('/dashboard');
        }

        return view('auth.forgot-password');
    }

    /**
     * Mengirim tautan reset kata sandi ke email pengguna.
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $status = Password::sendResetLink($validated);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    /**
     * Menampilkan formulir pembuatan kata sandi baru dengan token reset.
     */
    public function showResetPasswordForm(Request $request, string $token): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->intended('/dashboard');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Menyimpan kata sandi baru yang telah direset.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'token.required' => 'Token reset kata sandi tidak ditemukan.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal harus terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $status = Password::reset($validated, function (User $user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
            ])->save();

            // Cabut seluruh personal access tokens sebelumnya demi keamanan
            $user->tokens()->delete();
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', __($status) . ' Silakan masuk dengan kata sandi baru Anda.');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}

