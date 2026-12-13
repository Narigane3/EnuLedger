<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('set_characteristics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_set_id')->constrained()->cascadeOnDelete();
            $table->string('stat');
            $table->string('source'); // base | scroll | manual
            $table->integer('value');
            $table->timestamps();

            $table->unique(['equipment_set_id', 'stat', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('set_characteristics');
    }
};
