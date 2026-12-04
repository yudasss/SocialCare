<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributionItem extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'distribution_items';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'assistance_distribution_id',
        'donation_item_id',
        'item_name',
        'quantity',
        'unit',
        'notes',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'decimal:2',
    ];

    /**
     * Relasi ke transaksi penyaluran induk.
     */
    public function distribution(): BelongsTo
    {
        return $this->belongsTo(AssistanceDistribution::class, 'assistance_distribution_id');
    }

    /**
     * Relasi ke item barang donasi (jika dialokasikan dari stok donasi barang).
     */
    public function donationItem(): BelongsTo
    {
        return $this->belongsTo(DonationItem::class, 'donation_item_id');
    }
}

