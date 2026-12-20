<?php

use App\Forms\Turnstile;
use App\Forms\VisitorAddress;
use App\Models\Submission;
use Illuminate\Http\Client\Request as SentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\Support\Forms;
use Tests\Support\MediaFiles;

// What protects the public forms, which carry no session token: the rate limit by visitor address and Cloudflare
// Turnstile, which fails closed (docs/site-behaviour.md, "Visitor address and rate limit", "Turnstile").

beforeEach(function () {
    MediaFiles::useTemporaryFolders();
    Http::preventStrayRequests();
});
afterEach(fn () => MediaFiles::removeTemporaryFolders());

const SENT_BY_SCRIPT = ['Sec-Fetch-Site' => 'same-origin', 'Accept' => 'application/json'];

function sendFrom(string $address, array $answers = []): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $address])
        ->post('/contact', [...Forms::answers(), ...$answers], SENT_BY_SCRIPT);
}

function withTurnstile(): void
{
    config(['site.turnstile.site_key' => '1x00000000000000000000AA', 'site.turnstile.secret_key' => 'secret-key']);
}

it('takes five forms from one address in ten minutes, and counts only those whose fields were right', function () {
    Forms::page();

    sendFrom('203.0.113.5', ['email' => 'wrong'])->assertStatus(422);
    foreach (range(1, 5) as $form) {
        sendFrom('203.0.113.5')->assertOk();
    }
    sendFrom('203.0.113.5')->assertStatus(429)->assertExactJson(['done' => false, 'reason' => 'rateLimit']);
    // Its own mistakes are still named: the limit comes after them.
    sendFrom('203.0.113.5', ['email' => 'wrong'])->assertStatus(422)->assertJsonPath('problems.email', fn (string $words) => $words !== '');
    sendFrom('198.51.100.7')->assertOk();

    $this->travel(601)->seconds();
    sendFrom('203.0.113.5')->assertOk();

    expect(Submission::query()->count())->toBe(7);
});

