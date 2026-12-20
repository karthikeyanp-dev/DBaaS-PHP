<?php

use App\Support\HostLayout;

// Phase 0: a page reads the database. On the developer computer it does so through the host's folder layout.

it('reads the database', function () {
    $this->get('/host-check')
        ->assertOk()
        ->assertSee('Host layout check')
        ->assertSee(config('database.default'))
        ->assertSee('dbaas_test');
});

it('shows the folders of the host layout when it runs in one', function () {
    $response = $this->get('/host-check');

    app()->bound(HostLayout::class)
        ? $response->assertSee('/dbaas/data/storage')->assertSee('current.php')
        : $response->assertSee('plain checkout');
});

it('sets no cookies on a public page', function () {
    $response = $this->get('/host-check');

    expect($response->headers->getCookies())->toBe([])
        ->and($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('exists only for local work', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/host-check')->assertNotFound();
});
