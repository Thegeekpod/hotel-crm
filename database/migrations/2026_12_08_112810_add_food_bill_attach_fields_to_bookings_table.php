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
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'food_bill_attach_flag')) {
                $table->boolean('food_bill_attach_flag')->default(false)->after('balance');
            }
            if (!Schema::hasColumn('bookings', 'food_bill_atatch_service_charge')) {
                $table->decimal('food_bill_atatch_service_charge', 12, 2)->default(0)->after('food_bill_attach_flag');
            }
            if (!Schema::hasColumn('bookings', 'after_attach_amount')) {
                $table->decimal('after_attach_amount', 12, 2)->default(0)->after('food_bill_atatch_service_charge');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('bookings', 'food_bill_attach_flag') ? 'food_bill_attach_flag' : null,
                Schema::hasColumn('bookings', 'food_bill_atatch_service_charge') ? 'food_bill_atatch_service_charge' : null,
                Schema::hasColumn('bookings', 'after_attach_amount') ? 'after_attach_amount' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
