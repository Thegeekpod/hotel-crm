<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('pos_orders', 'universal_discount_type')) {
                $table->string('universal_discount_type')->nullable()->after('discount_amount');
                $table->decimal('universal_discount_value', 10, 2)->default(0.00)->after('universal_discount_type');
                $table->decimal('universal_discount_amount', 10, 2)->default(0.00)->after('universal_discount_value');
            }
        });

        Schema::table('room_service_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('room_service_orders', 'universal_discount_type')) {
                $table->string('universal_discount_type')->nullable()->after('discount_amount');
                $table->decimal('universal_discount_value', 10, 2)->default(0.00)->after('universal_discount_type');
                $table->decimal('universal_discount_amount', 10, 2)->default(0.00)->after('universal_discount_value');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pos_orders', function (Blueprint $table) {
            $table->dropColumn(['universal_discount_type', 'universal_discount_value', 'universal_discount_amount']);
        });
        Schema::table('room_service_orders', function (Blueprint $table) {
            $table->dropColumn(['universal_discount_type', 'universal_discount_value', 'universal_discount_amount']);
        });
    }
};
