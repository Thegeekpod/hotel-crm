<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('staff_name', 150)->index();
            $table->string('module', 60)->index();
            $table->string('action', 200);
            $table->string('reference_no', 120)->nullable()->index();
            $table->string('room_number', 50)->nullable()->index();
            $table->string('guest_name', 180)->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->text('details')->nullable();
            $table->dateTime('logged_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_activity_logs');
    }
};
