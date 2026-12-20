<?php

use App\Models\Document;
use App\Models\Media;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

/*
| Phase 2's proof content (cms:proof-content) and the browser-test site's reset (e2e:reset), developer computer only.
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

it('fills an empty site with the home page of the prepared content, live', function () {
    $this->artisan('cms:proof-content')->assertSuccessful();

    $pages = Document::query()->pluck('live_slug')->sort()->values()->all();
    expect($pages)->toBe(['contact', 'get-quote', 'home'])
        ->and(Media::query()->count())->toBe(2)
        ->and(Media::query()->pluck('kind')->sort()->values()->all())->toBe(['image', 'video']);

    $home = Document::query()->where('live_slug', 'home')->firstOrFail();
    expect(array_column($home->published['sections'], 'type'))->toBe(['cardsGrid', 'cta'])
        ->and($home->published['hero']['beside'])->toBe('video')
        ->and($home->draft_version)->toBe($home->published_version);

    $this->get('/')->assertOk()
        ->assertSee('Tech powerhouse.')
        ->assertSee('Core operational principles')
        ->assertSee('href="/get-quote"', false);
    $this->get('/contact')->assertOk();
});

it('never fills a site that has pages already', function () {
    Pages::make(live: true);

    $this->artisan('cms:proof-content')->assertFailed();

    expect(Document::query()->count())->toBe(1)->and(Media::query()->count())->toBe(0);
});

it('refuses to run anywhere but the developer computer', function () {
    app()['env'] = 'production';

    expect(fn () => $this->artisan('cms:proof-content'))->toThrow(RuntimeException::class);
    expect(Document::query()->count())->toBe(0);
});

it('refuses to reset any database whose name does not end in _e2e', function () {
    app()['env'] = 'local';
    Pages::make(live: true);

    expect(fn () => $this->artisan('e2e:reset'))->toThrow(RuntimeException::class, "refuses the database 'dbaas_test'");
    expect(Document::query()->count())->toBe(1);
});
