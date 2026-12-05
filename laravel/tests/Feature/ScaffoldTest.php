<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScaffoldTest extends TestCase
{
    public function test_home_page_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('ezRPG');
    }

    public function test_health_check_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_tables_use_the_legacy_prefix(): void
    {
        // DB_PREFIX, ezrpg_ by default like the legacy installer, so both engines can share one database.
        $this->assertSame('ezrpg_', DB::connection()->getTablePrefix());
    }
}
