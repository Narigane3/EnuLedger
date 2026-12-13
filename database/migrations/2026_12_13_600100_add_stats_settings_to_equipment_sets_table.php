<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_sets', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_level')->nullable()->after('notes');
            $table->string('level_mode')->default('computed')->after('target_level');
            $table->unsignedSmallInteger('manual_level')->nullable()->after('level_mode');
            $table->string('stats_view')->default('planned')->after('manual_level');
            $table->string('value_mode')->default('max')->after('stats_view');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_sets', function (Blueprint $table) {
            $table->dropColumn(['target_level', 'level_mode', 'manual_level', 'stats_view', 'value_mode']);
        });
    }
};
