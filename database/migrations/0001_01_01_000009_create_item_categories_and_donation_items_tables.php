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
        // 1. Kategori Barang Donasi (Pakaian, Sembako, Obat, Alat Medis, Perlengkapan Sekolah)
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'slug']);
        });

        // 2. Rincian Barang Donasi Masuk
        Schema::create('donation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained('donations')->cascadeOnDelete();
            $table->foreignId('item_category_id')->constrained('item_categories')->restrictOnDelete();
            $table->string('item_name');
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 30)->comment('kg, pcs, dus, paket, karung, liter');
            $table->decimal('estimated_value', 15, 2)->default(0.00)->comment('Estimasi nilai uang barang');
            $table->enum('condition', ['new', 'like_new', 'good', 'fair'])->default('good');
            $table->string('storage_location')->nullable()->comment('Gudang Utama, Rak A, dst.');
            $table->decimal('distributed_quantity', 10, 2)->default(0.00);
            $table->string('status', 25)->default('received')->comment('received, in_storage, distributed, disposed');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['donation_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donation_items');
        Schema::dropIfExists('item_categories');
    }
};

