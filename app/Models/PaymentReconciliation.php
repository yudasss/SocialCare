<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReconciliation extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $table = 'payment_reconciliations';

    protected $fillable = [
        'reconciliation_code',
        'organization_id',
        'reconciled_by',
        'period_start',
        'period_end',
        'total_gateway_transactions',
        'total_gateway_amount',
        'total_ledger_amount',
        'total_gateway_fee',
        'net_settlement_amount',
        'discrepancy_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_gateway_transactions' => 'integer',
        'total_gateway_amount' => 'decimal:2',
        'total_ledger_amount' => 'decimal:2',
        'total_gateway_fee' => 'decimal:2',
        'net_settlement_amount' => 'decimal:2',
        'discrepancy_amount' => 'decimal:2',
    ];

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}

