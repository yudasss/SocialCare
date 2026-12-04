<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ComplaintService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Membuat tiket pengaduan / laporan baru dari donatur, mustahik, atau publik.
     *
     * @param array<string, mixed> $data
     */
    public function createComplaint(array $data, ?User $user = null, ?UploadedFile $attachment = null): Complaint
    {
        $yearMonth = Carbon::now()->format('Ym');
        $randomSeq = strtoupper(Str::random(5));
        $ticketCode = "TKT-{$yearMonth}-{$randomSeq}";

        $attachmentPath = null;
        if ($attachment) {
            $attachmentPath = $attachment->store('complaints/attachments', 'public');
        }

        return DB::transaction(function () use ($data, $user, $ticketCode, $attachmentPath) {
            $complaint = Complaint::create([
                'ticket_code' => $ticketCode,
                'organization_id' => $data['organization_id'] ?? ($user?->organization_id ?? null),
                'user_id' => $user?->id ?? ($data['user_id'] ?? null),
                'reporter_name' => $data['reporter_name'] ?? ($user?->name ?? 'Anonim'),
                'reporter_email' => $data['reporter_email'] ?? ($user?->email ?? ''),
                'reporter_phone' => $data['reporter_phone'] ?? ($user?->profile?->phone_number ?? null),
                'category' => $data['category'] ?? 'other',
                'subject' => $data['subject'],
                'description' => $data['description'],
                'attachment_path' => $attachmentPath,
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'submitted',
            ]);

            $this->auditLogService->log(
                'create',
                "Penyampaian tiket pengaduan publik [{$ticketCode}]: {$complaint->subject}",
                $complaint,
                ['category' => $complaint->category, 'priority' => $complaint->priority],
                $user
            );

            event(new \App\Events\ComplaintCreatedEvent($complaint));

            return $complaint;
        });
    }

    /**
     * Memperbarui status dan solusi investigasi tiket pengaduan oleh staf/admin yayasan.
     */
    public function updateStatus(
        Complaint $complaint,
        string $status,
        ?string $resolutionNotes,
        User $officer
    ): Complaint {
        if (! in_array($status, ['submitted', 'in_investigation', 'resolved', 'rejected'], true)) {
            throw new BusinessException('Status tindak lanjut pengaduan tidak valid.');
        }

        return DB::transaction(function () use ($complaint, $status, $resolutionNotes, $officer) {
            $updateData = [
                'status' => $status,
                'handled_by' => $officer->id,
                'resolution_notes' => $resolutionNotes,
            ];

            if (in_array($status, ['resolved', 'rejected'], true)) {
                $updateData['resolved_at'] = now();
            }

            $complaint->update($updateData);

            $this->auditLogService->log(
                'update',
                "Tindak lanjut pengaduan [{$complaint->ticket_code}]: status diubah menjadi {$status}",
                $complaint,
                ['status' => $status, 'handled_by' => $officer->id],
                $officer
            );

            return $complaint->fresh(['organization', 'user', 'handler']);
        });
    }

    /**
     * Melacak tiket pengaduan berdasarkan kode tiket dan email pelapor (Publik).
     */
    public function trackTicket(string $ticketCode, string $reporterEmail): ?Complaint
    {
        return Complaint::with(['organization', 'handler:id,name'])
            ->where('ticket_code', trim($ticketCode))
            ->where('reporter_email', trim($reporterEmail))
            ->first();
    }

    /**
     * Menampilkan daftar pengaduan dengan filter tenancy dan kategori.
     *
     * @param array<string, mixed> $filters
     */
    public function getComplaints(array $filters, User $actor, int $perPage = 15): LengthAwarePaginator
    {
        $query = Complaint::with(['organization', 'user', 'handler']);

        // Multi-tenant scoping
        if (! $actor->isSuperAdmin()) {
            $query->where('organization_id', $actor->organization_id);
        } elseif (! empty($filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('reporter_email', 'like', "%{$search}%");
            });
        }

        return $query->latest('id')->paginate($perPage);
    }
}

