<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DonationProgram;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BeneficiaryPortalController extends Controller
{
    /**
     * Menampilkan daftar permohonan bantuan milik pemohon saat ini.
     */
    public function applications(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return view('beneficiary.applications.index', [
            'user' => $user,
        ]);
    }

    /**
     * Menampilkan formulir permohonan bantuan sosial baru.
     */
    public function applyForm(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $beneficiary = Beneficiary::withoutGlobalScopes()->where('user_id', $user->id)->first();
        $assistanceTypes = AssistanceType::withoutGlobalScopes()->where('is_active', true)->get();
        $organizations = Organization::active()->get();
        $programs = DonationProgram::where('status', 'active')->with('category')->get();

        return view('beneficiary.apply', [
            'user' => $user,
            'beneficiary' => $beneficiary,
            'assistanceTypes' => $assistanceTypes,
            'organizations' => $organizations,
            'programs' => $programs,
        ]);
    }

    /**
     * Menyimpan permohonan bantuan sosial baru ke database MySQL.
     */
    public function applySubmit(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $validated = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'assistance_type_id' => ['required', 'exists:assistance_types,id'],
            'donation_program_id' => ['nullable', 'exists:donation_programs,id'],
            'urgency_level' => ['required', 'in:low,medium,high,critical'],
            'requested_amount' => ['nullable', 'numeric', 'min:0'],
            'reason_of_need' => ['required', 'string', 'min:15', 'max:2000'],
            // Data Pemohon (jika belum terdaftar sebagai beneficiary)
            'nik' => ['required', 'string', 'digits:16'],
            'phone_number' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'in:male,female'],
            'family_card_number' => ['nullable', 'string', 'digits:16'],
        ], [
            'organization_id.required' => 'Pilih lembaga/organisasi tujuan permohonan.',
            'assistance_type_id.required' => 'Pilih jenis bantuan sosial yang diajukan.',
            'urgency_level.required' => 'Pilih tingkat urgensi permohonan.',
            'reason_of_need.required' => 'Alasan dan kondisi kebutuhan wajib dijelaskan.',
            'reason_of_need.min' => 'Alasan kebutuhan minimal 15 karakter.',
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus berjumlah tepat 16 digit angka.',
            'phone_number.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'address.required' => 'Alamat lengkap tempat tinggal wajib diisi.',
        ]);

        // Pastikan atau buat entitas Beneficiary pemohon
        $beneficiary = Beneficiary::withoutGlobalScopes()->where('user_id', $user->id)->first();

        if (! $beneficiary) {
            $beneficiary = Beneficiary::create([
                'organization_id' => (int) $validated['organization_id'],
                'user_id' => $user->id,
                'nik' => $validated['nik'],
                'family_card_number' => $validated['family_card_number'] ?? null,
                'full_name' => $user->name,
                'gender' => $validated['gender'] ?? 'male',
                'birth_date' => now()->subYears(25)->toDateString(),
                'phone_number' => $validated['phone_number'],
                'address' => $validated['address'],
                'city' => $validated['city'] ?? 'Kota Jakarta',
                'province' => $validated['province'] ?? 'DKI Jakarta',
                'status' => 'verified',
            ]);
        } else {
            // Update kontak & alamat jika berubah
            $beneficiary->update([
                'phone_number' => $validated['phone_number'],
                'address' => $validated['address'],
                'city' => $validated['city'] ?? $beneficiary->city,
                'province' => $validated['province'] ?? $beneficiary->province,
                'family_card_number' => $validated['family_card_number'] ?? $beneficiary->family_card_number,
            ]);
        }

        // Generate application code unik
        $todayPrefix = 'APP-' . date('Ymd');
        $randomSuffix = strtoupper(Str::random(4));
        $code = "{$todayPrefix}-{$randomSuffix}";

        while (AssistanceApplication::withoutGlobalScopes()->where('application_code', $code)->exists()) {
            $randomSuffix = strtoupper(Str::random(4));
            $code = "{$todayPrefix}-{$randomSuffix}";
        }

        // Simpan permohonan
        $application = AssistanceApplication::create([
            'organization_id' => (int) $validated['organization_id'],
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => (int) $validated['assistance_type_id'],
            'donation_program_id' => ! empty($validated['donation_program_id'] ?? null) ? (int) $validated['donation_program_id'] : null,
            'application_code' => $code,
            'submission_date' => now()->toDateString(),
            'requested_amount' => $validated['requested_amount'] ?? 0.00,
            'urgency_level' => $validated['urgency_level'],
            'reason_of_need' => $validated['reason_of_need'],
            'status' => 'submitted',
        ]);

        return redirect()->route('beneficiary.applications.index')
            ->with('success', "Permohonan bantuan sosial berhasil diajukan dengan kode: {$application->application_code}. Petugas kami akan segera meninjau berkas Anda.");
    }
}

