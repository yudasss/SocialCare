<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Beneficiary extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'beneficiaries';

    /**
     * Atribut yang dapat diisi mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'user_id',
        'nik',
        'family_card_number',
        'full_name',
        'gender',
        'birth_date',
        'phone_number',
        'address',
        'rt_rw',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'occupation',
        'monthly_income',
        'dependents_count',
        'housing_status',
        'status',
        'assigned_to',
    ];

    /**
     * Casting atribut tipe data.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'birth_date' => 'date',
        'monthly_income' => 'decimal:2',
        'dependents_count' => 'integer',
    ];

    /**
     * Appends atribut kustom.
     *
     * @var list<string>
     */
    protected $appends = [
        'age',
    ];

    /**
     * Relasi ke akun pengguna portal (jika penerima memiliki akun login).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Petugas Sosial penanggung jawab (field worker).
     */
    public function assignedWorker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Relasi ke daftar anggota keluarga penerima bantuan.
     */
    public function families(): HasMany
    {
        return $this->hasMany(BeneficiaryFamily::class, 'beneficiary_id');
    }

    /**
     * Relasi ke daftar berkas dokumen pendukung (KTP, KK, SKTM, dsb).
     */
    public function documents(): HasMany
    {
        return $this->hasMany(BeneficiaryDocument::class, 'beneficiary_id');
    }

    /**
     * Relasi ke seluruh riwayat pengajuan permohonan bantuan sosial penerima ini.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(AssistanceApplication::class, 'beneficiary_id');
    }

    /**
     * Accessor umur penerima bantuan.
     */
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? Carbon::parse($this->birth_date)->age : null;
    }

    /**
     * Scope untuk penerima bantuan terverifikasi.
     */
    public function scopeVerified($query)
    {
        return $query->where('status', 'verified');
    }

    /**
     * Scope untuk penerima bantuan yang masih menunggu verifikasi.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope untuk menyaring penugasan per petugas sosial.
     */
    public function scopeAssignedTo($query, int $workerId)
    {
        return $query->where('assigned_to', $workerId);
    }
}

