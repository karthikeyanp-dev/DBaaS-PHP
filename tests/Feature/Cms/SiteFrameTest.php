<?php

use App\Cms\Draw;
use App\Cms\Ids;
use App\Cms\PageCache;
use App\Cms\Sections;
use App\Media\MediaLibrary;
use App\Models\Vacancy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

/*
| The frame of every page (header, footer, phone bar, breadcrumb), the policy page, and the addresses: every live page,
| service and policy in exact case, the redirects and the finished "Page not found" page.
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

/** A live hub page with a live service under it. */
function hubAndService(): array
{
    $hub = Pages::make('it-services', live: true, content: Pages::content() + ['title' => 'IT services']);
    $hubContent = $hub->published;
    $hubContent['title'] = 'IT services';
    $hub->draft = $hub->published = $hubContent;
    $hub->save();

    $service = Pages::document('service', [
        'title' => 'IT managed services',
        'parent' => $hub->id,
        'hero' => ['heading' => 'Managed IT support', 'variant' => 'tint', 'beside' => 'none'],
    ], 'it-managed-services');

    return [$hub, $service];
}

it('draws the header, footer and phone bar from the company details and the live menu', function () {
    [$hub, $service] = hubAndService();
    $draft = Pages::make('about');
    ['menu' => $menu] = Pages::siteParts(['IT services' => $hub->id, 'Managed IT' => $service->id, 'About' => $draft->id]);

    $html = $this->get('/it-managed-services')->assertOk()->assertCookieMissing('XSRF-TOKEN')->getContent();

    expect($html)
        // The skip link comes first, then the contact bar inside the header.
        ->toMatch('~<body>\s*<a href="#main"[^>]*>Skip to content</a>\s*<header class="contents">~')
        ->toContain('href="mailto:admin@dbaasltd.com"')
        ->toContain('href="tel:+447480080202"')
        ->toContain('Enquiries answered within 3 hours')
        ->toContain('aria-label="DBaaS Ltd Home"')
        // The menu: an item whose page is not live is left out; the page being drawn is marked.
        ->toContain('href="/it-services"')
        ->toMatch('~<a href="/it-managed-services"\s+aria-current="page"~')
        ->not->toContain('href="/about"')
        ->toContain('Get a quote')
        // The footer: the address on one line, the social networks by their names, column headings as h2.
        ->toContain('34 Snow Hill, Wolverhampton, WV2 4AG')
        ->toContain('>LinkedIn</a>')
        ->toMatch('~<h2 id="footer-[0-9A-Z]{26}"[^>]*>Company</h2>~')
        ->toContain('© 2026 DBaaS Limited.')
        // The phone bar: call us and the second button.
        ->toMatch('~<a href="tel:\+447480080202"[^>]*>Call us</a>~')
        ->toContain('<title>IT managed services | DBaaS Ltd</title>')
        ->toContain('<meta name="description" content="IT and digital services.">');

    // The editor sees the draft of the menu; visitors only what is published.
    $content = $menu->draft;
    $content['copyrightText'] = '© 2027 DBaaS Limited.';
    $menu->draft = $content;
    $menu->save();

    expect(Draw::page($service))->toContain('© 2026 DBaaS Limited.')
        ->and(Draw::page($service, ['document' => $service->id]))->toContain('© 2027 DBaaS Limited.');
});

it('leaves out the contact bar and the phone bar when a detail they need is missing', function () {
    Pages::make(live: true);
    ['site' => $site] = Pages::siteParts();
    $content = $site->published;
    unset($content['phoneLink']);
    $site->published = $content;
    $site->save();

    expect($this->get('/')->getContent())->not->toContain('Enquiries answered within 3 hours')->not->toContain('Call us');
});

it('says where a page is: home, the pages above it, then the page; a policy under Policies; nothing on the home page', function () {
    Pages::make(live: true);
    [, $service] = hubAndService();
    Pages::siteParts();
    $policy = Pages::document('policy', ['title' => 'GDPR policy', 'body' => [['type' => 'paragraph', 'content' => [['text' => 'Words.']]]]], 'gdpr-policy');

    $crumbs = fn (string $html): string => trim((string) preg_replace('~\s+~', ' ', strip_tags('<nav'.Str::betweenFirst($html, '<nav aria-label="You are here"', '</nav>'))));

    expect($crumbs($this->get('/it-managed-services')->getContent()))->toBe('Home / IT services / IT managed services')
        ->and($crumbs($this->get('/gdpr-policy')->getContent()))->toBe('Home / Policies / GDPR policy')
        ->and($this->get('/')->getContent())->not->toContain('aria-label="You are here"');
    expect(Draw::page($service))->toContain('<a href="/it-services"');
    expect($policy->fresh()?->live_slug)->toBe('gdpr-policy');
});

