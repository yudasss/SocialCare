<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class AssistanceDistribution extends Model
{
    use BelongsToOrganization, HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'assistance_distributions';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'assistance_application_id',
        'officer_id',
        'distribution_code',
        'distribution_date',
        'channel',
        'status',
        'handover_proof_path',
        'recipient_signature_path',
        'notes',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'distribution_date' => 'date',
    ];

    /**
     * Tambahan atribut virtual URL berkas.
     *
     * @var list<string>
     */
    protected $appends = [
        'handover_proof_url',
        'recipient_signature_url',
    ];

    /**
     * Relasi ke pengajuan bantuan sosial (AssistanceApplication).
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AssistanceApplication::class, 'assistance_application_id');
    }

    /**
     * Relasi ke petugas sosial yang menyalurkan bantuan.
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    /**
     * Relasi ke daftar item barang donasi yang disalurkan.
     */
    public function items(): HasMany
    {
        return $this->hasMany(DistributionItem::class, 'assistance_distribution_id');
    }

    /**
     * Relasi ke daftar dana bantuan yang disalurkan.
     */
    public function funds(): HasMany
    {
        return $this->hasMany(DistributionFund::class, 'assistance_distribution_id');
    }

    /**
     * Accessor URL publik foto serah terima bantuan.
     */
    public function getHandoverProofUrlAttribute(): ?string
    {
        if (! $this->handover_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->handover_proof_path);
    }

    /**
     * Accessor URL publik foto tanda tangan / BAST penerima bantuan.
     */
    public function getRecipientSignatureUrlAttribute(): ?string
    {
        if (! $this->recipient_signature_path) {
            return null;
        }

        return Storage::disk('public')->url($this->recipient_signature_path);
    }

    /**
     * Scope penyaringan berdasarkan status penyaluran.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope penyaringan berdasarkan kanal penyaluran.
     */
    public function scopeChannel($query, string $channel)
    {
        return $query->where('channel', $channel);
    }
}

