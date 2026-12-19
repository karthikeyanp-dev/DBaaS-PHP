<?php

use App\Support\HostLayout;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;

beforeEach(function () {
    $this->home = sys_get_temp_dir().'/host-layout-'.bin2hex(random_bytes(4));
    $this->release = $this->home.'/dbaas/releases/2026-12-19-1';
    mkdir($this->release, 0777, true);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->home);
    Container::setInstance(null);
});

function writeCurrent(string $home, string $body): void
{
    file_put_contents($home.'/dbaas/current.php', "<?php\n\n".$body);
}

it('leaves a plain checkout alone', function () {
    expect(HostLayout::find($this->release))->toBeNull();
});

it('reads current.php beside the releases folder', function () {
    writeCurrent($this->home, "return ['release' => '2026-12-19-1', 'data' => __DIR__.'/data', 'public' => dirname(__DIR__).'/public_html'];");

    $layout = HostLayout::find($this->release);

    expect($layout)->not->toBeNull()
        ->and($layout->home)->toBe($this->home.'/dbaas')
        ->and($layout->currentRelease)->toBe('2026-12-19-1')
        ->and($layout->thisRelease)->toBe('2026-12-19-1')
        ->and($layout->data)->toBe($this->home.'/dbaas/data')
        ->and($layout->public)->toBe($this->home.'/public_html');
});

it('ignores a current.php when the code is not in a releases folder', function () {
    $elsewhere = $this->home.'/dbaas/other/2026-12-19-1';
    mkdir($elsewhere, 0777, true);
    writeCurrent($this->home, "return ['release' => '2026-12-19-1', 'data' => '/data', 'public' => '/public'];");

    expect(HostLayout::find($elsewhere))->toBeNull();
});

it('tells a release apart from the one current.php names, as during an update', function () {
    writeCurrent($this->home, "return ['release' => '2026-12-18-1', 'data' => '/data', 'public' => '/public'];");

    $layout = HostLayout::find($this->release);

    expect($layout?->currentRelease)->toBe('2026-12-18-1')
        ->and($layout?->thisRelease)->toBe('2026-12-19-1');
});

it('refuses a current.php that misses a setting', function (string $body) {
    writeCurrent($this->home, $body);

    HostLayout::find($this->release);
})->with([
    'no array' => "return 'dev';",
    'no release' => "return ['data' => '/data', 'public' => '/public'];",
    'empty data' => "return ['release' => 'dev', 'data' => '', 'public' => '/public'];",
    'no public' => "return ['release' => 'dev', 'data' => '/data'];",
])->throws(RuntimeException::class);

it('moves storage, .env and the public folder to where current.php says', function () {
    writeCurrent($this->home, "return ['release' => '2026-12-19-1', 'data' => __DIR__.'/data/', 'public' => dirname(__DIR__).'/public_html'];");

    $app = HostLayout::apply(new Application($this->release));

    expect($app->storagePath())->toBe($this->home.'/dbaas/data/storage')
        ->and($app->environmentFilePath())->toBe($this->home.'/dbaas/data/.env')
        ->and($app->publicPath())->toBe($this->home.'/public_html')
        ->and($app->bootstrapPath())->toBe($this->release.'/bootstrap')
        ->and($app->make(HostLayout::class)->currentRelease)->toBe('2026-12-19-1');
});

it('changes nothing in a plain checkout', function () {
    $app = HostLayout::apply(new Application($this->release));

    expect($app->storagePath())->toBe($this->release.'/storage')
        ->and($app->publicPath())->toBe($this->release.'/public')
        ->and($app->bound(HostLayout::class))->toBeFalse();
});
