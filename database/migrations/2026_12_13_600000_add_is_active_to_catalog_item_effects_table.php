<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_item_effects', function (Blueprint $table) {
            // Weapon / active effects (damage dealt by a weapon, AP stolen...) are never added to character stats.
            // Filled by the sync: run `php artisan catalog:sync --force` once after this migration.
            $table->boolean('is_active')->default(false)->after('formatted');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_item_effects', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
