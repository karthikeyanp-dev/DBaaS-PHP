<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\HostLayout;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 0: a developer page that shows the site reading its database through the host's folder layout, at
 * /host-check since the home page took over "/" in Phase 2. It exists only where APP_ENV is local or testing.
 */
class HostCheckController extends Controller
{
    public function __invoke(): Response
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        $connection = DB::connection();
        $version = DB::selectOne('select version() as version');
        $tables = Schema::getTableListing(schema: $connection->getDatabaseName(), schemaQualified: false);

        return response()->view('dev.host-check', [
            'layout' => app()->bound(HostLayout::class) ? app(HostLayout::class) : null,
            'paths' => [
                'Code (base path)' => base_path(),
                'Storage' => storage_path(),
                '.env' => app()->environmentFilePath(),
                'Document root (public path)' => public_path(),
            ],
            'database' => [
                'Connection' => $connection->getName(),
                'Driver' => $connection->getDriverName(),
                'Server version' => is_object($version) && isset($version->version) ? (string) $version->version : 'unknown',
                'Database' => $connection->getDatabaseName(),
                'Tables' => count($tables),
                'Migrations run' => Schema::hasTable('migrations') ? DB::table('migrations')->count() : 0,
            ],
            'php' => PHP_VERSION,
        ]);
    }
}
