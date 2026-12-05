<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event log entries shown to a player (install/modules/Populate).
 * Skipped when the table already exists; see the players migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('player_log')) {
            return;
        }

        Schema::create('player_log', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('player');
            $table->unsignedInteger('time');
            $table->text('message');
            $table->unsignedTinyInteger('status')->default(0);

            $table->index(['player', 'time'], 'player_log');
            $table->index(['player', 'status'], 'new_logs');
        });
    }

    /** Not dropped on rollback; see the players migration. */
    public function down(): void
    {
    }
};
