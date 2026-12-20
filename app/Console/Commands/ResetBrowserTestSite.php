<?php

namespace App\Console\Commands;

use App\Cms\PageCache;
use App\Media\MediaFolders;
use App\Media\PrivateFiles;
use App\Models\User;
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
 * and page-cache folders of its own. The local admin's authenticator app is set up with a secret the browser tests know
 * (tests/e2e/support.ts), so that they can sign in as an admin and see Enquiries.
 *
 * It refuses every database whose name does not end in _e2e, so it can never empty the site's own.
 */
#[Signature('e2e:reset')]
#[Description('Empties the browser-test site and fills it with the local people and the prepared content')]
class ResetBrowserTestSite extends Command
{
    /** Read by tests/e2e/support.ts. For this site only: everywhere else an admin sets up their own app. */
    public const string ADMIN_APP_SECRET = 'KRUGKIDROVUWG2ZAMJZG653OEBTG66BO';

    public function handle(): int
    {
        $database = DB::connection()->getDatabaseName();
        if (! app()->environment('local') || ! str_ends_with($database, '_e2e')) {
            throw new RuntimeException("The browser-test site refuses the database '{$database}': its name must end in _e2e.");
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->callSilently('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
        User::query()->where('email', 'admin@dbaas.test')->sole()
            ->forceFill(['app_authentication_secret' => self::ADMIN_APP_SECRET])
            ->save();

        File::cleanDirectory(MediaFolders::publicRoot());
        File::cleanDirectory(MediaFolders::privateRoot());
        File::ensureDirectoryExists(PrivateFiles::root());
        File::cleanDirectory(PrivateFiles::root());
        MediaFolders::prepare();
        PageCache::empty();

        return $this->call('content:import');
    }
}
