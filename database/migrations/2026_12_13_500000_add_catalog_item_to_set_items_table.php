<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('set_items', function (Blueprint $table) {
            // Optional link to the game catalogue. `name` stays a copy taken when the item was added, so a
            // renamed or removed catalogue entry never changes an existing line (CDC F8.9).
            $table->foreignId('catalog_item_id')->nullable()->after('slot_id')
                ->constrained('catalog_items')->nullOnDelete();
            $table->index('catalog_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('set_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('catalog_item_id');
        });
    }
};
