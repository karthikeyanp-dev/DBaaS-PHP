<?php

use App\Cms\Documents;
use App\Cms\PageCache;
use App\Cms\Seo;
use App\Media\MediaFolders;
use App\Media\MediaLibrary;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

/*
| What a page tells search engines and the sites it is shared on (docs/site-behaviour.md, "Pages, breadcrumbs and
| SEO"), robots.txt, sitemap.xml and the security headers ("Response headers").
*/

beforeEach(function () {
    MediaFiles::useTemporaryFolders();
    config(['app.url' => 'https://www.example.co.uk', 'site.env' => 'staging']);
});
afterEach(fn () => MediaFiles::removeTemporaryFolders());

/** @return array<string, mixed> page content with its own words */
function pageWith(array $hero = [], array $seo = []): array
{
    $content = Pages::content();
    $content['hero'] = [...$content['hero'], ...$hero];
    $content['seo'] = [...($content['seo'] ?? []), ...$seo];

    return $content;
}

/** @return list<string> the values of the meta tags with this property or name */
function metaOf(string $html, string $key): array
{
    preg_match_all('/<meta (?:property|name)="'.preg_quote($key, '/').'" content="([^"]*)"/', $html, $found);

    return array_map(fn (string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5), $found[1]);
}

it('takes the title and description of the page, else its name and introduction, else the company details', function () {
    Pages::siteParts();
    Pages::make('own', live: true, content: pageWith(seo: ['title' => 'Our own title', 'description' => 'Our own description.']));
    Pages::make('plain', live: true, content: pageWith(['lead' => '']));
    Pages::make('home', live: true, content: pageWith(['lead' => str_repeat('A short sentence here. ', 5).'And a last one that is far too long to fit in the description any more.']));

    $own = (string) $this->get('/own')->getContent();
    expect($own)->toContain('<title>Our own title</title>')
        ->and(metaOf($own, 'description'))->toBe(['Our own description.']);

    $plain = (string) $this->get('/plain')->getContent();
    expect($plain)->toContain('<title>Home | DBaaS Ltd</title>')
        ->and(metaOf($plain, 'description'))->toBe(['IT and digital services.']);

    // Whole sentences up to 160 characters.
    expect(metaOf((string) $this->get('/')->getContent(), 'description'))->toBe([trim(str_repeat('A short sentence here. ', 5))]);
});

it('cuts a first sentence that is too long at a space', function () {
    $sentence = str_repeat('word ', 40).'end.';

    expect(Seo::sentences($sentence))->toEndWith('word…')
        ->and(mb_strlen(Seo::sentences($sentence)))->toBeLessThanOrEqual(Seo::DESCRIPTION_LENGTH)
        ->and(Seo::sentences('Short.'))->toBe('Short.');
});

it('describes a policy by its first paragraph that is long enough', function () {
    Pages::siteParts();
    $long = 'This policy explains how we collect, use and protect the personal data of our clients and visitors.';
    Pages::make('privacy', live: true, kind: 'policy', content: Documents::get('policy')->create([
        'title' => 'Privacy policy',
        'body' => [
            ['type' => 'paragraph', 'content' => [['text' => 'Last updated.']]],
            ['type' => 'paragraph', 'content' => [['text' => $long]]],
        ],
    ]));

    expect(metaOf((string) $this->get('/privacy')->getContent(), 'description'))->toBe([$long]);
});

