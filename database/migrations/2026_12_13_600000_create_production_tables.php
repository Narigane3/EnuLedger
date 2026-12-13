<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('server_id')->constrained()->restrictOnDelete();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('tool_cost')->default(0);
            $table->unsignedBigInteger('travel_cost')->default(0);
            $table->unsignedInteger('minutes')->default(0); // total crafting + harvesting time
            $table->unsignedBigInteger('expected_unit_price')->nullable(); // manual override of the sale price
            $table->boolean('value_harvested')->default(false);
            $table->text('notes')->nullable();
            $table->string('status')->default('planned'); // planned | crafted
            $table->dateTime('crafted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'server_id', 'catalog_item_id']);
        });

        Schema::create('production_plan_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('ingredient_ankama_id');
            $table->string('ingredient_subtype'); // resources | equipment | consumables
            $table->foreignId('ingredient_catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity_per_unit');
            $table->string('price_source')->default('last'); // last | avg | stock | manual
            $table->string('supply_mode')->default('buy'); // buy | harvest | mixed
            $table->unsignedTinyInteger('harvested_share')->default(0); // % harvested when mixed
            $table->unsignedBigInteger('manual_unit_price')->nullable();
            $table->boolean('craft_intermediate')->default(false);
            $table->timestamps();

            $table->index('production_plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_plan_lines');
        Schema::dropIfExists('production_plans');
    }
};
