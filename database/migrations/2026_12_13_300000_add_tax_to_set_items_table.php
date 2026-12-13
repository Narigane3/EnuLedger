<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('set_items', function (Blueprint $table) {
            // Rate (in %) applied at the last listing, copied so later setting changes do not alter it.
            $table->decimal('tax_rate', 5, 2)->nullable()->after('sale_price');
            // Cumulated HDV taxes paid for this item (one per listing, lost if the item does not sell).
            $table->unsignedBigInteger('tax_paid')->default(0)->after('tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('set_items', function (Blueprint $table) {
            $table->dropColumn(['tax_rate', 'tax_paid']);
        });
    }
};
