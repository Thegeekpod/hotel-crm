<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_orders')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('pos_orders', 'takeaway_session_key')) {
                    $table->string('takeaway_session_key', 64)->nullable()->after('table_id')->index();
                }
                if (!Schema::hasColumn('pos_orders', 'takeaway_note')) {
                    $table->string('takeaway_note', 255)->nullable()->after('takeaway_session_key');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pos_orders')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                if (Schema::hasColumn('pos_orders', 'takeaway_note')) {
                    $table->dropColumn('takeaway_note');
                }
                if (Schema::hasColumn('pos_orders', 'takeaway_session_key')) {
                    $table->dropColumn('takeaway_session_key');
                }
            });
        }
    }
};
