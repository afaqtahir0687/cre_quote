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
        Schema::table('travel_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_bookings', 'stay_days')) {
                $table->integer('stay_days')->nullable()->after('one_way_direction');
            }
            if (!Schema::hasColumn('travel_bookings', 'extra_days')) {
                $table->integer('extra_days')->default(0)->after('stay_days');
            }
            if (!Schema::hasColumn('travel_bookings', 'custom_return_date')) {
                $table->date('custom_return_date')->nullable()->after('extra_days');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_bookings', function (Blueprint $table) {
            $cols = [];
            foreach (['stay_days', 'extra_days', 'custom_return_date'] as $col) {
                if (Schema::hasColumn('travel_bookings', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
