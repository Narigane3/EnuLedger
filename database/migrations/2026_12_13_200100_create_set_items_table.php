<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('position')->default(1);
            $table->string('name')->nullable();
            $table->string('status')->default('to_buy');
            $table->unsignedBigInteger('estimated_price')->nullable();
            $table->unsignedTinyInteger('priority')->nullable();
            $table->unsignedBigInteger('purchase_price')->nullable();
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->dateTime('purchased_at')->nullable();
            $table->dateTime('listed_at')->nullable();
            $table->dateTime('sold_at')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['equipment_set_id', 'slot_id', 'position']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('set_items');
    }
};
