<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only history: rows are never updated (no updated_at) nor deleted by the application.
        Schema::create('item_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('set_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->json('meta')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['set_item_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_events');
    }
};
