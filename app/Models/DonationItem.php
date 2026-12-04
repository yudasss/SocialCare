<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationItem extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'donation_items';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'donation_id',
        'item_category_id',
        'item_name',
        'quantity',
        'unit',
        'estimated_value',
        'condition',
        'storage_location',
        'distributed_quantity',
        'status',
        'notes',
    ];

    /**
     * Casting tipe atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'decimal:2',
        'estimated_value' => 'decimal:2',
        'distributed_quantity' => 'decimal:2',
    ];

    /**
     * Appends untuk atribut dinamis.
     *
     * @var list<string>
     */
    protected $appends = [
        'remaining_quantity',
    ];

    /**
     * Relasi ke transaksi donasi induk.
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }

    /**
     * Relasi ke kategori barang.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    /**
     * Accessor untuk sisa kuantitas barang yang belum disalurkan.
     */
    public function getRemainingQuantityAttribute(): float
    {
        return (float) max(0, (float) $this->quantity - (float) $this->distributed_quantity);
    }
}

