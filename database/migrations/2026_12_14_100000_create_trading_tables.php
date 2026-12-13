<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prices are observations typed by the player, dated and per server (CDC §12.1): never exact, never shared between servers.
        Schema::create('price_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('server_id')->constrained()->restrictOnDelete();
            $table->string('item_key');
            $table->string('item_name');
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->unsignedSmallInteger('lot_size');
            $table->unsignedBigInteger('lot_price');
            $table->unsignedBigInteger('unit_price');
            $table->string('source'); // manual | purchase | listing
            $table->dateTime('observed_at');
            $table->timestamps();

            $table->index(['user_id', 'server_id', 'item_key', 'observed_at'], 'price_obs_lookup');
        });

        Schema::create('stock_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('server_id')->constrained()->restrictOnDelete();
            $table->foreignId('character_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_key');
            $table->string('item_name');
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->unsignedInteger('quantity_initial');
            $table->unsignedInteger('quantity_remaining');
            $table->unsignedBigInteger('unit_cost');
            $table->string('source'); // hdv | craft | harvest | other
            $table->dateTime('acquired_at');
            $table->timestamps();

            $table->index(['user_id', 'server_id', 'item_key'], 'stock_lookup');
        });

        Schema::create('market_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('server_id')->constrained()->restrictOnDelete();
            $table->foreignId('character_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_key');
            $table->string('item_name');
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->unsignedInteger('lots');
            $table->unsignedSmallInteger('lot_size');
            $table->unsignedBigInteger('lot_price'); // theoretical until the order is sold
            $table->unsignedBigInteger('unit_cost'); // weighted average cost taken from the stock at listing
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('tax_paid')->default(0); // cumulative: relisting pays again, withdrawing refunds nothing
            $table->string('status'); // listed | sold | withdrawn
            $table->dateTime('listed_at');
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'server_id', 'item_key'], 'orders_lookup');
            $table->index(['user_id', 'server_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_orders');
        Schema::dropIfExists('stock_lots');
        Schema::dropIfExists('price_observations');
    }
};
