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
        if (!Schema::hasTable('privilege_members')) {
            Schema::create('privilege_members', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guest_id')->nullable()->index();
                $table->string('guest_name');
                $table->string('guest_phone')->index();
                $table->string('privilege_number')->unique();
                $table->string('room_discount_type')->default('percentage'); // percentage or amount
                $table->decimal('room_discount_value', 10, 2)->default(0.00);
                $table->string('food_discount_type')->default('percentage'); // percentage or amount
                $table->decimal('food_discount_value', 10, 2)->default(0.00);
                $table->string('status')->default('Active'); // Active, Inactive
                $table->timestamps();

                $table->foreign('guest_id')->references('id')->on('guests')->onDelete('set null');
            });
        }

        // Add has_gst and company GST fields to guests and bookings if not exists
        if (Schema::hasTable('guests')) {
            Schema::table('guests', function (Blueprint $table) {
                if (!Schema::hasColumn('guests', 'has_gst')) {
                    $table->boolean('has_gst')->default(false)->after('email');
                }
                if (!Schema::hasColumn('guests', 'company_name')) {
                    $table->string('company_name')->nullable()->after('has_gst');
                }
                if (!Schema::hasColumn('guests', 'company_address')) {
                    $table->text('company_address')->nullable()->after('company_name');
                }
                if (!Schema::hasColumn('guests', 'company_gst')) {
                    $table->string('company_gst', 30)->nullable()->after('company_address');
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'has_gst')) {
                    $table->boolean('has_gst')->default(false)->after('new_company_phone');
                }
                if (!Schema::hasColumn('bookings', 'company_name')) {
                    $table->string('company_name')->nullable()->after('has_gst');
                }
                if (!Schema::hasColumn('bookings', 'company_address')) {
                    $table->text('company_address')->nullable()->after('company_name');
                }
                if (!Schema::hasColumn('bookings', 'company_gst')) {
                    $table->string('company_gst', 30)->nullable()->after('company_address');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (Schema::hasColumn('bookings', 'company_gst')) $table->dropColumn('company_gst');
                if (Schema::hasColumn('bookings', 'company_address')) $table->dropColumn('company_address');
                if (Schema::hasColumn('bookings', 'company_name')) $table->dropColumn('company_name');
                if (Schema::hasColumn('bookings', 'has_gst')) $table->dropColumn('has_gst');
            });
        }

        if (Schema::hasTable('guests')) {
            Schema::table('guests', function (Blueprint $table) {
                if (Schema::hasColumn('guests', 'company_gst')) $table->dropColumn('company_gst');
                if (Schema::hasColumn('guests', 'company_address')) $table->dropColumn('company_address');
                if (Schema::hasColumn('guests', 'company_name')) $table->dropColumn('company_name');
                if (Schema::hasColumn('guests', 'has_gst')) $table->dropColumn('has_gst');
            });
        }

        Schema::dropIfExists('privilege_members');
    }
};
