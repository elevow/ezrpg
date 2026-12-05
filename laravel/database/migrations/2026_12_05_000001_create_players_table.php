<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Players: the legacy installer's `players` table (install/modules/Populate).
 *
 * Skipped when the table already exists, so a game installed by the legacy
 * installer keeps its data. Times are Unix timestamps in integer columns, as
 * the legacy engine stores them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('players')) {
            return;
        }

        Schema::create('players', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 30)->nullable();
            $table->string('password', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('secret_key')->nullable();
            $table->unsignedSmallInteger('rank')->default(1);
            $table->unsignedInteger('registered')->nullable();
            $table->unsignedInteger('last_active')->nullable()->default(0);
            $table->unsignedInteger('last_login')->nullable()->default(0);
            $table->unsignedInteger('money')->nullable()->default(100);
            $table->unsignedInteger('level')->nullable()->default(1);
            $table->unsignedInteger('stat_points')->nullable()->default(10);
            $table->unsignedInteger('exp')->nullable()->default(0);
            $table->unsignedInteger('max_exp')->nullable()->default(10);
            $table->unsignedInteger('hp')->nullable()->default(20);
            $table->unsignedInteger('max_hp')->nullable()->default(20);
            $table->unsignedInteger('energy')->default(10);
            $table->unsignedInteger('max_energy')->default(10);
            $table->unsignedInteger('strength')->nullable()->default(5);
            $table->unsignedInteger('vitality')->nullable()->default(5);
            $table->unsignedInteger('agility')->nullable()->default(5);
            $table->unsignedInteger('dexterity')->nullable()->default(5);
            $table->unsignedInteger('ban')->nullable()->default(0);
            $table->unsignedInteger('ban_forum')->nullable()->default(0);
            $table->string('lang', 30)->default('english');
            $table->string('sex', 8)->default('male');

            $table->unique('username', 'username');
            $table->unique('email', 'email');
        });
    }

    /**
     * Not dropped on rollback: the table may be an existing game's data that
     * up() adopted. `php artisan migrate:fresh` still starts from scratch.
     */
    public function down(): void
    {
    }
};
