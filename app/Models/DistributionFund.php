<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributionFund extends Model
{
    use HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'distribution_funds';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'assistance_distribution_id',
        'fund_transaction_id',
        'amount',
        'payment_method',
        'disbursement_reference',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
    ];

    /**
     * Relasi ke transaksi penyaluran induk.
     */
    public function distribution(): BelongsTo
    {
        return $this->belongsTo(AssistanceDistribution::class, 'assistance_distribution_id');
    }
}

