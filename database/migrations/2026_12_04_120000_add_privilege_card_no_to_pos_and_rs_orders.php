<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_orders') && !Schema::hasColumn('pos_orders', 'privilege_card_no')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                $table->string('privilege_card_no', 100)->nullable()->after('customer_gstin');
            });
        }
        if (Schema::hasTable('room_service_orders') && !Schema::hasColumn('room_service_orders', 'privilege_card_no')) {
            Schema::table('room_service_orders', function (Blueprint $table) {
                $table->string('privilege_card_no', 100)->nullable()->after('customer_gstin');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pos_orders') && Schema::hasColumn('pos_orders', 'privilege_card_no')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                $table->dropColumn('privilege_card_no');
            });
        }
        if (Schema::hasTable('room_service_orders') && Schema::hasColumn('room_service_orders', 'privilege_card_no')) {
            Schema::table('room_service_orders', function (Blueprint $table) {
                $table->dropColumn('privilege_card_no');
            });
        }
    }
};
