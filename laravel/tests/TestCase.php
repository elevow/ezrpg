<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run against anything but the in-memory SQLite database.
     * RefreshDatabase drops every table, and in the Docker setup the real
     * database is the one the legacy game uses. Runs before the test's traits.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app['config'];
        $default = $config->get('database.default');
        if ($default !== 'sqlite' || $config->get("database.connections.$default.database") !== ':memory:') {
            throw new RuntimeException("Tests must use the in-memory SQLite database, not the '$default' connection. Check the DB_* settings in phpunit.xml.");
        }

        return $app;
    }
}
