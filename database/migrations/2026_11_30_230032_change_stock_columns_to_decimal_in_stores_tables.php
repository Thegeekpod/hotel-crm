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
        Schema::table('store_items', function (Blueprint $table) {
            $table->decimal('current_stock', 10, 3)->default(0.000)->change();
            $table->decimal('min_threshold', 10, 3)->default(10.000)->change();
        });

        Schema::table('store_movements', function (Blueprint $table) {
            $table->decimal('quantity', 10, 3)->change();
            $table->decimal('stock_before', 10, 3)->nullable()->change();
            $table->decimal('stock_after', 10, 3)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_movements', function (Blueprint $table) {
            $table->integer('quantity')->change();
            $table->integer('stock_before')->nullable()->change();
            $table->integer('stock_after')->nullable()->change();
        });

        Schema::table('store_items', function (Blueprint $table) {
            $table->integer('current_stock')->default(0)->change();
            $table->integer('min_threshold')->default(10)->change();
        });
    }
};
