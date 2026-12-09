<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('service_categories')) {
            Schema::create('service_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->string('status')->default('Active'); // Active, Inactive
                $table->timestamps();
            });
        }

        if (Schema::hasTable('hotel_services') && !Schema::hasColumn('hotel_services', 'service_category_id')) {
            Schema::table('hotel_services', function (Blueprint $table) {
                $table->foreignId('service_category_id')
                    ->nullable()
                    ->after('code')
                    ->constrained('service_categories')
                    ->nullOnDelete();
            });
        }

        // Seed default categories + any existing distinct categories from hotel_services
        $defaults = [
            'Room Dining',
            'Laundry & Dry Clean',
            'Concierge & Transport',
            'Room Addon',
            'Spa & Wellness',
            'Banquet Addon',
            'Housekeeping Amenity',
        ];

        $existing = Schema::hasTable('hotel_services')
            ? DB::table('hotel_services')
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->pluck('category')
                ->toArray()
            : [];

        $allNames = array_values(array_unique(array_merge($defaults, $existing)));
        $now = now();

        foreach ($allNames as $catName) {
            $trimmed = trim((string) $catName);
            if ($trimmed === '') {
                continue;
            }
            $exists = DB::table('service_categories')->where('name', $trimmed)->first();
            if (!$exists) {
                $catId = DB::table('service_categories')->insertGetId([
                    'name' => $trimmed,
                    'description' => null,
                    'status' => 'Active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $catId = $exists->id;
            }

            if (Schema::hasTable('hotel_services')) {
                DB::table('hotel_services')
                    ->where('category', $trimmed)
                    ->whereNull('service_category_id')
                    ->update(['service_category_id' => $catId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('hotel_services') && Schema::hasColumn('hotel_services', 'service_category_id')) {
            Schema::table('hotel_services', function (Blueprint $table) {
                $table->dropConstrainedForeignId('service_category_id');
            });
        }
        Schema::dropIfExists('service_categories');
    }
};
