<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('banquate_booking_payments')) {
            Schema::create('banquate_booking_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('banquate_hall_booking_id')->constrained('banquate_hall_bookings')->cascadeOnDelete();
                $table->string('receipt_number')->unique();
                $table->string('payment_type')->default('Advance'); // Advance | Settlement
                $table->decimal('amount', 12, 2)->default(0.00);
                $table->string('payment_mode')->default('Cash');
                $table->string('reference_no')->nullable();
                $table->string('remarks')->nullable();
                $table->string('received_by')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('banquate_booking_payments');
    }
};
