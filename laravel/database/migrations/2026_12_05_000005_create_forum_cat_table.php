<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Forum categories (install/modules/ForumLang).
 * Skipped when the table already exists; see the players migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('forum_cat')) {
            return;
        }

        Schema::create('forum_cat', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('title', 30);
            $table->text('description');
        });
    }

    /** Not dropped on rollback; see the players migration. */
    public function down(): void
    {
    }
};
