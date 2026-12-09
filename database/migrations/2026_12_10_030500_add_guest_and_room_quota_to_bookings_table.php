<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'requested_guests')) {
                $table->unsignedInteger('requested_guests')->nullable()->after('total_nights');
            }
            if (!Schema::hasColumn('bookings', 'requested_rooms')) {
                $table->unsignedInteger('requested_rooms')->nullable()->after('requested_guests');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'requested_rooms')) {
                $table->dropColumn('requested_rooms');
            }
            if (Schema::hasColumn('bookings', 'requested_guests')) {
                $table->dropColumn('requested_guests');
            }
        });
    }
};
