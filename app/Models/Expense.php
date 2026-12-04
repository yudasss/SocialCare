<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Expense extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    /**
     * Nama tabel database.
     *
     * @var string
     */
    protected $table = 'expenses';

    /**
     * Atribut yang dapat diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'donation_program_id',
        'expense_category_id',
        'created_by',
        'approved_by',
        'expense_code',
        'amount',
        'expense_date',
        'paid_to',
        'description',
        'receipt_file_path',
        'status',
        'approved_at',
        'rejection_reason',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * Virtual attributes append.
     *
     * @var list<string>
     */
    protected $appends = [
        'receipt_file_url',
    ];

    /**
     * Relasi ke kategori pengeluaran.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /**
     * Relasi ke program donasi terkait (jika pengeluaran terkait program).
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(DonationProgram::class, 'donation_program_id');
    }

    /**
     * Relasi ke staf / pembuat catatan pengeluaran.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke pejabat / approver yang menyetujui pengeluaran (Maker-Checker).
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Relasi ke entri transaksi buku besar (FundTransaction).
     */
    public function transaction(): HasOne
    {
        return $this->hasOne(FundTransaction::class, 'reference_id')
            ->where('reference_type', 'Expense');
    }

    /**
     * Accessor URL berkas bukti nota / kwitansi.
     */
    public function getReceiptFileUrlAttribute(): ?string
    {
        if (! $this->receipt_file_path) {
            return null;
        }

        return Storage::disk('public')->url($this->receipt_file_path);
    }
}

