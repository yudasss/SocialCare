<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundTransaction extends Model
{
    use BelongsToOrganization, HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'fund_transactions';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'donation_program_id',
        'created_by',
        'transaction_code',
        'type',
        'amount',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'transaction_date',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'transaction_date' => 'datetime',
    ];

    /**
     * Relasi ke program donasi terkait (jika ada).
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(DonationProgram::class, 'donation_program_id');
    }

    /**
     * Relasi ke pembuat catatan transaksi keuangan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

