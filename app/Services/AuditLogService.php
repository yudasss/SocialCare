<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService extends BaseService
{
    /**
     * Mencatat aksi aktivitas (Audit Trail) ke database.
     *
     * @param  array<string, mixed>|null  $properties
     */
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $properties = null,
        ?User $actor = null,
        ?Request $request = null
    ): ActivityLog {
        $actor = $actor ?? (Auth::check() ? Auth::user() : null);

        $orgId = null;
        if ($actor && ! empty($actor->organization_id)) {
            $orgId = (int) $actor->organization_id;
        } elseif ($subject && isset($subject->organization_id)) {
            $orgId = (int) $subject->organization_id;
        }

        $ip = $request ? $request->ip() : request()->ip();
        $userAgent = $request ? $request->userAgent() : request()->userAgent();

        return ActivityLog::create([
            'organization_id' => $orgId,
            'user_id' => $actor?->id,
            'action' => strtolower($action),
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            'properties' => $properties,
            'created_at' => now(),
        ]);
    }

    /**
     * Helper mencatat aksi autentikasi (login, logout, refresh token).
     */
    public function logAuthEvent(string $action, User $user, ?Request $request = null): ActivityLog
    {
        $desc = match (strtolower($action)) {
            'login' => "Pengguna {$user->name} ({$user->email}) berhasil login ke sistem.",
            'logout' => "Pengguna {$user->name} ({$user->email}) berhasil logout.",
            'password_changed' => "Pengguna {$user->name} mengubah kata sandi akun.",
            default => "Aktivitas autentikasi {$action} oleh {$user->name}.",
        };

        return $this->log(
            action: $action,
            description: $desc,
            subject: $user,
            properties: [
                'email' => $user->email,
                'role' => $user->getRoleNames()->first() ?? 'user',
            ],
            actor: $user,
            request: $request
        );
    }

    /**
     * Menampilkan daftar riwayat audit log dengan filter dan batasan tenant.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listLogs(array $filters = [], int $perPage = 15, ?User $actor = null): LengthAwarePaginator
    {
        $query = ActivityLog::with(['user:id,name,email', 'organization:id,name']);

        // Isolasi tenant: Admin Organisasi hanya melihat log organisasinya
        if ($actor && ! $actor->isSuperAdmin() && $actor->organization_id) {
            $query->where('organization_id', $actor->organization_id);
        } elseif ($actor && $actor->isSuperAdmin() && ! empty($filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', strtolower($filters['action']));
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhere('action', 'like', $search)
                    ->orWhere('ip_address', 'like', $search);
            });
        }

        return $query->latest('created_at')->latest('id')->paginate($perPage);
    }
}

