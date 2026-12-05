<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MailBox messages between players (install/modules/ZeggyJesterC). `to` and
 * `from` hold usernames. Unlike the other tables, `date` is a TIMESTAMP.
 * Skipped when the table already exists; see the players migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail')) {
            return;
        }

        Schema::create('mail', function (Blueprint $table) {
            $table->increments('id');
            $table->string('to', 50);
            $table->string('from', 50);
            $table->string('subject', 45);
            $table->timestamp('date')->useCurrent();
            $table->integer('isread');
            $table->string('message', 5000);
        });
    }

    /** Not dropped on rollback; see the players migration. */
    public function down(): void
    {
    }
};
