<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ankama_id')->unique();
            $table->string('name');
            $table->foreignId('slot_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('game_sets', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ankama_id')->unique();
            $table->string('name');
            $table->string('search_name')->index();
            $table->unsignedSmallInteger('level')->default(0);
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->string('synced_version')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('game_set_bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_set_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('pieces');
            $table->unsignedInteger('stat_ankama_id');
            $table->string('stat_name');
            $table->integer('int_minimum');
            $table->integer('int_maximum');
            $table->integer('value'); // effective value: int_maximum when it is a range, else int_minimum
            $table->string('formatted');

            $table->index(['game_set_id', 'pieces']);
        });

        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ankama_id');
            $table->string('category'); // equipment | resource
            $table->string('name');
            $table->string('search_name')->index(); // lower-cased, accent-free, for search
            $table->unsignedSmallInteger('level')->default(0);
            $table->foreignId('catalog_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_set_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_weapon')->default(false);
            $table->unsignedInteger('pods')->nullable();
            $table->json('weapon')->nullable();     // ap_cost, range, critical hit data
            $table->json('conditions')->nullable(); // raw condition tree (and/or), evaluated in lot L5b
            $table->json('recipe')->nullable();     // [{item_ankama_id, item_subtype, quantity}], used by production (lot L11)
            $table->string('image_url')->nullable();  // remote URL, only used by the image download job
            $table->string('image_path')->nullable(); // local file once downloaded
            $table->string('synced_version')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['category', 'ankama_id']);
            $table->index(['category', 'is_active', 'level']);
            $table->index('slot_id');
            $table->index('game_set_id');
        });

        Schema::create('catalog_item_effects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedInteger('stat_ankama_id');
            $table->string('stat_name');
            $table->integer('int_minimum');
            $table->integer('int_maximum');
            $table->integer('value'); // effective value used by stat filters ("Agilité >= 60")
            $table->string('formatted');

            $table->index(['stat_name', 'value']);
            $table->index('catalog_item_id');
        });

        Schema::create('catalog_syncs', function (Blueprint $table) {
            $table->id();
            $table->string('game_version')->nullable();
            $table->string('status'); // running | success | failed | skipped
            $table->unsignedInteger('items_count')->default(0);
            $table->unsignedInteger('sets_count')->default(0);
            $table->unsignedSmallInteger('api_calls')->default(0);
            $table->text('error')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_syncs');
        Schema::dropIfExists('catalog_item_effects');
        Schema::dropIfExists('catalog_items');
        Schema::dropIfExists('game_set_bonuses');
        Schema::dropIfExists('game_sets');
        Schema::dropIfExists('catalog_types');
    }
};
