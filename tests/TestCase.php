<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private ?string $pageCache = null;

    /**
     * Every test gets a page cache of its own, so no test page lands in the document root of the local site.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->pageCache = sys_get_temp_dir().'/dbaas-page-cache-test-'.bin2hex(random_bytes(6));
        config(['page-cache.root' => $this->pageCache.'/public', 'page-cache.state' => $this->pageCache.'/state']);
    }

    protected function tearDown(): void
    {
        if ($this->pageCache !== null) {
            File::deleteDirectory($this->pageCache);
        }

        parent::tearDown();
    }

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
