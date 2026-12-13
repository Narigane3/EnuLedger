<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Special-spell effects ("{{spell,...}} : ...") are long sentences that overflow a VARCHAR(255).
        Schema::table('game_set_bonuses', function (Blueprint $table) {
            $table->text('formatted')->change();
        });

        Schema::table('catalog_item_effects', function (Blueprint $table) {
            $table->text('formatted')->change();
        });
    }

    public function down(): void
    {
        Schema::table('game_set_bonuses', function (Blueprint $table) {
            $table->string('formatted')->change();
        });

        Schema::table('catalog_item_effects', function (Blueprint $table) {
            $table->string('formatted')->change();
        });
    }
};
