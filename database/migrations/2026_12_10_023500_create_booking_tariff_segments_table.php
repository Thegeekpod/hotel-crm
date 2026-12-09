<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_tariff_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('nights')->default(1);
            $table->decimal('room_rate', 12, 2)->default(0);
            $table->decimal('plan_price', 12, 2)->default(0);
            $table->decimal('segment_total', 12, 2)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_tariff_segments');
    }
};
