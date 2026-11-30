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
        Schema::table('checkouts', function (Blueprint $table) {
            if (!Schema::hasColumn('checkouts', 'checked_out_by')) {
                $table->unsignedBigInteger('checked_out_by')->nullable()->after('status');
                $table->foreign('checked_out_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            if (Schema::hasColumn('checkouts', 'checked_out_by')) {
                $table->dropForeign(['checked_out_by']);
                $table->dropColumn('checked_out_by');
            }
        });
    }
};
