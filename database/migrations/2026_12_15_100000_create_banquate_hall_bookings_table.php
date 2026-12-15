<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('banquate_hall_bookings')) {
            Schema::create('banquate_hall_bookings', function (Blueprint $table) {
                $table->id();
                $table->string('booking_number')->unique();
                $table->string('invoice_number')->nullable();
                $table->foreignId('banquet_hall_id')->constrained('banquet_halls')->cascadeOnDelete();
                $table->string('guest_name');
                $table->string('guest_phone')->nullable();
                $table->string('guest_email')->nullable();
                $table->string('guest_address')->nullable();
                $table->string('company_name')->nullable();
                $table->string('gst_number')->nullable();
                $table->integer('guest_capacity')->default(1);
                $table->decimal('hall_price', 12, 2)->default(0.00);
                $table->string('gst_mode')->default('excluding'); // including | excluding
                $table->decimal('gst_percentage', 5, 2)->default(18.00);
                $table->decimal('hall_subtotal', 12, 2)->default(0.00);
                $table->decimal('hall_gst_amount', 12, 2)->default(0.00);
                $table->decimal('hall_total', 12, 2)->default(0.00);
                $table->date('booking_date');
                $table->string('start_time')->nullable();
                $table->decimal('duration_hours', 6, 2)->default(1.00);
                $table->string('end_time')->nullable();
                $table->string('event_type')->nullable();
                $table->text('remarks')->nullable();
                $table->decimal('advance_amount', 12, 2)->default(0.00);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->string('payment_mode')->default('Cash');
                $table->string('status')->default('Booked'); // Booked | Checked Out | Cancelled
                $table->timestamp('checked_out_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('banquate_booking_menus')) {
            Schema::create('banquate_booking_menus', function (Blueprint $table) {
                $table->id();
                $table->foreignId('banquate_hall_booking_id')->constrained('banquate_hall_bookings')->cascadeOnDelete();
                $table->unsignedBigInteger('pos_item_id')->nullable();
                $table->string('item_name');
                $table->integer('quantity')->default(1);
                $table->decimal('unit_price', 12, 2)->default(0.00);
                $table->decimal('gst_percentage', 5, 2)->default(5.00);
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('gst_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('banquate_booking_menus');
        Schema::dropIfExists('banquate_hall_bookings');
    }
};
