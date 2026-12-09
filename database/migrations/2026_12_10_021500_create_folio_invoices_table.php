<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folio_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->string('bill_mode', 20);
            $table->timestamps();

            $table->unique(['booking_id', 'bill_mode']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folio_invoices');
    }
};
