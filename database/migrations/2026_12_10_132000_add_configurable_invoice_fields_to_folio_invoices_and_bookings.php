<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('folio_invoices')) {
            Schema::table('folio_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('folio_invoices', 'sequence_number')) {
                    $table->unsignedBigInteger('sequence_number')->nullable()->after('bill_mode');
                    $table->index('sequence_number');
                }
                if (!Schema::hasColumn('folio_invoices', 'invoice_number')) {
                    $table->string('invoice_number', 80)->nullable()->after('sequence_number');
                    $table->unique('invoice_number');
                }
                if (!Schema::hasColumn('folio_invoices', 'billing_option')) {
                    $table->string('billing_option', 30)->nullable()->after('invoice_number');
                }
                if (!Schema::hasColumn('folio_invoices', 'category_label')) {
                    $table->string('category_label', 120)->nullable()->after('billing_option');
                }
                if (!Schema::hasColumn('folio_invoices', 'amount')) {
                    $table->decimal('amount', 12, 2)->default(0)->after('category_label');
                }
                if (!Schema::hasColumn('folio_invoices', 'generated_by')) {
                    $table->unsignedBigInteger('generated_by')->nullable()->after('amount');
                }
                if (!Schema::hasColumn('folio_invoices', 'generated_at')) {
                    $table->timestamp('generated_at')->nullable()->after('generated_by');
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'bill_generation_mode')) {
                    $table->string('bill_generation_mode', 30)->nullable()->after('food_bill_attach_flag');
                }
                if (!Schema::hasColumn('bookings', 'bill_generated_at')) {
                    $table->timestamp('bill_generated_at')->nullable()->after('bill_generation_mode');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                $cols = array_values(array_filter(['bill_generation_mode', 'bill_generated_at'], fn ($c) => Schema::hasColumn('bookings', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('folio_invoices')) {
            Schema::table('folio_invoices', function (Blueprint $table) {
                if (Schema::hasColumn('folio_invoices', 'invoice_number')) {
                    $table->dropUnique(['invoice_number']);
                }
                if (Schema::hasColumn('folio_invoices', 'sequence_number')) {
                    $table->dropIndex(['sequence_number']);
                }
                $cols = array_values(array_filter([
                    'sequence_number',
                    'invoice_number',
                    'billing_option',
                    'category_label',
                    'amount',
                    'generated_by',
                    'generated_at',
                ], fn ($c) => Schema::hasColumn('folio_invoices', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
