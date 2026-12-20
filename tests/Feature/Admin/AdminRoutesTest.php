<?php

use App\Auth\CodeStep;
use App\Http\Middleware\EndStaleSessions;
use App\Models\Document;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Support\Enquiries;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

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
    'admin/editor',
    'admin/editor/canvas',
    'admin/editor/changes',
    'admin/editor/pictures',
    'admin/editor/save',
    'admin/editor/publish',
    'admin/editor/upload',
];

// Admin addresses for admins only. Every admin address is in one of these lists.
const FOR_ADMINS = [
    'admin/people',
    'admin/enquiries',
    'admin/enquiries/{record}',
    'admin/enquiries/{submission}/file',
];

// Addresses that need a page or an enquiry to open: {doc} is the page of the test, {enquiry} its CV enquiry.
const EXAMPLES = [
    'admin/editor' => '/admin/editor?page=home',
    'admin/editor/canvas' => '/admin/editor/canvas?doc={doc}',
    'admin/editor/changes' => '/admin/editor/changes?doc={doc}',
    'admin/enquiries/{record}' => '/admin/enquiries/{enquiry}',
    'admin/enquiries/{submission}/file' => '/admin/enquiries/{enquiry}/file',
];

beforeEach(function () {
    Pages::make(live: true);
    MediaFiles::useTemporaryFolders();
    Enquiries::cv();
});
afterEach(fn () => MediaFiles::removeTemporaryFolders());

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
 * The addresses behind the sign-in, as [method, URL] to open.
 *
 * @return list<array{0: string, 1: string}>
 */
function guardedAddresses(): array
{
    $addresses = [];
    $document = (string) Document::query()->value('id');
    $enquiry = (string) Submission::query()->value('id');

    foreach (adminRoutes() as $route) {
        if (in_array($route->uri(), [...OPEN_ADDRESSES, ...SIGNED_IN_ONLY], true)) {
            continue;
        }

        $method = in_array('GET', $route->methods(), true) ? 'GET' : 'POST';
        expect($method === 'GET' || in_array('POST', $route->methods(), true))->toBeTrue("Add a walk for {$route->uri()}: it is neither GET nor POST.");
        expect($route->parameterNames() === [] || isset(EXAMPLES[$route->uri()]))->toBeTrue("Add an example address for {$route->uri()}: it has parameters.");

        $addresses[] = [$method, str_replace(['{doc}', '{enquiry}'], [$document, $enquiry], EXAMPLES[$route->uri()] ?? '/'.$route->uri())];
    }

    return $addresses;
}

/** Opens an address as a page (GET) or as the editor calls its JSON addresses (POST). */
function walk(string $method, string $address): TestResponse
{
    return $method === 'GET' ? test()->get($address) : test()->postJson($address, []);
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
    $known = [...OPEN_ADDRESSES, ...SIGNED_IN_ONLY, ...FOR_EDITORS, ...FOR_ADMINS];

    foreach (adminRoutes() as $route) {
        expect(in_array($route->uri(), $known, true))->toBeTrue("Decide who may open {$route->uri()} and list it in this test.");
    }

    expect(guardedAddresses())->not->toBeEmpty();
});

it('sends people who are signed out to sign in', function () {
    foreach (guardedAddresses() as [$method, $address]) {
        $method === 'GET' ? walk($method, $address)->assertRedirect('/admin/login') : walk($method, $address)->assertUnauthorized();
    }
});

it('signs switched-off people out, editors and admins alike', function () {
    $editor = User::factory()->editor()->switchedOff()->create();
    $admin = User::factory()->admin()->withApp()->switchedOff()->create();

    foreach (guardedAddresses() as [$method, $address]) {
        foreach ([$editor, $admin] as $person) {
            signIn($person);
            $method === 'GET' ? walk($method, $address)->assertRedirect('/admin/login') : walk($method, $address)->assertUnauthorized();
            $this->assertGuest();
        }
    }
});

it('signs out an admin whose session has not entered a code', function () {
    $admin = User::factory()->admin()->withApp()->create();

    foreach (guardedAddresses() as [$method, $address]) {
        signIn($admin, withCode: false);
        $method === 'GET' ? walk($method, $address)->assertRedirect('/admin/login') : walk($method, $address)->assertForbidden();
        $this->assertGuest();
    }
});

it('sends an admin without an app to set one up', function () {
    $admin = User::factory()->admin()->create();
    signIn($admin, withCode: false);

    foreach (guardedAddresses() as [$method, $address]) {
        $method === 'GET'
            ? walk($method, $address)->assertRedirect('/admin/multi-factor-authentication/set-up')
            : walk($method, $address)->assertForbidden();
    }

    $this->get('/admin/multi-factor-authentication/set-up')->assertOk();
});

it('lets an editor open only the editors\' addresses', function () {
    $editor = User::factory()->editor()->create();
    signIn($editor);

    foreach (guardedAddresses() as [$method, $address]) {
        $response = walk($method, $address);
        $uri = ltrim((string) parse_url($address, PHP_URL_PATH), '/');

        if (! in_array($uri, FOR_EDITORS, true)) {
            $response->assertForbidden();
        } elseif ($method === 'GET') {
            $response->assertOk();
        } else {
            // Let in: what is refused now is the empty request itself.
            $response->assertUnprocessable();
        }
    }
});

it('lets an admin with a finished code open every admin address', function () {
    $admin = User::factory()->admin()->withApp()->create();
    signIn($admin);

    foreach (guardedAddresses() as [$method, $address]) {
        $method === 'GET' ? walk($method, $address)->assertOk() : walk($method, $address)->assertUnprocessable();
    }
});
