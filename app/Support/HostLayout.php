<?php

namespace App\Support;

use Illuminate\Foundation\Application;
use RuntimeException;

/**
 * The folders of a cPanel account (BUILD-PLAN.md, "Folders on the cPanel host"):
 *
 *     <home>/dbaas/current.php        which release runs, and where the data folder and the document root are
 *     <home>/dbaas/artisan            the launcher cron uses (deploy/artisan)
 *     <home>/dbaas/releases/<name>/   the code of one release: this folder
 *     <home>/dbaas/data/              .env and storage/, never replaced by an update
 *     <home>/public_html/             the document root: index.php, .htaccess, build/, media/, page-cache/
 *
 * When this code runs from releases/<name>/ beside a current.php, Laravel's storage folder, its .env and its public
 * folder are moved to the places current.php names. Every entry point gets the same paths that way: the document
 * root's index.php, the artisan launcher, the release's own artisan and the tests. In a plain checkout nothing changes.
 *
 * Laravel's bootstrap/cache stays inside the release: what it holds belongs to that release's code.
 */
final readonly class HostLayout
{
    public function __construct(
        /** The dbaas folder that holds current.php. */
        public string $home,
        /** The release folder current.php names; during an update it can differ from this code's own folder. */
        public string $currentRelease,
        /** The folder name of this code under releases/. */
        public string $thisRelease,
        public string $data,
        public string $public,
    ) {}

    public static function find(string $basePath): ?self
    {
        $releases = dirname($basePath);
        $home = dirname($releases);

        if (basename($releases) !== 'releases' || ! is_file($home.'/current.php')) {
            return null;
        }

        $site = require $home.'/current.php';

        if (! is_array($site)) {
            throw new RuntimeException('current.php must return an array.');
        }

        foreach (['release', 'data', 'public'] as $key) {
            if (! isset($site[$key]) || ! is_string($site[$key]) || $site[$key] === '') {
                throw new RuntimeException("current.php gives no '{$key}'.");
            }
        }

        return new self(
            home: $home,
            currentRelease: $site['release'],
            thisRelease: basename($basePath),
            data: rtrim($site['data'], '/'),
            public: rtrim($site['public'], '/'),
        );
    }

    public static function apply(Application $app): Application
    {
        $layout = self::find($app->basePath());

        if ($layout === null) {
            return $app;
        }

        $app->useStoragePath($layout->data.'/storage');
        $app->useEnvironmentPath($layout->data);
        $app->usePublicPath($layout->public);
        $app->instance(self::class, $layout);

        return $app;
    }
}
