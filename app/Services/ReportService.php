<?php

namespace App\Services;

use App\Models\AssistanceApplication;
use App\Models\AssistanceDistribution;
use App\Models\Donation;
use App\Models\DonationProgram;
use App\Models\Expense;
use App\Models\FundTransaction;
use App\Models\Organization;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService extends BaseService
{
    /**
     * Menyamarkan nama penerima bantuan / donatur demi privasi publik.
     * Contoh: "Budi Santoso" => "B*** S***".
     */
    public static function maskName(?string $name): string
    {
        $name = trim((string) $name);
        if (empty($name)) {
            return 'Penerima Bantuan';
        }

        $words = explode(' ', $name);
        $maskedWords = [];
        foreach ($words as $word) {
            $len = mb_strlen($word);
            if ($len <= 2) {
                $maskedWords[] = $word[0] . '*';
            } else {
                $maskedWords[] = mb_substr($word, 0, 1) . str_repeat('*', min(4, $len - 1));
            }
        }

        return implode(' ', $maskedWords);
    }

    /**
     * Mengambil data transparansi publik untuk program donasi tertentu.
     */
    public function getProgramTransparency(DonationProgram $program): array
    {
        $program->load(['organization:id,name,slug', 'category:id,name']);

        // Donasi terverifikasi
        $verifiedDonationsCount = Donation::where('donation_program_id', $program->id)
            ->where('status', 'verified')
            ->count();

        // Penerima manfaat yang telah dibantu lewat program ini
        $applicationsCount = AssistanceApplication::where('donation_program_id', $program->id)
            ->whereIn('status', ['distributed', 'completed'])
            ->count();

        // Penyaluran terbaru untuk program ini
        $distributions = AssistanceDistribution::whereHas('application', function ($q) use ($program) {
            $q->where('donation_program_id', $program->id);
        })
            ->where('status', 'completed')
            ->with(['application.beneficiary', 'items', 'funds'])
            ->latest('distribution_date')
            ->limit(10)
            ->get()
            ->map(function ($dist) {
                $beneficiaryName = $dist->application && $dist->application->beneficiary
                    ? self::maskName($dist->application->beneficiary->full_name)
                    : 'Penerima Bantuan';

                return [
                    'distribution_code' => $dist->distribution_code,
                    'distribution_date' => $dist->distribution_date?->format('Y-m-d'),
                    'channel' => $dist->channel,
                    'beneficiary_name' => $beneficiaryName,
                    'items_summary' => $dist->items->pluck('item_name')->join(', '),
                    'funds_amount' => (float) $dist->funds->sum('amount'),
                    'notes' => $dist->notes,
                ];
            });

        // Donatur terbaru
        $recentDonors = Donation::where('donation_program_id', $program->id)
            ->where('status', 'verified')
            ->with(['payment'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function ($don) {
                $displayName = $don->is_anonymous
                    ? 'Hamba Allah'
                    : self::maskName($don->donor_name);

                return [
                    'donor_name' => $displayName,
                    'type' => $don->type,
                    'amount' => $don->payment ? (float) $don->payment->nominal_amount : 0.00,
                    'donated_at' => $don->created_at?->format('Y-m-d H:i'),
                ];
            });

        return [
            'program' => [
                'id' => $program->id,
                'title' => $program->title,
                'slug' => $program->slug,
                'summary' => $program->summary,
                'organization_name' => $program->organization?->name,
                'target_amount' => (float) $program->target_amount,
                'collected_amount' => (float) $program->collected_amount,
                'progress_percentage' => (float) $program->progress_percentage,
                'status' => $program->status,
                'featured_image_url' => $program->featured_image_url,
                'start_date' => $program->start_date?->format('Y-m-d'),
                'end_date' => $program->end_date?->format('Y-m-d'),
            ],
            'statistics' => [
                'verified_donations_count' => $verifiedDonationsCount,
                'beneficiaries_served_count' => $applicationsCount,
            ],
            'recent_distributions' => $distributions,
            'recent_donors' => $recentDonors,
        ];
    }

    /**
     * Mengambil ringkasan transparansi publik seluruh aktivitas organisasi.
     */
    public function getOrganizationTransparency(Organization $organization): array
    {
        $orgId = $organization->id;

        $programsCount = DonationProgram::where('organization_id', $orgId)->count();
        $activeProgramsCount = DonationProgram::where('organization_id', $orgId)->where('status', 'active')->count();

        $verifiedMoneyCollected = (float) Donation::where('donations.organization_id', $orgId)
            ->where('donations.type', 'money')
            ->where('donations.status', 'verified')
            ->join('donation_payments', 'donations.id', '=', 'donation_payments.donation_id')
            ->sum('donation_payments.nominal_amount');

        $verifiedGoodsCount = Donation::where('organization_id', $orgId)
            ->where('type', 'goods')
            ->where('status', 'verified')
            ->count();

        $beneficiariesServed = AssistanceApplication::where('organization_id', $orgId)
            ->whereIn('status', ['distributed', 'completed'])
            ->distinct('beneficiary_id')
            ->count('beneficiary_id');

        $totalFundsDisbursed = (float) AssistanceDistribution::where('assistance_distributions.organization_id', $orgId)
            ->where('assistance_distributions.status', 'completed')
            ->join('distribution_funds', 'assistance_distributions.id', '=', 'distribution_funds.assistance_distribution_id')
            ->sum('distribution_funds.amount');

        $totalApprovedExpenses = (float) Expense::where('organization_id', $orgId)
            ->where('status', 'approved')
            ->sum('amount');

        $activePrograms = DonationProgram::where('organization_id', $orgId)
            ->where('status', 'active')
            ->where('is_published', true)
            ->limit(6)
            ->get()
            ->map(function ($prog) {
                return [
                    'id' => $prog->id,
                    'title' => $prog->title,
                    'slug' => $prog->slug,
                    'target_amount' => (float) $prog->target_amount,
                    'collected_amount' => (float) $prog->collected_amount,
                    'progress_percentage' => (float) $prog->progress_percentage,
                    'featured_image_url' => $prog->featured_image_url,
                ];
            });

        return [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'email' => $organization->email,
                'phone_number' => $organization->phone_number,
                'address' => $organization->address,
                'city' => $organization->city,
                'logo_url' => $organization->logo_url,
            ],
            'statistics' => [
                'total_programs' => $programsCount,
                'active_programs' => $activeProgramsCount,
                'verified_money_collected' => $verifiedMoneyCollected,
                'verified_goods_count' => $verifiedGoodsCount,
                'beneficiaries_served' => $beneficiariesServed,
                'total_funds_disbursed' => $totalFundsDisbursed,
                'total_approved_expenses' => $totalApprovedExpenses,
            ],
            'active_programs' => $activePrograms,
        ];
    }

    /**
     * Mengambil laporan arus kas (Cash Flow Report) untuk admin.
     */
    public function getCashFlowReport(int $orgId, array $filters = []): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $programId = $filters['donation_program_id'] ?? null;

        // Saldo awal sebelum tanggal date_from
        $openingBalance = 0.00;
        if ($dateFrom) {
            $lastTxnBefore = FundTransaction::where('organization_id', $orgId)
                ->where('transaction_date', '<', $dateFrom . ' 00:00:00')
                ->latest('id')
                ->first();

            $openingBalance = $lastTxnBefore ? (float) $lastTxnBefore->balance_after : 0.00;
        }

        $query = FundTransaction::with(['program:id,title,slug', 'creator:id,name'])
            ->where('organization_id', $orgId);

        if ($dateFrom) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }
        if ($programId) {
            $query->where('donation_program_id', (int) $programId);
        }

        $transactions = $query->orderBy('transaction_date')->orderBy('id')->get();

        $totalCredit = (float) $transactions->whereIn('type', ['credit_donation', 'reversal'])->sum('amount');
        $totalDebit = (float) $transactions->whereIn('type', ['debit_expense', 'debit_distribution'])->sum('amount');
        $netChange = $totalCredit - $totalDebit;

        $latestTx = $transactions->last();
        $closingBalance = $latestTx ? (float) $latestTx->balance_after : ($openingBalance + $netChange);

        return [
            'period' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'summary' => [
                'opening_balance' => $openingBalance,
                'total_credit' => $totalCredit,
                'total_debit' => $totalDebit,
                'net_change' => $netChange,
                'closing_balance' => $closingBalance,
                'transaction_count' => $transactions->count(),
            ],
            'transactions' => $transactions->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'transaction_code' => $tx->transaction_code,
                    'transaction_date' => $tx->transaction_date?->format('Y-m-d H:i:s'),
                    'type' => $tx->type,
                    'amount' => (float) $tx->amount,
                    'balance_after' => (float) $tx->balance_after,
                    'description' => $tx->description,
                    'program_title' => $tx->program?->title,
                    'created_by' => $tx->creator?->name,
                ];
            }),
        ];
    }

    /**
     * Mengambil laporan donasi masuk (uang & barang) untuk admin.
     */
    public function getDonationReport(int $orgId, array $filters = []): array
    {
        $query = Donation::with(['program:id,title,slug', 'payment', 'items'])
            ->where('organization_id', $orgId);

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', (int) $filters['donation_program_id']);
        }

        $donations = $query->latest('id')->get();

        $totalMoney = 0.00;
        $totalGoodsCount = 0;
        foreach ($donations as $don) {
            if ($don->status === 'verified') {
                if ($don->type === 'money' && $don->payment) {
                    $totalMoney += (float) $don->payment->nominal_amount;
                } elseif ($don->type === 'goods') {
                    $totalGoodsCount++;
                }
            }
        }

        $uniqueDonorsCount = $donations->pluck('donor_email')->filter()->unique()->count();

        return [
            'summary' => [
                'total_donations' => $donations->count(),
                'verified_money_total' => $totalMoney,
                'verified_goods_total' => $totalGoodsCount,
                'unique_donors_count' => $uniqueDonorsCount,
            ],
            'donations' => $donations->map(function ($d) {
                return [
                    'id' => $d->id,
                    'donation_code' => $d->donation_code,
                    'created_at' => $d->created_at?->format('Y-m-d H:i:s'),
                    'type' => $d->type,
                    'status' => $d->status,
                    'donor_name' => $d->is_anonymous ? "{$d->donor_name} (Anonim)" : $d->donor_name,
                    'donor_email' => $d->donor_email,
                    'program_title' => $d->program?->title,
                    'amount' => $d->payment ? (float) $d->payment->nominal_amount : null,
                    'items_count' => $d->items->count(),
                ];
            }),
        ];
    }

    /**
     * Mengambil laporan distribusi bantuan sosial untuk admin.
     */
    public function getDistributionReport(int $orgId, array $filters = []): array
    {
        $query = AssistanceDistribution::with([
            'application.beneficiary',
            'application.assistanceType',
            'officer:id,name',
            'items',
            'funds',
        ])->where('organization_id', $orgId);

        if (! empty($filters['date_from'])) {
            $query->whereDate('distribution_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('distribution_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['channel'])) {
            $query->where('channel', $filters['channel']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['assistance_type_id'])) {
            $typeId = (int) $filters['assistance_type_id'];
            $query->whereHas('application', function ($q) use ($typeId) {
                $q->where('assistance_type_id', $typeId);
            });
        }

        $distributions = $query->latest('distribution_date')->latest('id')->get();

        $totalFundsDisbursed = 0.00;
        $totalItemsCount = 0;
        $beneficiaries = [];

        foreach ($distributions as $dist) {
            $totalFundsDisbursed += (float) $dist->funds->sum('amount');
            $totalItemsCount += (float) $dist->items->sum('quantity');
            if ($dist->application && $dist->application->beneficiary_id) {
                $beneficiaries[$dist->application->beneficiary_id] = true;
            }
        }

        $channelBreakdown = $distributions->groupBy('channel')->map->count();

        return [
            'summary' => [
                'total_distributions' => $distributions->count(),
                'total_funds_disbursed' => $totalFundsDisbursed,
                'total_items_count' => $totalItemsCount,
                'beneficiaries_served_count' => count($beneficiaries),
                'channel_breakdown' => $channelBreakdown,
            ],
            'distributions' => $distributions->map(function ($dist) {
                return [
                    'id' => $dist->id,
                    'distribution_code' => $dist->distribution_code,
                    'distribution_date' => $dist->distribution_date?->format('Y-m-d'),
                    'channel' => $dist->channel,
                    'status' => $dist->status,
                    'beneficiary_name' => $dist->application?->beneficiary?->full_name,
                    'beneficiary_nik' => $dist->application?->beneficiary?->nik,
                    'assistance_type' => $dist->application?->assistanceType?->name,
                    'officer_name' => $dist->officer?->name,
                    'items_count' => $dist->items->count(),
                    'funds_amount' => (float) $dist->funds->sum('amount'),
                ];
            }),
        ];
    }

    /**
     * Mengambil laporan pengeluaran (Expenses Report) untuk admin.
     */
    public function getExpenseReport(int $orgId, array $filters = []): array
    {
        $query = Expense::with(['category', 'program:id,title,slug', 'creator:id,name'])
            ->where('organization_id', $orgId);

        if (! empty($filters['date_from'])) {
            $query->whereDate('expense_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('expense_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['expense_category_id'])) {
            $query->where('expense_category_id', (int) $filters['expense_category_id']);
        }
        if (! empty($filters['donation_program_id'])) {
            $query->where('donation_program_id', (int) $filters['donation_program_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $expenses = $query->latest('expense_date')->latest('id')->get();

        $totalAmount = (float) $expenses->sum('amount');
        $approvedAmount = (float) $expenses->where('status', 'approved')->sum('amount');

        $categoryBreakdown = $expenses->groupBy('category.name')
            ->map(function ($group) {
                return (float) $group->sum('amount');
            });

        return [
            'summary' => [
                'total_expense_amount' => $totalAmount,
                'approved_expense_amount' => $approvedAmount,
                'expense_count' => $expenses->count(),
                'category_breakdown' => $categoryBreakdown,
            ],
            'expenses' => $expenses->map(function ($exp) {
                return [
                    'id' => $exp->id,
                    'expense_code' => $exp->expense_code,
                    'expense_date' => $exp->expense_date?->format('Y-m-d'),
                    'category_name' => $exp->category?->name,
                    'program_title' => $exp->program?->title,
                    'paid_to' => $exp->paid_to,
                    'description' => $exp->description,
                    'amount' => (float) $exp->amount,
                    'status' => $exp->status,
                    'created_by' => $exp->creator?->name,
                ];
            }),
        ];
    }

    /**
     * Ekspor Laporan Arus Kas ke format CSV.
     */
    public function exportCashFlowCsv(int $orgId, array $filters = []): StreamedResponse
    {
        $report = $this->getCashFlowReport($orgId, $filters);
        $filename = 'cash_flow_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // UTF-8 BOM untuk Excel

            // Header info
            fputcsv($out, ['LAPORAN ARUS KAS ORGANISASI']);
            fputcsv($out, ['Saldo Awal', number_format($report['summary']['opening_balance'], 2, ',', '.')]);
            fputcsv($out, ['Total Kas Masuk (Kredit)', number_format($report['summary']['total_credit'], 2, ',', '.')]);
            fputcsv($out, ['Total Kas Keluar (Debit)', number_format($report['summary']['total_debit'], 2, ',', '.')]);
            fputcsv($out, ['Perubahan Bersih', number_format($report['summary']['net_change'], 2, ',', '.')]);
            fputcsv($out, ['Saldo Akhir', number_format($report['summary']['closing_balance'], 2, ',', '.')]);
            fputcsv($out, []); // Baris kosong

            // Kolom tabel
            fputcsv($out, ['Tanggal', 'Kode Transaksi', 'Tipe Mutasi', 'Program', 'Keterangan', 'Jumlah (Rp)', 'Saldo Berjalan (Rp)', 'Dicatat Oleh']);

            foreach ($report['transactions'] as $tx) {
                fputcsv($out, [
                    $tx['transaction_date'],
                    $tx['transaction_code'],
                    $tx['type'],
                    $tx['program_title'] ?? '-',
                    $tx['description'],
                    $tx['amount'],
                    $tx['balance_after'],
                    $tx['created_by'] ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor Laporan Donasi Masuk ke format CSV.
     */
    public function exportDonationsCsv(int $orgId, array $filters = []): StreamedResponse
    {
        $report = $this->getDonationReport($orgId, $filters);
        $filename = 'donations_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN TRANSAKSI DONASI']);
            fputcsv($out, ['Total Donasi Masuk', $report['summary']['total_donations']]);
            fputcsv($out, ['Total Uang Terverifikasi', number_format($report['summary']['verified_money_total'], 2, ',', '.')]);
            fputcsv($out, ['Total Donasi Barang Terverifikasi', $report['summary']['verified_goods_total']]);
            fputcsv($out, ['Jumlah Donatur Unik', $report['summary']['unique_donors_count']]);
            fputcsv($out, []);

            fputcsv($out, ['Kode Donasi', 'Tanggal', 'Nama Donatur', 'Email', 'Tipe', 'Program', 'Nominal (Rp)', 'Jumlah Item', 'Status']);

            foreach ($report['donations'] as $don) {
                fputcsv($out, [
                    $don['donation_code'],
                    $don['created_at'],
                    $don['donor_name'],
                    $don['donor_email'] ?? '-',
                    $don['type'],
                    $don['program_title'] ?? '-',
                    $don['amount'] !== null ? $don['amount'] : '-',
                    $don['items_count'],
                    $don['status'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor Laporan Distribusi Bantuan ke format CSV.
     */
    public function exportDistributionsCsv(int $orgId, array $filters = []): StreamedResponse
    {
        $report = $this->getDistributionReport($orgId, $filters);
        $filename = 'distributions_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN PENYALURAN BANTUAN SOSIAL']);
            fputcsv($out, ['Total Penyaluran', $report['summary']['total_distributions']]);
            fputcsv($out, ['Total Dana Disalurkan', number_format($report['summary']['total_funds_disbursed'], 2, ',', '.')]);
            fputcsv($out, ['Total Barang Disalurkan', $report['summary']['total_items_count']]);
            fputcsv($out, ['Penerima Manfaat Terlayani', $report['summary']['beneficiaries_served_count']]);
            fputcsv($out, []);

            fputcsv($out, ['Kode Penyaluran', 'Tanggal', 'Penerima Bantuan', 'NIK', 'Jenis Bantuan', 'Kanal', 'Petugas', 'Nominal Dana (Rp)', 'Status']);

            foreach ($report['distributions'] as $dist) {
                fputcsv($out, [
                    $dist['distribution_code'],
                    $dist['distribution_date'],
                    $dist['beneficiary_name'] ?? '-',
                    $dist['beneficiary_nik'] ?? '-',
                    $dist['assistance_type'] ?? '-',
                    $dist['channel'],
                    $dist['officer_name'] ?? '-',
                    $dist['funds_amount'],
                    $dist['status'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor Laporan Pengeluaran ke format CSV.
     */
    public function exportExpensesCsv(int $orgId, array $filters = []): StreamedResponse
    {
        $report = $this->getExpenseReport($orgId, $filters);
        $filename = 'expenses_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN PENGELUARAN ORGANISASI']);
            fputcsv($out, ['Total Pengeluaran', number_format($report['summary']['total_expense_amount'], 2, ',', '.')]);
            fputcsv($out, ['Total Pengeluaran Disetujui', number_format($report['summary']['approved_expense_amount'], 2, ',', '.')]);
            fputcsv($out, ['Jumlah Transaksi Pengeluaran', $report['summary']['expense_count']]);
            fputcsv($out, []);

            fputcsv($out, ['Kode Pengeluaran', 'Tanggal', 'Kategori', 'Program', 'Dibayarkan Kepada', 'Keterangan', 'Nominal (Rp)', 'Status', 'Dicatat Oleh']);

            foreach ($report['expenses'] as $exp) {
                fputcsv($out, [
                    $exp['expense_code'],
                    $exp['expense_date'],
                    $exp['category_name'] ?? '-',
                    $exp['program_title'] ?? '-',
                    $exp['paid_to'],
                    $exp['description'],
                    $exp['amount'],
                    $exp['status'],
                    $exp['created_by'] ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