it('draws a policy in parts, with the list of its parts, the other policies and its PDF', function () {
    Pages::make(live: true);
    $pdf = app(MediaLibrary::class)->store(MediaFiles::write('gdpr.pdf', MediaFiles::pdf()), 'gdpr.pdf')->media->id;
    $heading = fn (string $words) => ['type' => 'heading', 'level' => 2, 'content' => [['text' => $words]]];
    $policy = Pages::document('policy', [
        'title' => 'GDPR policy',
        'eyebrow' => 'Data protection policy 2025 to 2026',
        'effectiveDate' => '2025-01-01',
        'owner' => 'Data Protection Officer',
        'pdf' => $pdf,
        'body' => [
            ['type' => 'paragraph', 'content' => [['text' => 'Before the parts.']]],
            $heading('1. Introduction and scope'),
            ['type' => 'paragraph', 'content' => [['text' => 'It applies to '], ['link' => ['document' => Ids::new()], 'runs' => [['text' => 'all of it', 'bold' => true]]], ['text' => '.']]],
            $heading('2. Definitions'),
            ['type' => 'list', 'ordered' => false, 'items' => [[['text' => 'Data']], [['text' => 'Subject']]]],
        ],
    ], 'gdpr-policy');
    $privacy = Pages::document('policy', ['title' => 'Privacy policy', 'body' => [['type' => 'paragraph', 'content' => [['text' => 'Words.']]]]], 'privacy-policy');
    Pages::siteParts(['GDPR policy' => $policy->id, 'Privacy policy' => $privacy->id]);
    Pages::document('wording', ['policy' => ['contents' => 'On this page', 'otherPolicies' => 'Other policies', 'effective' => 'Effective', 'owner' => 'Owner', 'download' => 'Download PDF']]);

    $html = $this->get('/gdpr-policy')->assertOk()->getContent();
    $others = Str::betweenFirst($html, 'id="policy-others"', '</nav>');

    expect($html)
        ->toContain('<h1 id="page-heading"')
        ->toMatch('~<dt[^>]*>Effective</dt>\s*<dd[^>]*>1 January 2025</dd>~')
        ->toContain('Download PDF')
        ->toContain('href="/media/'.$pdf.'/1/')
        ->toContain('href="#introduction-and-scope"')
        ->toMatch('~<h2 id="introduction-and-scope"[^>]*>\s*<span class="text-brand">1\.</span>\s*Introduction and scope~')
        // A link to a page that is not there keeps its words.
        ->toContain('It applies to <strong>all of it</strong>.')
        ->toContain('<li>Data</li>')
        ->and($others)->toContain('href="/privacy-policy"')->not->toContain('href="/gdpr-policy"');
});

it('serves every live page, service and policy at its address in exact case, and nothing else', function () {
    Pages::make(live: true);
    Pages::document('service', ['title' => 'Software licensing', 'hero' => ['heading' => 'Licences', 'variant' => 'tint', 'beside' => 'none']], 'Software-services');
    Pages::document('service', ['title' => 'Draft service', 'hero' => ['heading' => 'Not yet', 'variant' => 'tint', 'beside' => 'none']], 'draft-service', live: false);

    $this->get('/Software-services')->assertOk()->assertSee('Licences');
    $this->get('/software-services')->assertNotFound();
    $this->get('/draft-service')->assertNotFound();
    $this->get('/home')->assertNotFound();
    $this->get('/Software-services/more')->assertNotFound();
});

