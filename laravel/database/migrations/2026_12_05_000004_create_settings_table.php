<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Game settings and the list of languages players can pick
 * (install/modules/ForumLang), with the rows the installer adds.
 *
 * The legacy table has `id` as a UNIQUE key rather than a PRIMARY KEY; a new
 * table gets a primary key, which works the same for the engine.
 * Skipped when the table already exists; see the players migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            return;
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('name', 120);
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->text('optionscode')->nullable();
            $table->text('value')->nullable();
        });

        DB::table('settings')->insert([
            ['id' => 1, 'name' => 'game_name', 'title' => 'Untitled', 'description' => 'The title for your game', 'optionscode' => 'version', 'value' => '0.0.1'],
            ['id' => 2, 'name' => 'core_name', 'title' => 'ezRPG', 'description' => 'The title for your core', 'optionscode' => 'version', 'value' => '1.0.8'],
            ['id' => 3, 'name' => 'english', 'title' => 'English', 'description' => null, 'optionscode' => 'language', 'value' => 'English'],
            ['id' => 4, 'name' => 'deutsch', 'title' => 'Deutsch', 'description' => null, 'optionscode' => 'language', 'value' => 'Deutsch'],
            ['id' => 5, 'name' => 'russian', 'title' => 'Russian', 'description' => null, 'optionscode' => 'language', 'value' => 'Russian'],
        ]);
    }

    /** Not dropped on rollback; see the players migration. */
    public function down(): void
    {
    }
};