it('gives every page a canonical address, Open Graph tags and the company as schema.org data', function () {
    Pages::siteParts();
    Pages::make('Software-services', live: true, content: pageWith());

    $html = (string) $this->get('/Software-services')->getContent();

    expect($html)->toContain('<link rel="canonical" href="https://www.example.co.uk/Software-services">')
        ->and(metaOf($html, 'og:url'))->toBe(['https://www.example.co.uk/Software-services'])
        ->and(metaOf($html, 'og:locale'))->toBe(['en_GB'])
        ->and(metaOf($html, 'og:type'))->toBe(['website'])
        ->and(metaOf($html, 'og:site_name'))->toBe(['DBaaS Ltd'])
        ->and(metaOf($html, 'og:title'))->toBe(['Home | DBaaS Ltd'])
        ->and(metaOf($html, 'og:image'))->toBe([]);

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $script);
    $organization = json_decode($script[1] ?? '', true);
    expect($organization)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'DBaaS Ltd',
        'url' => 'https://www.example.co.uk/',
        'email' => 'admin@dbaasltd.com',
        'telephone' => '+44 7480 080202',
        'sameAs' => ['https://www.linkedin.com/company/dbaasltd-uk'],
    ])->and($organization['address'] ?? null)->toMatchArray(['@type' => 'PostalAddress', 'addressLocality' => 'Wolverhampton', 'postalCode' => 'WV2 4AG']);
});

it('keeps a closing script tag in the company details from ending the schema.org data', function () {
    $parts = Pages::siteParts();
    $parts['site']->published = [...$parts['site']->published, 'companyName' => 'DBaaS </script><script>alert(1)</script>'];
    $parts['site']->save();
    Pages::make(live: true, content: pageWith());

    $html = (string) $this->get('/')->getContent();

    expect($html)->not->toContain('</script><script>alert(1)')
        ->and(substr_count($html, '<script type="application/ld+json">'))->toBe(1);
});

