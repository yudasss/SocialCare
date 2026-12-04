<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Complaint extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $table = 'complaints';

    protected $fillable = [
        'ticket_code',
        'organization_id',
        'user_id',
        'reporter_name',
        'reporter_email',
        'reporter_phone',
        'category',
        'subject',
        'description',
        'attachment_path',
        'priority',
        'status',
        'handled_by',
        'resolution_notes',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    protected $appends = [
        'attachment_url',
        'category_label',
        'status_label',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        if (! $this->attachment_path) {
            return null;
        }

        if (str_starts_with($this->attachment_path, 'http://') || str_starts_with($this->attachment_path, 'https://')) {
            return $this->attachment_path;
        }

        return Storage::disk('public')->url($this->attachment_path);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'donation_issue' => 'Kendala Donasi & Pembayaran',
            'distribution_fraud' => 'Dugaan Penyelewengan Bantuan',
            'service_quality' => 'Kualitas Pelayanan Petugas',
            'transparency' => 'Permintaan Transparansi / Audit',
            'technical' => 'Kendala Teknis Website',
            default => 'Lainnya',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'submitted' => 'Menunggu Tindak Lanjut',
            'in_investigation' => 'Sedang Diinvestigasi',
            'resolved' => 'Selesai Ditindaklanjuti',
            'rejected' => 'Ditolak / Tidak Valid',
            default => ucfirst($this->status),
        };
    }
}

