<?php

use App\Cms\CookieNotice;
use App\Cms\Draw;
use App\Models\Document;
use Tests\Support\Pages;

/*
| The cookie notice (docs/site-behaviour.md, "Header, footer and cookies"): drawn hidden on every public page, the same
| for everyone, and only when a visitor could choose freely. What it does in the browser is in tests/e2e/cookies.spec.ts.
*/

/** @return array<string, mixed> the cookie words of the prepared content */
function cookieWords(): array
{
    return [
        'heading' => 'Cookies on this site',
        'body' => 'We use essential cookies to make this site work.',
        'acceptLabel' => 'Accept all',
        'rejectLabel' => 'Reject all',
        'settingsLabel' => 'Choose cookies',
        'policyLink' => ['to' => '/privacy-policy', 'label' => 'Privacy policy'],
        'footerLabel' => 'Cookie settings',
        'choicesHeading' => 'Your cookie choices',
        'choicesBody' => 'Essential cookies are always on.',
        'saveLabel' => 'Save my choice',
        'closeLabel' => 'Close',
        'alwaysOnLabel' => 'Always on',
        'necessary' => ['name' => 'Essential cookies', 'description' => 'Needed for the site to work.'],
        'analytics' => ['name' => 'Analytics', 'description' => 'How visitors use the site.'],
        'functional' => ['name' => 'Extra features', 'description' => 'Extras such as live chat.'],
    ];
}

/** @param  array<string, mixed>  $words */
function siteWithCookies(array $words): void
{
    $site = Pages::siteParts()['site'];
    $site->published = [...($site->published ?? []), 'cookies' => $words];
    $site->save();
    Pages::make(live: true);
}

it('draws the notice hidden on every page, with both answers alike, and a footer link that waits for the script', function () {
    siteWithCookies(cookieWords());

    $response = $this->get('/')->assertOk();
    $html = (string) $response->getContent();

    expect($html)->toMatch('/<section id="cookie-notice" aria-labelledby="cookie-notice-heading" data-kinds="analytics functional" hidden/')
        ->toContain('Cookies on this site')
        ->toContain('<a href="/privacy-policy"')
        ->toContain('id="cookie-choices"')
        ->toContain('name="analytics"')
        ->toContain('name="functional"')
        ->toContain('Always on')
        ->toMatch('/<li hidden data-cookie-settings>\s*<button type="button"[^>]*>Cookie settings<\/button>/');

    preg_match('/data-cookies="accept" class="([^"]+)"/', $html, $accept);
    preg_match('/data-cookies="reject" class="([^"]+)"/', $html, $reject);
    expect($accept[1] ?? null)->not->toBeNull()->toBe($reject[1] ?? null);

    // The page sets no cookie of its own: the visitor's choice is set in the browser.
    expect($response->headers->getCookies())->toBe([]);
});

it('offers only the kinds that have a name', function () {
    $words = cookieWords();
    $words['functional']['name'] = '';
    siteWithCookies($words);

    $this->get('/')->assertOk()
        ->assertSee('data-kinds="analytics"', escape: false)
        ->assertDontSee('name="functional"', escape: false);
});

it('leaves the notice and the footer link out when a visitor could not choose freely', function (array $changes) {
    $words = cookieWords();
    foreach ($changes as $path => $value) {
        data_set($words, $path, $value);
    }
    siteWithCookies($words);

    $this->get('/')->assertOk()
        ->assertDontSee('cookie-notice')
        ->assertDontSee('data-cookie-settings', escape: false);
})->with([
    'no heading' => [['heading' => ' ']],
    'no reject button' => [['rejectLabel' => '']],
    'no footer link' => [['footerLabel' => '']],
    'no essential description' => [['necessary.description' => '']],
    'a named kind without a description' => [['analytics.description' => '']],
    'no optional kind' => [['analytics.name' => '', 'functional.name' => '']],
]);

it('does without the optional words', function () {
    $words = cookieWords();
    unset($words['policyLink'], $words['choicesBody'], $words['alwaysOnLabel']);

    $notice = CookieNotice::of(['cookies' => $words]);

    expect($notice)->not->toBeNull()
        ->and($notice)->toHaveKey('policy', null)
        ->and($notice['choicesBody'] ?? null)->toBe('')
        ->and($notice['alwaysOnLabel'] ?? null)->toBe('');
});

it('keeps the notice out of the editor', function () {
    siteWithCookies(cookieWords());
    $document = Document::query()->where('live_slug', 'home')->sole();

    expect(Draw::page($document, ['document' => $document->id]))->not->toContain('cookie-notice');
});
