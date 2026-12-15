<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banquate_hall_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('banquate_hall_bookings', 'discount_type')) {
                $table->string('discount_type', 20)->default('amount')->after('hall_total');
            }
            if (!Schema::hasColumn('banquate_hall_bookings', 'discount_value')) {
                $table->decimal('discount_value', 12, 2)->default(0)->after('discount_type');
            }
            if (!Schema::hasColumn('banquate_hall_bookings', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_value');
            }
        });
    }

    public function down(): void
    {
        Schema::table('banquate_hall_bookings', function (Blueprint $table) {
            foreach (['discount_type', 'discount_value', 'discount_amount'] as $col) {
                if (Schema::hasColumn('banquate_hall_bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
