<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\DonationPayment;
use App\Models\FundTransaction;
use App\Models\PaymentReconciliation;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinancialReconciliationService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Melakukan kalkulasi pencocokan (preview) rekonsiliasi antara transaksi payment gateway dan buku besar kas yayasan.
     *
     * @return array<string, mixed>
     */
    public function previewReconciliation(int $organizationId, string $periodStart, string $periodEnd): array
    {
        $start = Carbon::parse($periodStart)->startOfDay();
        $end = Carbon::parse($periodEnd)->endOfDay();

        // 1. Ambil seluruh transaksi donasi via Payment Gateway yang berstatus paid pada periode tersebut
        $gatewayPayments = DonationPayment::whereHas('donation', function ($q) use ($organizationId) {
            $q->where('organization_id', $organizationId);
        })
            ->where('payment_status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->with(['donation.program:id,title', 'donation.user:id,name'])
            ->get();

        $totalGatewayTransactions = $gatewayPayments->count();
        $totalGatewayAmount = (float) $gatewayPayments->sum('nominal_amount');
        $totalGatewayFee = (float) $gatewayPayments->sum(function ($p) {
            $payload = $p->gateway_payload;
            return is_array($payload) && isset($payload['fee']) ? (float) $payload['fee'] : 0.00;
        });
        $netSettlementAmount = $totalGatewayAmount - $totalGatewayFee;

        // 2. Ambil seluruh mutasi kas kredit (credit_donation) pada buku besar kas (FundTransaction)
        $ledgerTransactions = FundTransaction::where('organization_id', $organizationId)
            ->where('type', 'credit_donation')
            ->whereBetween('transaction_date', [$start, $end])
            ->get();

        $totalLedgerAmount = (float) $ledgerTransactions->sum('amount');
        $discrepancyAmount = round(abs($totalGatewayAmount - $totalLedgerAmount), 2);
        $status = $discrepancyAmount == 0.00 ? 'matched' : 'discrepancy_found';

        return [
            'organization_id' => $organizationId,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'total_gateway_transactions' => $totalGatewayTransactions,
            'total_gateway_amount' => $totalGatewayAmount,
            'total_ledger_amount' => $totalLedgerAmount,
            'total_gateway_fee' => $totalGatewayFee,
            'net_settlement_amount' => $netSettlementAmount,
            'discrepancy_amount' => $discrepancyAmount,
            'status' => $status,
            'gateway_payments' => $gatewayPayments,
            'ledger_transactions' => $ledgerTransactions,
        ];
    }

    /**
     * Menyimpan dan memfinalisasi berita acara rekonsiliasi keuangan resmi oleh Bendahara.
     */
    public function commitReconciliation(
        int $organizationId,
        string $periodStart,
        string $periodEnd,
        User $actor,
        ?string $notes = null
    ): PaymentReconciliation {
        $preview = $this->previewReconciliation($organizationId, $periodStart, $periodEnd);

        $yearMonth = Carbon::now()->format('Ym');
        $randomSeq = strtoupper(Str::random(5));
        $reconciliationCode = "REC-{$yearMonth}-{$randomSeq}";

        return DB::transaction(function () use ($preview, $actor, $reconciliationCode, $notes) {
            $record = PaymentReconciliation::create([
                'reconciliation_code' => $reconciliationCode,
                'organization_id' => $preview['organization_id'],
                'reconciled_by' => $actor->id,
                'period_start' => $preview['period_start'],
                'period_end' => $preview['period_end'],
                'total_gateway_transactions' => $preview['total_gateway_transactions'],
                'total_gateway_amount' => $preview['total_gateway_amount'],
                'total_ledger_amount' => $preview['total_ledger_amount'],
                'total_gateway_fee' => $preview['total_gateway_fee'],
                'net_settlement_amount' => $preview['net_settlement_amount'],
                'discrepancy_amount' => $preview['discrepancy_amount'],
                'status' => $preview['status'],
                'notes' => $notes,
            ]);

            $this->auditLogService->log(
                'reconcile',
                "Finalisasi Berita Acara Rekonsiliasi Keuangan [{$reconciliationCode}] periode {$preview['period_start']} s/d {$preview['period_end']}. Status: {$preview['status']}",
                $record,
                [
                    'gateway_amount' => $preview['total_gateway_amount'],
                    'ledger_amount' => $preview['total_ledger_amount'],
                    'discrepancy' => $preview['discrepancy_amount'],
                ],
                $actor
            );

            return $record;
        });
    }

    /**
     * Mengambil riwayat rekonsiliasi keuangan.
     */
    public function getHistory(int $organizationId, int $perPage = 10): LengthAwarePaginator
    {
        return PaymentReconciliation::with(['reconciler:id,name,email', 'organization:id,name'])
            ->where('organization_id', $organizationId)
            ->latest('id')
            ->paginate($perPage);
    }
}