it('says so on the page when the limit is reached without JavaScript, and keeps what was typed', function () {
    Forms::page();
    foreach (range(1, 5) as $form) {
        sendFrom('203.0.113.5');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->post('/contact', Forms::answers(), ['Sec-Fetch-Site' => 'same-origin'])
        ->assertStatus(429)
        ->assertSee('You have sent several forms in a short time.')
        ->assertSee('value="Ada"', false)
        ->assertSee('href="mailto:admin@dbaasltd.com"', false);
});

it('counts an IPv6 address by its first 64 bits', function () {
    Forms::page();
    foreach (range(1, 5) as $form) {
        sendFrom("2001:db8:1:2::{$form}")->assertOk();
    }

    sendFrom('2001:db8:1:2:ffff:ffff:ffff:ffff')->assertStatus(429);
    sendFrom('2001:db8:1:3::1')->assertOk();
});

it('reads the address the web server saw, or the last entry of the header a proxy is set to send', function () {
    $request = fn (array $server): Request => Request::create('/contact', 'POST', server: $server);

    expect(VisitorAddress::of($request(['REMOTE_ADDR' => '203.0.113.5', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'])))->toBe('203.0.113.5')
        ->and(VisitorAddress::of($request(['REMOTE_ADDR' => '::ffff:203.0.113.5'])))->toBe('203.0.113.5')
        ->and(VisitorAddress::of($request(['REMOTE_ADDR' => '2001:db8:a:b:c:d:e:f'])))->toBe('2001:db8:a:b::/64');

    config(['site.client_ip_header' => 'CF-Connecting-IP']);
    expect(VisitorAddress::of($request(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_CF_CONNECTING_IP' => '203.0.113.9'])))->toBe('203.0.113.9');

    config(['site.client_ip_header' => 'X-Forwarded-For']);
    // A visitor can write the first entries themselves; the last is the one the proxy added.
    expect(VisitorAddress::of($request(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 203.0.113.9'])))->toBe('203.0.113.9')
        ->and(VisitorAddress::of($request(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '[2001:db8:a:b::1]:443'])))->toBe('2001:db8:a:b::/64');
});

it('lets every visitor share one limit when no address can be read, and logs that once a day', function () {
    Log::spy();
    config(['site.client_ip_header' => 'CF-Connecting-IP']);
    $request = Request::create('/contact', 'POST', server: ['REMOTE_ADDR' => '203.0.113.5']);

    expect(VisitorAddress::of($request))->toBe(VisitorAddress::UNKNOWN)
        ->and(VisitorAddress::of($request))->toBe(VisitorAddress::UNKNOWN);

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'CLIENT_IP_HEADER'));
});

it('asks Cloudflare about the token, without the visitor address, and takes the form on a clear yes', function () {
    withTurnstile();
    Http::fake([Turnstile::VERIFY => Http::response(['success' => true])]);
    Forms::page();

    sendFrom('203.0.113.5', ['cf-turnstile-response' => 'token-from-the-page'])->assertOk();

    Http::assertSent(fn (SentRequest $request): bool => $request->url() === Turnstile::VERIFY
        && $request->data() === ['secret' => 'secret-key', 'response' => 'token-from-the-page']);
    expect(Submission::query()->count())->toBe(1);
});

it('refuses the form, as spam, on anything but a clear yes from Cloudflare', function (Closure $answer) {
    withTurnstile();
    Http::fake([Turnstile::VERIFY => $answer]);
    Forms::page();

    sendFrom('203.0.113.5', ['cf-turnstile-response' => 'token'])->assertStatus(422)->assertExactJson(['done' => false, 'reason' => 'spam']);

    expect(Submission::query()->count())->toBe(0);
})->with([
    'no' => fn () => fn () => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
    'yes as a word' => fn () => fn () => Http::response(['success' => 'true']),
    'an error' => fn () => fn () => Http::response('Bad gateway', 502),
    'not JSON' => fn () => fn () => Http::response('<html>'),
    'no answer in time' => fn () => Http::failedConnection('Timed out after 5 seconds'),
]);

it('does not ask Cloudflare about a missing or overlong token', function (string $token) {
    withTurnstile();
    Http::fake();
    Forms::page();

    sendFrom('203.0.113.5', ['cf-turnstile-response' => $token])->assertStatus(422)->assertJsonPath('reason', 'spam');

    Http::assertNothingSent();
})->with(['missing' => '', 'overlong' => fn () => str_repeat('a', 2049)]);

it('asks Cloudflare only once the fields are right and the limit allows it', function () {
    withTurnstile();
    Http::fake([Turnstile::VERIFY => Http::response(['success' => true])]);
    Forms::page();

    sendFrom('203.0.113.5', ['email' => 'wrong', 'cf-turnstile-response' => 'token'])->assertStatus(422);
    Http::assertNothingSent();

    foreach (range(1, 5) as $form) {
        sendFrom('203.0.113.5', ['cf-turnstile-response' => 'token'])->assertOk();
    }
    sendFrom('203.0.113.5', ['cf-turnstile-response' => 'token'])->assertStatus(429);
    Http::assertSentCount(5);
});

it('logs a secret key that Cloudflare refuses, and refuses the form', function () {
    Log::spy();
    withTurnstile();
    Http::fake([Turnstile::VERIFY => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']])]);

    expect(Turnstile::passes('token'))->toBeFalse();

    Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message): bool => str_contains($message, 'invalid-input-secret'));
});

it('without a secret key, takes forms outside production and refuses every one on the live site', function () {
    Log::spy();
    Http::fake();

    config(['site.env' => 'staging']);
    expect(Turnstile::passes(''))->toBeTrue();

    config(['site.env' => 'production']);
    expect(Turnstile::passes('token'))->toBeFalse();

    Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message): bool => str_contains($message, 'TURNSTILE_SECRET_KEY'));
    Http::assertNothingSent();
});

it('wants both keys: with a secret and no site key, the page cannot ask for the check and every form is refused', function () {
    Log::spy();
    Http::fake();
    config(['site.turnstile.secret_key' => 'secret-key', 'site.turnstile.site_key' => '']);

    expect(Turnstile::siteKey())->toBeNull()->and(Turnstile::passes('token'))->toBeFalse();

    config(['site.turnstile.secret_key' => '', 'site.turnstile.site_key' => '1x00000000000000000000AA']);
    expect(Turnstile::siteKey())->toBeNull();
});

it('puts the site key on the page only when Turnstile is set up, with a note for browsers without JavaScript', function () {
    Forms::page();

    $this->get('/contact')->assertOk()->assertDontSee('data-turnstile', false)->assertDontSee('<noscript>', false);

    // A page kept before the keys were set does not have the key: setting them means emptying the page cache.
    withTurnstile();
    $this->get('/contact')->assertOk()
        ->assertSee('<div data-turnstile="1x00000000000000000000AA" class="empty:hidden"></div>', false)
        ->assertSee('To send this form, please turn on JavaScript in your browser, or contact us directly.');
});
