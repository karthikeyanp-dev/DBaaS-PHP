<?php

// The front door of the website, in the document root (public_html/). It knows only where the dbaas folder is; that
// one line is set at install. current.php there says which release runs and where the data folder is.
// See BUILD-PLAN.md, "Folders on the cPanel host", and app/Support/HostLayout.php.

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

$dbaas = dirname(__DIR__).'/dbaas';

define('LARAVEL_START', microtime(true));

if (is_file($dbaas.'/current.php')) {
    $site = require $dbaas.'/current.php';
    $name = is_array($site) ? ($site['release'] ?? null) : null;
    $data = is_array($site) ? ($site['data'] ?? null) : null;

    if (! is_string($name) || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name) !== 1 || ! is_string($data)
        || ! is_file($dbaas.'/releases/'.$name.'/vendor/autoload.php')) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        header('Retry-After: 60');
        exit("The website is being set up. Please try again in a minute.\n");
    }

    $release = $dbaas.'/releases/'.$name;
    $maintenance = $data.'/storage/framework/maintenance.php';
} elseif (is_file(dirname(__DIR__).'/vendor/autoload.php')) {
    // A plain checkout, as in CI: Laravel's usual folders.
    $release = dirname(__DIR__);
    $maintenance = $release.'/storage/framework/maintenance.php';
} else {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit("The website is not set up yet.\n");
}

// Maintenance mode, as in Laravel's own index.php, but from the data folder.
if (file_exists($maintenance)) {
    require $maintenance;
}

require $release.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $release.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
