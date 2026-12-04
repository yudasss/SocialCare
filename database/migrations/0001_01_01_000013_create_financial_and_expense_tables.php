<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Alokasi Dana Program
        Schema::create('fund_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('donation_program_id')->constrained('donation_programs')->cascadeOnDelete();
            $table->string('allocation_code', 40)->unique();
            $table->decimal('allocated_amount', 15, 2);
            $table->date('allocation_date');
            $table->string('purpose');
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'donation_program_id']);
        });

        // 2. Kategori Pengeluaran Operasional / Penyaluran
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
        });

        // 3. Catatan Pengeluaran (Expenses)
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('donation_program_id')->nullable()->constrained('donation_programs')->nullOnDelete();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('expense_code', 40)->unique();
            $table->decimal('amount', 15, 2);
            $table->date('expense_date');
            $table->string('paid_to');
            $table->text('description');
            $table->string('receipt_file_path')->nullable();
            $table->string('status', 25)->default('approved')->comment('pending, approved, rejected');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'expense_date']);
        });

        // 4. Buku Besar Transaksi Dana (Fund Transactions / Ledger)
        Schema::create('fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('donation_program_id')->nullable()->constrained('donation_programs')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('transaction_code', 40)->unique();
            $table->enum('type', ['credit_donation', 'debit_distribution', 'debit_expense', 'reversal'])->comment('Credit = Dana Masuk, Debit = Dana Keluar');
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2)->comment('Saldo kumulatif setelah transaksi dicatat');
            $table->string('reference_type', 100)->nullable()->comment('Model class referensi: DonationPayment, Expense, AssistanceDistribution');
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description');
            $table->timestamp('transaction_date');
            $table->timestamps();

            $table->index(['organization_id', 'transaction_date']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fund_transactions');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('fund_allocations');
    }
};

