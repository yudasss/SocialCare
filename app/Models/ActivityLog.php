<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'activity_logs';

    /**
     * Tabel ini hanya memiliki created_at tanpa updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'ip_address',
        'user_agent',
        'properties',
        'created_at',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Perlindungan Immutabilitas: Audit Trail bersifat APPEND-ONLY di level aplikasi.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new \App\Exceptions\BusinessException('Catatan audit log bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new \App\Exceptions\BusinessException('Catatan audit log bersifat append-only dan tidak boleh dihapus.');
        });
    }

    /**
     * Relasi ke organisasi terkait.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Relasi ke aktor/pengguna yang melakukan aksi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi polimorfik ke objek subjek (Donation, AssistanceApplication, Expense, dll).
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}

