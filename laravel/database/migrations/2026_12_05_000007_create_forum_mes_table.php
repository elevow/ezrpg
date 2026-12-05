<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Forum replies (install/modules/ForumLang). `poster` holds the username,
 * `date` a Unix timestamp.
 * Skipped when the table already exists; see the players migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('forum_mes')) {
            return;
        }

        Schema::create('forum_mes', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_top');
            $table->integer('id_cat');
            $table->string('poster', 30);
            $table->text('message');
            $table->integer('date');
        });
    }

    /** Not dropped on rollback; see the players migration. */
    public function down(): void
    {
    }
};
