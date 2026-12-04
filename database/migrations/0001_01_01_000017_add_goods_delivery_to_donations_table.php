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
        Schema::table('donations', function (Blueprint $table) {
            $table->string('delivery_method', 30)->nullable()->after('type')->comment('dropoff, courier');
            $table->string('courier_name', 50)->nullable()->after('delivery_method');
            $table->string('tracking_number', 100)->nullable()->after('courier_name');
            $table->timestamp('received_at')->nullable()->after('verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropColumn(['delivery_method', 'courier_name', 'tracking_number', 'received_at']);
        });
    }
};

