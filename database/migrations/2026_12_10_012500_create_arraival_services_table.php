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
        if (!Schema::hasTable('arraival_services')) {
            Schema::create('arraival_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->foreignId('hotel_service_id')->nullable()->constrained('hotel_services')->nullOnDelete();
                $table->string('service_name');
                $table->decimal('price', 10, 2)->default(0.00);
                $table->integer('quantity')->default(1);
                $table->decimal('total_amount', 10, 2)->default(0.00);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arraival_services');
    }
};
