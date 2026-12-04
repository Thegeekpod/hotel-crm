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
                if (!Schema::hasColumn('pos_orders', 'company_id')) {
                    $table->unsignedBigInteger('company_id')->nullable()->after('booking_id');
                }
                if (!Schema::hasColumn('pos_orders', 'company_name')) {
                    $table->string('company_name', 150)->nullable()->after('company_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pos_orders')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                if (Schema::hasColumn('pos_orders', 'company_name')) {
                    $table->dropColumn('company_name');
                }
                if (Schema::hasColumn('pos_orders', 'company_id')) {
                    $table->dropColumn('company_id');
                }
            });
        }
    }
};
