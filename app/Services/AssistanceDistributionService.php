<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\DistributionFund;
use App\Models\DistributionItem;
use App\Models\DonationItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssistanceDistributionService extends BaseService
{
    /**
     * Menjadwalkan atau mencatat penyaluran bantuan sosial.
     *
     * @param  array<string, mixed>  $data
     */
    public function scheduleOrRecordDistribution(
        AssistanceApplication $application,
        User $actor,
        array $data,
        ?UploadedFile $handoverProof = null,
        ?UploadedFile $recipientSignature = null
    ): AssistanceDistribution {
        // 1. Validasi batas tenant / isolasi organisasi
        $this->verifyOrganizationAccess($application->organization_id, $actor);

        // 2. Validasi status pengajuan bantuan
        if (! in_array($application->status, ['approved', 'distributed'], true)) {
            throw new BusinessException("Penyaluran bantuan hanya dapat dilakukan untuk pengajuan yang berstatus 'approved' atau 'distributed'. Status saat ini: '{$application->status}'.");
        }

        return DB::transaction(function () use (
            $application,
            $actor,
            $data,
            $handoverProof,
            $recipientSignature
        ) {
            // Generate kode penyaluran unik
            $distributionCode = $this->generateDistributionCode();

            // Simpan foto bukti serah terima jika diunggah
            $handoverProofPath = null;
            if ($handoverProof instanceof UploadedFile) {
                $handoverProofPath = $handoverProof->store("distributions/{$distributionCode}", 'public');
            }

            // Simpan tanda tangan / BAST jika diunggah
            $recipientSignaturePath = null;
            if ($recipientSignature instanceof UploadedFile) {
                $recipientSignaturePath = $recipientSignature->store("distributions/{$distributionCode}", 'public');
            }

            // Tentukan status awal penyaluran
            $status = $data['status'] ?? 'planned';
            // Jika ada bukti serah terima dan tanda tangan serta belum diset khusus, bisa completed
            if (! isset($data['status']) && $handoverProofPath && $recipientSignaturePath) {
                $status = 'completed';
            }

            // Buat entitas induk penyaluran
            $distribution = AssistanceDistribution::create([
                'organization_id' => $application->organization_id,
                'assistance_application_id' => $application->id,
                'officer_id' => $data['officer_id'] ?? $actor->id,
                'distribution_code' => $distributionCode,
                'distribution_date' => $data['distribution_date'],
                'channel' => $data['channel'],
                'status' => $status,
                'handover_proof_path' => $handoverProofPath,
                'recipient_signature_path' => $recipientSignaturePath,
                'notes' => $data['notes'] ?? null,
            ]);

            // Proses rincian item barang bantuan
            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $itemData) {
                    $donationItemId = $itemData['donation_item_id'] ?? null;

                    if ($donationItemId) {
                        $donationItem = DonationItem::with('donation')->find($donationItemId);
                        if ($donationItem) {
                            // Validasi kepemilikan organisasi barang donasi
                            if ($donationItem->donation && $donationItem->donation->organization_id !== $application->organization_id) {
                                throw new BusinessException("Barang donasi ID {$donationItemId} bukan milik organisasi Anda.");
                            }

                            // Update kuantitas barang yang telah disalurkan
                            $qtyToDistribute = (float) $itemData['quantity'];
                            $newDistributedQty = (float) $donationItem->distributed_quantity + $qtyToDistribute;
                            $donationItem->distributed_quantity = $newDistributedQty;

                            if ($newDistributedQty >= (float) $donationItem->quantity) {
                                $donationItem->status = 'distributed';
                            }
                            $donationItem->save();
                        }
                    }

                    DistributionItem::create([
                        'assistance_distribution_id' => $distribution->id,
                        'donation_item_id' => $donationItemId,
                        'item_name' => $itemData['item_name'],
                        'quantity' => (float) $itemData['quantity'],
                        'unit' => $itemData['unit'],
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                }
            }

            // Proses rincian pencairan dana bantuan
            if (! empty($data['funds']) && is_array($data['funds'])) {
                foreach ($data['funds'] as $fundData) {
                    DistributionFund::create([
                        'assistance_distribution_id' => $distribution->id,
                        'amount' => (float) $fundData['amount'],
                        'payment_method' => $fundData['payment_method'],
                        'disbursement_reference' => $fundData['disbursement_reference'] ?? null,
                    ]);
                }
            }

            // Perbarui status pengajuan bantuan sosial
            if ($status === 'completed') {
                $application->update(['status' => 'completed']);
            } elseif (in_array($status, ['planned', 'in_transit'], true) && $application->status === 'approved') {
                $application->update(['status' => 'distributed']);
            }

            $loaded = $distribution->load([
                'officer:id,name,email',
                'application.beneficiary.user',
                'items.donationItem',
                'funds',
            ]);

            if ($status === 'completed') {
                Cache::forever('transparency:version', ((int) Cache::get('transparency:version', 1)) + 1);
                app(NotificationService::class)->sendAssistanceDistributed($loaded);
                event(new \App\Events\AidDistributedEvent($loaded));
            }

            return $loaded;
        });
    }

    /**
     * Memperbarui status penyaluran dan mengunggah bukti serah terima / tanda tangan.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDistributionStatus(
        AssistanceDistribution $distribution,
        User $actor,
        array $data,
        ?UploadedFile $handoverProof = null,
        ?UploadedFile $recipientSignature = null
    ): AssistanceDistribution {
        // Validasi akses tenant
        $this->verifyOrganizationAccess($distribution->organization_id, $actor);

        return DB::transaction(function () use (
            $distribution,
            $data,
            $handoverProof,
            $recipientSignature
        ) {
            $updatePayload = [
                'status' => $data['status'],
            ];

            if (isset($data['notes'])) {
                $updatePayload['notes'] = $data['notes'];
            }

            // Upload bukti serah terima jika diberikan
            if ($handoverProof instanceof UploadedFile) {
                $updatePayload['handover_proof_path'] = $handoverProof->store(
                    "distributions/{$distribution->distribution_code}",
                    'public'
                );
            }

            // Upload tanda tangan / BAST jika diberikan
            if ($recipientSignature instanceof UploadedFile) {
                $updatePayload['recipient_signature_path'] = $recipientSignature->store(
                    "distributions/{$distribution->distribution_code}",
                    'public'
                );
            }

            $distribution->update($updatePayload);

            // Jika status berubah menjadi completed, sinkronkan ke pengajuan bantuan
            if ($data['status'] === 'completed') {
                $distribution->application()->update(['status' => 'completed']);
            }

            $freshDist = $distribution->fresh([
                'officer:id,name,email',
                'application.beneficiary.user',
                'items.donationItem',
                'funds',
            ]);

            if ($data['status'] === 'completed') {
                Cache::forever('transparency:version', ((int) Cache::get('transparency:version', 1)) + 1);
                app(NotificationService::class)->sendAssistanceDistributed($freshDist);
                event(new \App\Events\AidDistributedEvent($freshDist));
            }

            return $freshDist;
        });
    }

    /**
     * Menampilkan daftar penyaluran bantuan dengan filter dan pagination.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listDistributions(array $filters = [], int $perPage = 15, ?User $actor = null): LengthAwarePaginator
    {
        $query = AssistanceDistribution::with([
            'officer:id,name,email',
            'application.beneficiary',
            'items',
            'funds',
        ]);

        // Isolasi tenant
        if ($actor && ! $actor->isSuperAdmin() && $actor->organization_id) {
            $query->where('organization_id', $actor->organization_id);
        }

        // Filter pengajuan spesifik
        if (! empty($filters['assistance_application_id'])) {
            $query->where('assistance_application_id', (int) $filters['assistance_application_id']);
        }

        // Filter status
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter kanal penyaluran
        if (! empty($filters['channel'])) {
            $query->where('channel', $filters['channel']);
        }

        // Filter rentang tanggal penyaluran
        if (! empty($filters['date_from'])) {
            $query->whereDate('distribution_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('distribution_date', '<=', $filters['date_to']);
        }

        // Pencarian teks (kode penyaluran, nama penerima)
        if (! empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('distribution_code', 'like', $searchTerm)
                    ->orWhereHas('application.beneficiary', function ($bq) use ($searchTerm) {
                        $bq->where('full_name', 'like', $searchTerm)
                            ->orWhere('nik', 'like', $searchTerm);
                    });
            });
        }

        return $query->latest('distribution_date')->latest('id')->paginate($perPage);
    }

    /**
     * Mengambil detail satu penyaluran bantuan sosial.
     */
    public function getDistributionDetail(AssistanceDistribution $distribution, ?User $actor = null): AssistanceDistribution
    {
        if ($actor) {
            $this->verifyOrganizationAccess($distribution->organization_id, $actor);
        }

        return $distribution->load([
            'officer:id,name,email',
            'application.beneficiary',
            'items.donationItem',
            'funds',
        ]);
    }

    /**
     * Mengambil daftar penyaluran untuk akun penerima bantuan (Portal).
     */
    public function getBeneficiaryDistributions(AssistanceApplication $application, User $beneficiaryUser): Collection
    {
        // Validasi kepemilikan pengajuan
        if (! $application->beneficiary || $application->beneficiary->user_id !== $beneficiaryUser->id) {
            throw new BusinessException('Anda tidak memiliki akses ke data penyaluran permohonan ini.');
        }

        return $application->distributions()
            ->with([
                'officer:id,name,email',
                'items.donationItem',
                'funds',
            ])
            ->latest('distribution_date')
            ->latest('id')
            ->get();
    }

    /**
     * Memeriksa otorisasi batas organisasi/tenant.
     */
    protected function verifyOrganizationAccess(int $resourceOrgId, User $actor): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        if ((int) $actor->organization_id !== $resourceOrgId) {
            throw new BusinessException('Akses ditolak: Anda tidak memiliki wewenang pada data organisasi ini.');
        }
    }

    /**
     * Generate kode unik penyaluran (format: DIST-YYYYMMDD-XXXXX).
     */
    protected function generateDistributionCode(): string
    {
        do {
            $code = 'DIST-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        } while (AssistanceDistribution::where('distribution_code', $code)->exists());

        return $code;
    }
}

