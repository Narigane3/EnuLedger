<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            // Thresholds of the profitability light (CDC §5.13): margin % over the cost.
            $table->integer('profit_green_percent')->default(10);
            $table->integer('profit_amber_percent')->default(0);
            // A price observed more than this many days ago is flagged as stale.
            $table->unsignedSmallInteger('price_stale_days')->default(14);
        });
    }

    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn(['profit_green_percent', 'profit_amber_percent', 'price_stale_days']);
        });
    }
};
