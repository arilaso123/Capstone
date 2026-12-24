<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('po_periods', function (Blueprint $table) {
            $table->index(['status', 'start_date', 'end_date'], 'po_periods_status_dates_index');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index('created_at', 'customers_created_at_index');
            $table->index('phone_number', 'customers_phone_number_index');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_created_at_index');
            $table->dropIndex('customers_phone_number_index');
        });

        Schema::table('po_periods', function (Blueprint $table) {
            $table->dropIndex('po_periods_status_dates_index');
        });
    }
};
