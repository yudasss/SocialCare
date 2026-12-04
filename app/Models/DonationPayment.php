<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DonationPayment extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'donation_payments';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'donation_id',
        'payment_method',
        'payment_gateway',
        'gateway_reference',
        'nominal_amount',
        'unique_code',
        'total_amount',
        'payment_status',
        'payment_proof_path',
        'paid_at',
        'expired_at',
        'gateway_payload',
    ];

    /**
     * Casting tipe atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'nominal_amount' => 'decimal:2',
        'unique_code' => 'integer',
        'total_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'gateway_payload' => 'array',
    ];

    /**
     * Appends untuk accessor.
     *
     * @var list<string>
     */
    protected $appends = [
        'payment_proof_url',
    ];

    /**
     * Relasi ke transaksi donasi induk.
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }

    /**
     * Accessor untuk URL berkas bukti transfer pembayaran.
     */
    public function getPaymentProofUrlAttribute(): ?string
    {
        if (! $this->payment_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->payment_proof_path);
    }

    /**
     * Scope untuk pembayaran lunas/sukses.
     */
    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }
}

