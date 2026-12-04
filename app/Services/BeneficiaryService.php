<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Beneficiary;
use App\Models\BeneficiaryDocument;
use App\Models\BeneficiaryFamily;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BeneficiaryService extends BaseService
{
    /**
     * Mengambil daftar penerima bantuan sosial secara terpaginasi dengan filter.
     */
    public function listBeneficiaries(array $filters = [], ?int $organizationId = null): LengthAwarePaginator
    {
        $query = Beneficiary::withoutGlobalScopes()
            ->with(['assignedWorker:id,name,email', 'documents', 'families']);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', 'like', "%{$filters['city']}%");
        }

        if (! empty($filters['district'])) {
            $query->where('district', 'like', "%{$filters['district']}%");
        }

        if (! empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('family_card_number', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->latest('id')->paginate($perPage);
    }

    /**
     * Mendaftarkan penerima bantuan sosial baru.
     */
    public function createBeneficiary(array $data, int $organizationId): Beneficiary
    {
        // Validasi NIK unik dalam organisasi yang sama
        $exists = Beneficiary::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('nik', $data['nik'])
            ->exists();

        if ($exists) {
            throw new BusinessException('NIK penerima bantuan sudah terdaftar di organisasi ini.');
        }

        return DB::transaction(function () use ($data, $organizationId) {
            $beneficiary = Beneficiary::create([
                'organization_id' => $organizationId,
                'user_id' => $data['user_id'] ?? null,
                'nik' => $data['nik'],
                'family_card_number' => $data['family_card_number'] ?? null,
                'full_name' => $data['full_name'],
                'gender' => $data['gender'],
                'birth_date' => $data['birth_date'],
                'phone_number' => $data['phone_number'] ?? null,
                'address' => $data['address'],
                'rt_rw' => $data['rt_rw'] ?? null,
                'village' => $data['village'] ?? null,
                'district' => $data['district'] ?? null,
                'city' => $data['city'],
                'province' => $data['province'],
                'postal_code' => $data['postal_code'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'monthly_income' => $data['monthly_income'] ?? 0.00,
                'dependents_count' => $data['dependents_count'] ?? 0,
                'housing_status' => $data['housing_status'] ?? 'rented',
                'status' => 'pending',
                'assigned_to' => $data['assigned_to'] ?? null,
            ]);

            if (! empty($data['families']) && is_array($data['families'])) {
                foreach ($data['families'] as $familyData) {
                    BeneficiaryFamily::create([
                        'beneficiary_id' => $beneficiary->id,
                        'nik' => $familyData['nik'] ?? null,
                        'full_name' => $familyData['full_name'],
                        'relationship' => $familyData['relationship'],
                        'gender' => $familyData['gender'],
                        'birth_date' => $familyData['birth_date'] ?? null,
                        'education' => $familyData['education'] ?? null,
                        'occupation' => $familyData['occupation'] ?? null,
                        'is_dependent' => $familyData['is_dependent'] ?? true,
                    ]);
                }
            }

            return $beneficiary->load(['families', 'documents', 'assignedWorker']);
        });
    }

    /**
     * Mengambil detail lengkap penerima bantuan.
     */
    public function getBeneficiaryDetail(int $id, ?int $organizationId = null): Beneficiary
    {
        $query = Beneficiary::withoutGlobalScopes()
            ->with(['families', 'documents.verifiedByUser:id,name', 'assignedWorker:id,name', 'organization:id,name,slug']);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        return $query->findOrFail($id);
    }

    /**
     * Memperbarui data penerima bantuan.
     */
    public function updateBeneficiary(Beneficiary $beneficiary, array $data): Beneficiary
    {
        if (isset($data['nik']) && $data['nik'] !== $beneficiary->nik) {
            $exists = Beneficiary::withoutGlobalScopes()
                ->where('organization_id', $beneficiary->organization_id)
                ->where('nik', $data['nik'])
                ->where('id', '!=', $beneficiary->id)
                ->exists();

            if ($exists) {
                throw new BusinessException('NIK penerima bantuan sudah digunakan oleh penerima lain.');
            }
        }

        return DB::transaction(function () use ($beneficiary, $data) {
            $beneficiary->update($data);

            if (isset($data['families']) && is_array($data['families'])) {
                $beneficiary->families()->delete();
                foreach ($data['families'] as $familyData) {
                    BeneficiaryFamily::create([
                        'beneficiary_id' => $beneficiary->id,
                        'nik' => $familyData['nik'] ?? null,
                        'full_name' => $familyData['full_name'],
                        'relationship' => $familyData['relationship'],
                        'gender' => $familyData['gender'],
                        'birth_date' => $familyData['birth_date'] ?? null,
                        'education' => $familyData['education'] ?? null,
                        'occupation' => $familyData['occupation'] ?? null,
                        'is_dependent' => $familyData['is_dependent'] ?? true,
                    ]);
                }
            }

            return $beneficiary->fresh(['families', 'documents', 'assignedWorker']);
        });
    }

    /**
     * Menugaskan Petugas Sosial lapangan untuk memantau/mensurvei penerima bantuan.
     */
    public function assignWorker(Beneficiary $beneficiary, int $workerId): Beneficiary
    {
        $worker = User::findOrFail($workerId);

        if ((int) $worker->organization_id !== (int) $beneficiary->organization_id) {
            throw new BusinessException('Petugas sosial yang ditugaskan harus bernaung pada organisasi yang sama.');
        }

        $beneficiary->update([
            'assigned_to' => $workerId,
        ]);

        return $beneficiary->fresh(['assignedWorker']);
    }

    /**
     * Mengunggah berkas dokumen pendukung (KTP, KK, SKTM, Foto Rumah).
     */
    public function uploadDocument(Beneficiary $beneficiary, array $data, UploadedFile $file): BeneficiaryDocument
    {
        $path = $file->store("beneficiary_documents/{$beneficiary->id}", 'public');

        return BeneficiaryDocument::create([
            'beneficiary_id' => $beneficiary->id,
            'document_type' => $data['document_type'],
            'document_number' => $data['document_number'] ?? null,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'verification_status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Memverifikasi atau menolak dokumen pendukung.
     */
    public function verifyDocument(
        BeneficiaryDocument $document,
        User $adminUser,
        string $status,
        ?string $notes = null
    ): BeneficiaryDocument {
        $document->update([
            'verification_status' => $status,
            'verified_by' => $adminUser->id,
            'verified_at' => now(),
            'notes' => $notes ?? $document->notes,
        ]);

        return $document->fresh(['verifiedByUser']);
    }

    /**
     * Memperbarui status kelayakan/keaktifan penerima bantuan sosial.
     */
    public function updateStatus(Beneficiary $beneficiary, string $status): Beneficiary
    {
        $beneficiary->update([
            'status' => $status,
        ]);

        return $beneficiary->fresh(['assignedWorker']);
    }

    /**
     * Menghapus penerima bantuan (soft delete).
     */
    public function deleteBeneficiary(Beneficiary $beneficiary): bool
    {
        return $beneficiary->delete();
    }
}

