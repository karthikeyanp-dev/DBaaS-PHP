<?php

namespace App\Console\Commands;

use App\Cms\PageCache;
use App\Media\MediaFolders;
use App\Media\PrivateFiles;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Starts the browser-test site (http://localhost:8401, the app-e2e service) from nothing before every Playwright run:
 * an empty dbaas_e2e database, the local people, the prepared content (content:import), and empty media, private-store
 * and page-cache folders of its own.
 *
 * It refuses every database whose name does not end in _e2e, so it can never empty the site's own.
 */
#[Signature('e2e:reset')]
#[Description('Empties the browser-test site and fills it with the local people and the prepared content')]
class ResetBrowserTestSite extends Command
{
    public function handle(): int
    {
        $database = DB::connection()->getDatabaseName();
        if (! app()->environment('local') || ! str_ends_with($database, '_e2e')) {
            throw new RuntimeException("The browser-test site refuses the database '{$database}': its name must end in _e2e.");
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->callSilently('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        File::cleanDirectory(MediaFolders::publicRoot());
        File::cleanDirectory(MediaFolders::privateRoot());
        File::ensureDirectoryExists(PrivateFiles::root());
        File::cleanDirectory(PrivateFiles::root());
        MediaFolders::prepare();
        PageCache::empty();

        return $this->call('content:import');
    }
}
