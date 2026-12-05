<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Forum topics (install/modules/ForumLang). `starter` holds the username,
 * `date` a Unix timestamp; `topic` is 'OFF' when the topic is locked.
 * Skipped when the table already exists; see the players migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('forum_top')) {
            return;
        }

        Schema::create('forum_top', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_cat');
            $table->string('starter', 30);
            $table->string('title', 60);
            $table->text('message');
            $table->integer('date');
            $table->enum('topic', ['ON', 'OFF'])->default('ON');
        });
    }

    /** Not dropped on rollback; see the players migration. */
    public function down(): void
    {
    }
};
