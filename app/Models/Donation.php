<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donation extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'donations';

    /**
     * Atribut yang dapat diisi mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'donation_program_id',
        'user_id',
        'donation_code',
        'type',
        'delivery_method',
        'courier_name',
        'tracking_number',
        'donor_name',
        'donor_email',
        'donor_phone',
        'is_anonymous',
        'status',
        'donor_notes',
        'verified_by',
        'verified_at',
        'received_at',
    ];

    /**
     * Casting tipe atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_anonymous' => 'boolean',
        'verified_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    /**
     * Relasi ke program donasi terkait.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(DonationProgram::class, 'donation_program_id');
    }

    /**
     * Alias relasi ke program donasi terkait.
     */
    public function donationProgram(): BelongsTo
    {
        return $this->program();
    }

    /**
     * Relasi ke user terdaftar yang menjadi donatur (jika bukan donatur anonim/tamu).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke staf/petugas yang memverifikasi transaksi.
     */
    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Relasi ke rincian pembayaran donasi uang.
     */
    public function payment(): HasOne
    {
        return $this->hasOne(DonationPayment::class, 'donation_id');
    }

    /**
     * Relasi ke daftar rincian barang donasi.
     */
    public function items(): HasMany
    {
        return $this->hasMany(DonationItem::class, 'donation_id');
    }

    /**
     * Scope untuk menyaring donasi terverifikasi.
     */
    public function scopeVerified($query)
    {
        return $query->where('status', 'verified');
    }

    /**
     * Scope untuk menyaring donasi berstatus pending.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope untuk donasi berjenis uang.
     */
    public function scopeMoney($query)
    {
        return $query->where('type', 'money');
    }

    /**
     * Scope untuk donasi berjenis barang.
     */
    public function scopeGoods($query)
    {
        return $query->where('type', 'goods');
    }
}

