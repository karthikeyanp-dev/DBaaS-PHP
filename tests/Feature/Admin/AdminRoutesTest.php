<?php

use App\Auth\CodeStep;
use App\Http\Middleware\EndStaleSessions;
use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/*
| Walks every admin address signed out, as a switched-off person, as an admin without a finished code or without an
| app, as an editor and as an admin (BUILD-PLAN.md, "Security"). A new admin address makes this test fail until it is
| listed below, so its rules are decided rather than assumed.
*/

// Open to everybody: signing in and resetting a password.
const OPEN_ADDRESSES = [
    'admin/login',
    'admin/password-reset/request',
    'admin/password-reset/reset',
];

// Signed in, but before the code step: setting up the app, and signing out.
const SIGNED_IN_ONLY = [
    'admin/multi-factor-authentication/set-up',
    'admin/logout',
];

// Admin addresses an editor may open. Every other one is for admins only.
const FOR_EDITORS = [
    'admin',
    'admin/pictures-and-files',
    'admin/pictures-and-files/upload',
];

/**
 * @return list<RouteDefinition>
 */
function adminRoutes(): array
{
    return array_values(array_filter(
        Route::getRoutes()->getRoutes(),
        fn (RouteDefinition $route): bool => $route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/'),
    ));
}

/**
 * The GET addresses behind the sign-in, as URLs to open.
 *
 * @return list<string>
 */
function guardedAddresses(): array
{
    $addresses = [];

    foreach (adminRoutes() as $route) {
        if (in_array($route->uri(), [...OPEN_ADDRESSES, ...SIGNED_IN_ONLY], true)) {
            continue;
        }

        expect(in_array('GET', $route->methods(), true))->toBeTrue("Add a walk for {$route->uri()}: it is not a GET address.");
        expect($route->parameterNames())->toBe([], "Add an example address for {$route->uri()}: it has parameters.");

        $addresses[] = '/'.$route->uri();
    }

    return $addresses;
}

function signIn(User $person, bool $withCode = true): void
{
    test()->actingAs($person);
    $session = app('session')->driver();
    EndStaleSessions::start($session);

    if ($withCode) {
        CodeStep::passed($session, $person);
    }
}

it('knows every admin address', function () {
    $known = [...OPEN_ADDRESSES, ...SIGNED_IN_ONLY, ...FOR_EDITORS, 'admin/people'];

    foreach (adminRoutes() as $route) {
        expect(in_array($route->uri(), $known, true))->toBeTrue("Decide who may open {$route->uri()} and list it in this test.");
    }

    expect(guardedAddresses())->not->toBeEmpty();
});

it('sends people who are signed out to sign in', function () {
    foreach (guardedAddresses() as $address) {
        $this->get($address)->assertRedirect('/admin/login');
    }
});

it('signs switched-off people out, editors and admins alike', function () {
    $editor = User::factory()->editor()->switchedOff()->create();
    $admin = User::factory()->admin()->withApp()->switchedOff()->create();

    foreach (guardedAddresses() as $address) {
        foreach ([$editor, $admin] as $person) {
            signIn($person);
            $this->get($address)->assertRedirect('/admin/login');
            $this->assertGuest();
        }
    }
});

it('signs out an admin whose session has not entered a code', function () {
    $admin = User::factory()->admin()->withApp()->create();

    foreach (guardedAddresses() as $address) {
        signIn($admin, withCode: false);
        $this->get($address)->assertRedirect('/admin/login');
        $this->assertGuest();
    }
});

it('sends an admin without an app to set one up', function () {
    $admin = User::factory()->admin()->create();
    signIn($admin, withCode: false);

    foreach (guardedAddresses() as $address) {
        $this->get($address)->assertRedirect('/admin/multi-factor-authentication/set-up');
    }

    $this->get('/admin/multi-factor-authentication/set-up')->assertOk();
});

it('lets an editor open only the editors\' addresses', function () {
    $editor = User::factory()->editor()->create();
    signIn($editor);

    foreach (guardedAddresses() as $address) {
        $response = $this->get($address);

        in_array(ltrim($address, '/'), FOR_EDITORS, true) ? $response->assertOk() : $response->assertForbidden();
    }
});

it('lets an admin with a finished code open every admin address', function () {
    $admin = User::factory()->admin()->withApp()->create();
    signIn($admin);

    foreach (guardedAddresses() as $address) {
        $this->get($address)->assertOk();
    }
});
