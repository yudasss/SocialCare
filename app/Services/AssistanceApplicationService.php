<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AssistanceApplication;
use App\Models\AssistanceType;
use App\Models\Beneficiary;
use App\Models\DonationProgram;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssistanceApplicationService extends BaseService
{
    /**
     * Mengambil daftar jenis bantuan sosial suatu organisasi.
     */
    public function listTypes(?int $organizationId = null, bool $onlyActive = true): Collection
    {
        $query = AssistanceType::withoutGlobalScopes();

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if ($onlyActive) {
            $query->active();
        }

        return $query->latest('id')->get();
    }

    /**
     * Membuat jenis bantuan sosial baru.
     */
    public function createType(array $data, int $organizationId): AssistanceType
    {
        $slug = Str::slug($data['name']);
        $originalSlug = $slug;
        $counter = 1;

        while (AssistanceType::withoutGlobalScopes()->where('organization_id', $organizationId)->where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        return AssistanceType::create([
            'organization_id' => $organizationId,
            'name' => $data['name'],
            'slug' => $slug,
            'category' => $data['category'] ?? 'cash',
            'standard_amount' => $data['standard_amount'] ?? 0.00,
            'description' => $data['description'] ?? null,
            'required_documents' => $data['required_documents'] ?? [],
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Memperbarui jenis bantuan sosial.
     */
    public function updateType(AssistanceType $type, array $data): AssistanceType
    {
        $payload = [
            'category' => $data['category'] ?? $type->category,
            'standard_amount' => $data['standard_amount'] ?? $type->standard_amount,
            'description' => $data['description'] ?? $type->description,
            'required_documents' => $data['required_documents'] ?? $type->required_documents,
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : $type->is_active,
        ];

        if (isset($data['name']) && $data['name'] !== $type->name) {
            $payload['name'] = $data['name'];
            $slug = Str::slug($data['name']);
            $originalSlug = $slug;
            $counter = 1;

            while (AssistanceType::withoutGlobalScopes()
                ->where('organization_id', $type->organization_id)
                ->where('slug', $slug)
                ->where('id', '!=', $type->id)
                ->exists()) {
                $slug = "{$originalSlug}-{$counter}";
                $counter++;
            }

            $payload['slug'] = $slug;
        }

        $type->update($payload);

        return $type->fresh();
    }

    /**
     * Menghapus jenis bantuan sosial.
     */
    public function deleteType(AssistanceType $type): bool
    {
        if ($type->applications()->exists()) {
            throw new BusinessException('Jenis bantuan ini tidak dapat dihapus karena telah digunakan pada pengajuan bantuan sosial.');
        }

        return $type->delete();
    }

    /**
     * Mengajukan permohonan bantuan sosial baru.
     */
    public function createApplication(array $data, int $organizationId, ?User $creator = null): AssistanceApplication
    {
        $organization = Organization::findOrFail($organizationId);

        if (! $organization->isActive()) {
            throw new BusinessException('Organisasi penyalur bantuan saat ini sedang tidak aktif.');
        }

        // Tentukan penerima bantuan
        $beneficiaryId = $data['beneficiary_id'] ?? null;

        // Jika diajukan oleh pengguna login dengan role Penerima Bantuan
        if (! $beneficiaryId && $creator) {
            $beneficiary = Beneficiary::withoutGlobalScopes()
                ->where('organization_id', $organizationId)
                ->where('user_id', $creator->id)
                ->first();

            if (! $beneficiary) {
                throw new BusinessException('Akun Anda belum terdaftar sebagai data penerima bantuan pada organisasi ini.');
            }

            $beneficiaryId = $beneficiary->id;
        }

        if (! $beneficiaryId) {
            throw new BusinessException('Data penerima bantuan (beneficiary) wajib ditentukan.');
        }

        $beneficiary = Beneficiary::withoutGlobalScopes()->findOrFail($beneficiaryId);
        if ((int) $beneficiary->organization_id !== (int) $organizationId) {
            throw new BusinessException('Penerima bantuan tidak terdaftar pada organisasi ini.');
        }

        if ($beneficiary->status === 'blacklisted') {
            throw new BusinessException('Penerima bantuan ini masuk dalam daftar hitam (blacklisted) dan tidak dapat mengajukan bantuan.');
        }

        $type = AssistanceType::withoutGlobalScopes()->findOrFail($data['assistance_type_id']);
        if ((int) $type->organization_id !== (int) $organizationId) {
            throw new BusinessException('Jenis bantuan tidak terdaftar pada organisasi ini.');
        }

        if (! $type->is_active) {
            throw new BusinessException('Program jenis bantuan sosial ini sedang tidak aktif.');
        }

        $programId = $data['donation_program_id'] ?? null;
        if ($programId) {
            $program = DonationProgram::withoutGlobalScopes()->findOrFail($programId);
            if ((int) $program->organization_id !== (int) $organizationId) {
                throw new BusinessException('Program donasi pendana tidak sesuai dengan organisasi ini.');
            }
        }

        do {
            $applicationCode = 'APP-'.date('Ymd').'-'.strtoupper(Str::random(6));
        } while (AssistanceApplication::withoutGlobalScopes()->where('application_code', $applicationCode)->exists());

        $requestedAmount = isset($data['requested_amount']) && (float) $data['requested_amount'] > 0
            ? (float) $data['requested_amount']
            : (float) $type->standard_amount;

        return AssistanceApplication::create([
            'organization_id' => $organizationId,
            'beneficiary_id' => $beneficiary->id,
            'assistance_type_id' => $type->id,
            'donation_program_id' => $programId,
            'application_code' => $applicationCode,
            'submission_date' => $data['submission_date'] ?? now()->toDateString(),
            'requested_amount' => $requestedAmount,
            'urgency_level' => $data['urgency_level'] ?? 'medium',
            'reason_of_need' => $data['reason_of_need'],
            'status' => 'submitted',
        ])->load(['beneficiary.families', 'assistanceType', 'donationProgram']);
    }

    /**
     * Mengambil daftar permohonan bantuan sosial secara terpaginasi.
     */
    public function listApplications(array $filters = [], ?int $organizationId = null, ?User $user = null): LengthAwarePaginator
    {
        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary', 'assistanceType', 'donationProgram', 'reviewer:id,name']);

        // Jika diakses oleh penerima bantuan langsung
        if ($user && $user->hasRole(\App\Enums\RoleEnum::PENERIMA_BANTUAN->value) && ! $user->isSuperAdmin() && ! $user->hasRole(\App\Enums\RoleEnum::ADMIN_ORGANISASI->value) && ! $user->hasRole(\App\Enums\RoleEnum::PETUGAS_SOSIAL->value)) {
            $query->whereHas('beneficiary', fn ($bq) => $bq->where('user_id', $user->id));
        } elseif ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['urgency_level'])) {
            $query->where('urgency_level', $filters['urgency_level']);
        }

        if (! empty($filters['assistance_type_id'])) {
            $query->where('assistance_type_id', $filters['assistance_type_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('application_code', 'like', "%{$search}%")
                    ->orWhereHas('beneficiary', function ($bq) use ($search) {
                        $bq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->latest('id')->paginate($perPage);
    }

    /**
     * Mengambil detail permohonan bantuan sosial.
     */
    public function getApplicationDetail(int $id, ?int $organizationId = null): AssistanceApplication
    {
        $query = AssistanceApplication::withoutGlobalScopes()
            ->with(['beneficiary.families', 'beneficiary.documents', 'assistanceType', 'donationProgram', 'reviewer:id,name']);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        return $query->findOrFail($id);
    }

    /**
     * Memperbarui status review pengajuan bantuan sosial (in_review, surveyed, approved, rejected).
     */
    public function reviewApplication(AssistanceApplication $application, User $adminUser, array $data): AssistanceApplication
    {
        $status = $data['status'];
        $payload = [
            'status' => $status,
            'reviewed_by' => $adminUser->id,
            'reviewed_at' => now(),
            'officer_notes' => $data['officer_notes'] ?? $application->officer_notes,
        ];

        if ($status === 'approved') {
            $payload['approved_amount'] = isset($data['approved_amount'])
                ? (float) $data['approved_amount']
                : (float) $application->requested_amount;
        }

        if ($status === 'rejected') {
            if (empty($data['rejection_reason'])) {
                throw new BusinessException('Alasan penolakan pengajuan bantuan sosial wajib diisi.');
            }
            $payload['rejection_reason'] = $data['rejection_reason'];
        }

        $oldStatus = $application->status;
        $application->update($payload);

        $freshApp = $application->fresh(['beneficiary.user', 'assistanceType', 'donationProgram', 'reviewer']);

        $notes = $status === 'rejected'
            ? ($data['rejection_reason'] ?? null)
            : ($data['officer_notes'] ?? null);

        // Kirim notifikasi pembaruan status pengajuan bansos dan broadcast event realtime
        app(NotificationService::class)->sendApplicationStatusUpdated($freshApp, $oldStatus, $status, $notes);
        event(new \App\Events\ApplicationStatusUpdatedEvent($freshApp, $oldStatus, $status, $notes));

        // Rekam jejak audit aktivitas penelaahan bantuan sosial
        app(AuditLogService::class)->log(
            'review',
            "Penelaahan berkas permohonan bantuan sosial {$freshApp->application_code} menjadi status '{$status}'",
            $freshApp,
            ['old_status' => $oldStatus, 'new_status' => $status, 'notes' => $notes],
            $adminUser
        );

        return $freshApp;
    }
}