it('answers an old address with a 301 to where its page is now, keeping the query string', function () {
    Pages::make(live: true);
    $about = Pages::make('about', live: true);
    $gone = Pages::make('gone');
    DB::table('redirects')->insert([
        ['from_slug' => 'about-us', 'document_id' => $about->id, 'target' => null, 'reason' => 'import', 'created_at' => now(), 'updated_at' => now()],
        ['from_slug' => 'old-gone', 'document_id' => $gone->id, 'target' => null, 'reason' => 'import', 'created_at' => now(), 'updated_at' => now()],
        ['from_slug' => 'brochure', 'document_id' => null, 'target' => '/about?from=brochure', 'reason' => 'manual', 'created_at' => now(), 'updated_at' => now()],
        ['from_slug' => 'loop', 'document_id' => null, 'target' => '/loop', 'reason' => 'manual', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->get('/about-us')->assertStatus(301)->assertHeader('Location', '/about');
    $this->get('/about-us?utm_source=mail')->assertStatus(301)->assertHeader('Location', '/about?utm_source=mail');
    $this->get('/brochure?utm_source=mail')->assertStatus(301)->assertHeader('Location', '/about?from=brochure');
    $this->get('/About-us')->assertNotFound();
    // Its page is not live, or it would lead to itself: no redirect.
    $this->get('/old-gone')->assertNotFound();
    $this->get('/loop')->assertNotFound();

    expect(glob(PageCache::root().'/pages/*') ?: [])->toBe([]);
});

it('gives an unknown address the finished page with status 404, never cached, without cookies', function () {
    Pages::make(live: true);
    Pages::siteParts();

    $response = $this->get('/no-such-page')->assertNotFound()->assertHeader('Content-Type', 'text/html; charset=UTF-8');

    expect($response->headers->getCookies())->toBe([])
        ->and($response->getContent())
        ->toContain('<title>Page not found | DBaaS Ltd</title>')
        ->toContain('<h1 id="page-heading"')
        ->toContain('Go to the home page')
        ->toContain('34 Snow Hill')
        ->and(glob(PageCache::root().'/pages/*') ?: [])->toBe([]);

    $this->get('/a/b/c')->assertNotFound()->assertSee('Page not found');
});

it('never keeps a page with a job board in the cache, and leaves out the roles that have closed', function () {
    Pages::make(live: true);
    Pages::siteParts();
    Pages::document('wording', [
        'jobs' => ['openRolesOne' => '{count} open role', 'openRolesMany' => '{count} open roles', 'apply' => 'Apply now'],
        'forms' => ['cv' => ['fullName' => 'Full name', 'email' => 'Email', 'role' => 'Role', 'roleAny' => 'No specific role', 'cv' => 'CV']],
    ]);
    $content = Pages::content();
    $content['sections'][] = Sections::get('jobBoard')->create(['intro' => ['heading' => 'Open roles'], 'applyAnchor' => 'apply']);
    $content['sections'][] = Sections::get('form')->create(['formType' => 'cv', 'title' => 'Send us your CV', 'anchor' => 'apply']);
    Pages::make('careers', live: true, content: $content);

    foreach (['bid-writer' => ['Bid Writer', '2026-12-20'], 'designer' => ['Graphic Designer', null]] as $key => [$title, $closing]) {
        $vacancy = new Vacancy(['key' => $key, 'status' => 'open']);
        $vacancy->fillContent(['title' => $title, 'department' => 'operations', 'summary' => 'What the role is.']);
        $vacancy->closing_date = $closing;
        $vacancy->save();
    }

    // The last second of its closing day in London: the role is on the board and can be chosen on the CV form.
    Carbon::setTestNow(Carbon::parse('2026-12-20 23:59:59', 'Europe/London'));
    $this->get('/careers')->assertOk()
        ->assertSee('Bid Writer')
        ->assertSee('2 open roles')
        ->assertSee('<option value="bid-writer" >Bid Writer</option>', false)
        ->assertSee('href="?role=bid-writer#apply" data-choose-role="bid-writer"', false)
        ->assertSee('Graphic Designer');

    // A second later it is the 21st there, and the role has closed.
    Carbon::setTestNow(Carbon::parse('2026-12-21 00:00:00', 'Europe/London'));
    $this->get('/careers')->assertOk()
        ->assertDontSee('Bid Writer')
        ->assertDontSee('bid-writer', false)
        ->assertSee('1 open role')
        ->assertSee('Graphic Designer');

    $this->get('/');

    expect(is_file(PageCache::root().'/pages/careers.html'))->toBeFalse()
        ->and(is_file(PageCache::root().'/home.html'))->toBeTrue();
});
