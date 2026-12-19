<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests empty their database. Before anything runs, make sure it is a test database, so a wrong setting can never
     * empty the site's own.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $default = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$default}.database");

        if (! is_string($database) || ! str_ends_with($database, '_test')) {
            throw new RuntimeException("Tests refuse the database '{$database}': its name must end in _test.");
        }

        return $app;
    }
}