it('keeps every page out of search engines unless the website is in production', function () {
    Pages::siteParts();
    Pages::make(live: true, content: pageWith());

    $staging = $this->get('/');
    expect(metaOf((string) $staging->getContent(), 'robots'))->toBe(['noindex, nofollow'])
        ->and($staging->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow')
        ->and($staging->headers->has('Strict-Transport-Security'))->toBeFalse();

    config(['site.env' => 'production']);
    $production = $this->get('/');
    expect(metaOf((string) $production->getContent(), 'robots'))->toBe([])
        ->and($production->headers->has('X-Robots-Tag'))->toBeFalse()
        ->and($production->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000');

    // The search page is never kept, and has no canonical address.
    $search = (string) $this->get('/search?q=cloud')->getContent();
    expect(metaOf($search, 'robots'))->toBe(['noindex'])->and($search)->not->toContain('rel="canonical"');
});

it('shares the page picture as a JPEG of 1280 px at most, made once beside the WebP', function () {
    Pages::siteParts();
    $library = app(MediaLibrary::class);
    $picture = $library->store(MediaFiles::write('servers.png', MediaFiles::png(2000, 1000, seeThrough: true)), 'servers.png', ['alt' => 'Servers in a row'])->media;
    Pages::make(live: true, content: pageWith(['beside' => 'image', 'image' => ['file' => $picture->id]]));

    $html = (string) $this->get('/')->getContent();
    [$url] = metaOf($html, 'og:image');

    expect($url)->toStartWith("https://www.example.co.uk/media/{$picture->id}/1/")->toEndWith('-1280.jpg')
        ->and(metaOf($html, 'og:image:width'))->toBe(['1280'])
        ->and(metaOf($html, 'og:image:height'))->toBe(['640'])
        ->and(metaOf($html, 'og:image:alt'))->toBe(['Servers in a row'])
        ->and(metaOf($html, 'twitter:card'))->toBe(['summary_large_image']);

    $file = MediaFolders::publicRoot().substr($url, strlen('https://www.example.co.uk/media'));
    expect(getimagesize($file))->toMatchArray([0 => 1280, 1 => 640, 'mime' => 'image/jpeg']);

    // Made once: the next page uses the file that is there.
    $made = filemtime($file);
    touch($file, $made - 100);
    $this->get('/');
    expect(filemtime($file))->toBe($made - 100);
});

it('shares the picture of the company details when the page has none, and never a drawing', function () {
    $parts = Pages::siteParts();
    $library = app(MediaLibrary::class);
    $drawing = $library->store(MediaFiles::write('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="50"><rect width="100" height="50"/></svg>'), 'logo.svg')->media;
    $photo = $library->store(MediaFiles::write('office.jpg', MediaFiles::jpeg(800, 600)), 'office.jpg')->media;
    $parts['site']->published = [...$parts['site']->published, 'seo' => [...$parts['site']->published['seo'], 'image' => ['file' => $photo->id]]];
    $parts['site']->save();
    Pages::make(live: true, content: pageWith(seo: ['image' => ['file' => $drawing->id]]));

    [$url] = metaOf((string) $this->get('/')->getContent(), 'og:image');

    expect($url)->toStartWith("https://www.example.co.uk/media/{$photo->id}/1/")->toEndWith('-800.jpg');
});

it('makes the tab icon a square PNG of 48 px', function () {
    $parts = Pages::siteParts();
    $icon = app(MediaLibrary::class)->store(MediaFiles::write('icon.png', MediaFiles::png(56, 40)), 'icon.png')->media;
    $parts['site']->published = [...$parts['site']->published, 'browserIcon' => ['file' => $icon->id]];
    $parts['site']->save();
    Pages::make(live: true, content: pageWith());

    preg_match('#<link rel="icon" type="image/png" sizes="48x48" href="([^"]+)">#', (string) $this->get('/')->getContent(), $link);

    expect($link[1] ?? null)->toStartWith("/media/{$icon->id}/1/")->toEndWith('-icon.png')
        ->and(getimagesize(MediaFolders::publicRoot().substr($link[1], strlen('/media'))))->toMatchArray([0 => 48, 1 => 48, 'mime' => 'image/png']);
});

it('tells search engines to keep out of everything unless the website is in production', function () {
    $staging = $this->get('/robots.txt')->assertOk();
    expect($staging->getContent())->toBe("User-agent: *\nDisallow: /\n")
        ->and($staging->headers->get('Content-Type'))->toBe('text/plain; charset=UTF-8');

    config(['site.env' => 'production']);
    expect($this->get('/robots.txt')->getContent())->toBe("User-agent: *\nDisallow: /admin\n\nSitemap: https://www.example.co.uk/sitemap.xml\n");
});

it('lists every live page, service and policy in the sitemap, at its exact address', function () {
    Pages::siteParts();
    Pages::make(live: true);
    Pages::make('Software-services', live: true);
    Pages::make('draft-only');
    $gone = Pages::make('gone', live: true);
    $gone->deleted_at = now();
    $gone->save();

    $response = $this->get('/sitemap.xml')->assertOk();
    $xml = simplexml_load_string((string) $response->getContent());
    $addresses = [];
    foreach ($xml->url ?? [] as $url) {
        $addresses[] = (string) $url->loc;
    }

    expect($response->headers->get('Content-Type'))->toBe('application/xml; charset=UTF-8')
        ->and($addresses)->toEqualCanonicalizing(['https://www.example.co.uk/', 'https://www.example.co.uk/Software-services']);
});

it('sends the security headers with every answer, and keeps a stricter one of its own', function () {
    Pages::siteParts();
    Pages::make(live: true, content: pageWith());

    foreach (['/', '/no-such-page', '/admin/login'] as $address) {
        $headers = $this->get($address)->headers;
        expect($headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
            ->and($headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
            ->and($headers->get('Permissions-Policy'))->toBe('camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->and($headers->get('Content-Security-Policy'))->toBe("base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'");
    }
});

it('gives cached pages the same headers through the rules of the cache folder', function () {
    PageCache::prepare();
    $rules = (string) file_get_contents(PageCache::root().'/.htaccess');

    expect($rules)->toBe(PageCache::rules())
        ->toContain('Header set X-Frame-Options "SAMEORIGIN"')
        ->toContain('Header set X-Robots-Tag "noindex, nofollow"')
        ->not->toContain('Strict-Transport-Security');

    config(['site.env' => 'production']);
    PageCache::prepare();
    expect((string) file_get_contents(PageCache::root().'/.htaccess'))
        ->toContain('Header set Strict-Transport-Security "max-age=31536000"')
        ->not->toContain('X-Robots-Tag');
});
