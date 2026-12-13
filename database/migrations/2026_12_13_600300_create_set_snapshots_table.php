<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Totals of a set after a change, to follow the evolution of the stuff (CDC F10.5). Append-only.
        Schema::create('set_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_set_id')->constrained()->cascadeOnDelete();
            $table->dateTime('taken_at');
            $table->json('planned_stats');
            $table->json('actual_stats');
            $table->unsignedSmallInteger('required_level')->default(0);
            $table->unsignedSmallInteger('failing')->default(0);
            $table->string('trigger')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['equipment_set_id', 'taken_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('set_snapshots');
    }
};
