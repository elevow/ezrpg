<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The migrations build the legacy game's tables. The exact column and index
 * definitions are checked against the legacy installer on MariaDB by
 * tests/schema/compare-with-legacy.sh.
 */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = ['players', 'player_log', 'mail', 'settings', 'forum_cat', 'forum_top', 'forum_mes'];

    public function test_migrations_create_the_legacy_tables_with_the_prefix(): void
    {
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "$table is missing");
        }

        $names = array_column(Schema::getTables(), 'name');
        $this->assertContains('ezrpg_players', $names);
    }

    public function test_settings_get_the_installer_rows(): void
    {
        $this->assertSame(
            ['game_name', 'core_name', 'english', 'deutsch', 'russian'],
            DB::table('settings')->orderBy('id')->pluck('name')->all(),
        );
    }

    public function test_player_defaults_match_the_legacy_installer(): void
    {
        DB::table('players')->insert(['username' => 'alice', 'email' => 'alice@example.com']);
        $player = DB::table('players')->where('username', 'alice')->first();

        $this->assertSame(1, (int) $player->rank);
        $this->assertSame(100, (int) $player->money);
        $this->assertSame(20, (int) $player->hp);
        $this->assertSame('english', $player->lang);
        $this->assertNull($player->registered);
    }

    public function test_existing_tables_are_adopted_not_recreated(): void
    {
        DB::table('players')->insert(['username' => 'existing', 'email' => 'existing@example.com']);
        DB::table('settings')->where('name', 'game_name')->update(['title' => 'My game']);

        // As if the tables came from the legacy installer: forget the
        // migrations, then run them again over the populated tables.
        DB::table('migrations')->truncate();
        Artisan::call('migrate', ['--force' => true]);

        $this->assertSame(['existing'], DB::table('players')->pluck('username')->all());
        $this->assertSame(5, DB::table('settings')->count());
        $this->assertSame('My game', DB::table('settings')->where('name', 'game_name')->value('title'));
    }
}
