<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Games installed by older versions of the legacy installer have columns that
 * are too narrow:
 *   - players.password VARCHAR(40), too short for password_hash() hashes
 *     (the legacy engine widens it at login, see lib/func.password.php)
 *   - forum_top.starter and forum_mes.poster VARCHAR(15), shorter than
 *     usernames (see the README's ALTER statements)
 * Widen them to what the current installer creates. Tables created by the
 * migrations above are already wide enough, so this changes nothing there.
 */
return new class extends Migration
{
    /** table => [column => [length, nullable]] */
    private const WIDTHS = [
        'players' => ['password' => [255, true]],
        'forum_top' => ['starter' => [30, false]],
        'forum_mes' => ['poster' => [30, false]],
    ];

    public function up(): void
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::WIDTHS as $table => $columns) {
            $current = collect(Schema::getColumns($table))->keyBy('name');

            foreach ($columns as $column => [$length, $nullable]) {
                $type = $current[$column]['type'] ?? '';
                if (! preg_match('/char\((\d+)\)/i', $type, $m) || (int) $m[1] >= $length) {
                    continue;
                }

                Schema::table($table, function (Blueprint $t) use ($column, $length, $nullable) {
                    $t->string($column, $length)->nullable($nullable)->change();
                });
            }
        }
    }

    /** Narrowing would cut existing values short, so rollback keeps the widths. */
    public function down(): void
    {
    }
};
