<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundAllocation extends Model
{
    use BelongsToOrganization, HasFactory;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'fund_allocations';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'donation_program_id',
        'allocation_code',
        'allocated_amount',
        'allocation_date',
        'purpose',
        'approved_by',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'allocated_amount' => 'decimal:2',
        'allocation_date' => 'date',
    ];

    /**
     * Relasi ke program donasi sumber dana alokasi.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(DonationProgram::class, 'donation_program_id');
    }

    /**
     * Relasi ke pengguna/staf yang menyetujui alokasi dana.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

