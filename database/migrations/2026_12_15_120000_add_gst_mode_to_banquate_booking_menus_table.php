<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banquate_booking_menus') && !Schema::hasColumn('banquate_booking_menus', 'gst_mode')) {
            Schema::table('banquate_booking_menus', function (Blueprint $table) {
                $table->string('gst_mode')->default('excluding')->after('unit_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('banquate_booking_menus') && Schema::hasColumn('banquate_booking_menus', 'gst_mode')) {
            Schema::table('banquate_booking_menus', function (Blueprint $table) {
                $table->dropColumn('gst_mode');
            });
        }
    }
};
