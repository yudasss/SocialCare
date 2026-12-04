<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\UserProfile;
use App\Services\AuditLogService;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Injeksi dependensi layanan autentikasi & audit log.
     */
    public function __construct(
        protected AuthService $authService,
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Menampilkan halaman manajemen profil akun pengguna & preferensi.
     */
    public function edit(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $user->load(['profile', 'organization']);

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Memperbarui informasi biodata profil pengguna via formulir web POST/PUT.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'nik' => ['nullable', 'string', 'size:16'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_anonymous_default' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'avatar.max' => 'Ukuran avatar maksimal 2MB.',
        ]);

        // Simpan data dasar akun user
        $this->authService->updateProfile($user, [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        // Kelola berkas avatar jika diunggah
        $avatarPath = $user->profile?->avatar_path;
        if ($request->hasFile('avatar') && $request->file('avatar') instanceof UploadedFile) {
            $avatarPath = $request->file('avatar')->store("avatars/{$user->id}", 'public');
        }

        // Simpan atau perbarui UserProfile
        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'phone_number' => $validated['phone_number'] ?? null,
                'nik' => $validated['nik'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'province' => $validated['province'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'is_anonymous_default' => (bool) ($validated['is_anonymous_default'] ?? false),
                'avatar_path' => $avatarPath,
            ]
        );

        $this->auditLogService->log(
            'update',
            "Pengguna {$user->name} memperbarui data profil akun.",
            $user,
            ['email' => $user->email],
            $user,
            $request
        );

        return redirect()->route('profile.edit')
            ->with('success', 'Profil akun Anda berhasil diperbarui.');
    }

    /**
     * Memperbarui kata sandi akun pengguna.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return redirect()->back()
                ->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok dengan catatan sistem kami.'])
                ->withInput();
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $this->auditLogService->log(
            'update',
            "Pengguna {$user->name} berhasil mengubah kata sandi akun.",
            $user,
            ['action_type' => 'password_change'],
            $user,
            $request
        );

        return redirect()->route('profile.edit')
            ->with('success', 'Kata sandi akun Anda berhasil diperbarui dengan aman.');
    }
}

