<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'merge_charge_amount')) {
                    $table->decimal('merge_charge_amount', 12, 2)->default(0)->after('bill_generated_at');
                }
                if (!Schema::hasColumn('bookings', 'merge_room_share')) {
                    $table->decimal('merge_room_share', 12, 2)->default(0)->after('merge_charge_amount');
                }
                if (!Schema::hasColumn('bookings', 'merge_food_share')) {
                    $table->decimal('merge_food_share', 12, 2)->default(0)->after('merge_room_share');
                }
                if (!Schema::hasColumn('bookings', 'merge_extra_share')) {
                    $table->decimal('merge_extra_share', 12, 2)->default(0)->after('merge_food_share');
                }
                if (!Schema::hasColumn('bookings', 'merge_remarks')) {
                    $table->text('merge_remarks')->nullable()->after('merge_extra_share');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    'merge_charge_amount',
                    'merge_room_share',
                    'merge_food_share',
                    'merge_extra_share',
                    'merge_remarks',
                ], fn ($c) => Schema::hasColumn('bookings', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
