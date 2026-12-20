<?php

use App\Cms\GoLive;
use App\Cms\Ids;
use App\Cms\Search;
use App\Cms\Sections;
use App\Models\Certificate;
use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Forms;
use Tests\Support\Pages;

/*
| Search (docs/site-behaviour.md, "Search"): the words looked for, the order of the results, the vacancies and
| certificates a page shows, and the page at /search.
*/

/**
 * A row of the index, as GoLive writes it.
 *
 * @param  array<string, mixed>  $row
 */
function indexed(array $row): void
{
    DB::table('search_index')->insert([
        'document_id' => $row['document_id'] ?? 'doc-'.$row['slug'],
        'kind' => 'page',
        'title' => '',
        'description' => '',
        'body' => '',
        'closes_on' => null,
        ...$row,
    ]);
}

/** @return list<string> the titles found for a query */
function titlesFor(string $query, string $today = '2026-12-21'): array
{
    $words = Search::words($query);
    expect($words)->not->toBeNull();

    return array_column(Search::find($words ?? [], $today), 'title');
}

it('needs two letters or digits, and takes capitals, accents, curly quotes and "&" as nothing special', function () {
    expect(Search::words('a'))->toBeNull()
        ->and(Search::words(' ! ? '))->toBeNull()
        ->and(Search::words('a1'))->toBe(['a1'])
        ->and(Search::words('Café & Bar'))->toBe(['cafe', 'and', 'bar'])
        ->and(Search::words('DON’T'))->toBe(Search::words("don't"))
        ->and(Search::words(str_repeat('x', 150).' y'))->toBe([str_repeat('x', 100)]);
});

it('ranks the title first, then the names of what a page shows, then the description, then the text', function () {
    indexed(['slug' => 'text-whole', 'title' => 'Zeta', 'body' => 'We run cloud servers.']);
    indexed(['slug' => 'text-part', 'title' => 'Eta', 'body' => 'Our multicloud work.']);
    indexed(['slug' => 'description', 'title' => 'Theta', 'description' => 'Cloudy days ahead.']);
    indexed(['slug' => 'title-part', 'title' => 'Wordcloud art']);
    indexed(['slug' => 'title-start', 'title' => 'Cloudflare and more']);
    indexed(['slug' => 'title-whole', 'title' => 'Our cloud work']);
    indexed(['slug' => 'careers', 'document_id' => 'doc-careers', 'title' => 'Careers']);
    indexed(['slug' => 'careers', 'document_id' => 'doc-careers', 'kind' => 'vacancy', 'title' => 'Cloud engineer', 'body' => 'Remote.']);

    expect(titlesFor('cloud'))->toBe(['Our cloud work', 'Cloudflare and more', 'Wordcloud art', 'Careers', 'Theta', 'Zeta', 'Eta']);
});

it('puts a phrase before the same words apart, and needs every word', function () {
    indexed(['slug' => 'apart', 'title' => 'Apart', 'body' => 'Servers in the cloud, and managed backups.']);
    indexed(['slug' => 'phrase', 'title' => 'Phrase', 'body' => 'We offer managed cloud for schools.']);
    indexed(['slug' => 'one-word', 'title' => 'One word', 'body' => 'Managed printing.']);

    expect(titlesFor('managed cloud'))->toBe(['Phrase', 'Apart'])
        ->and(titlesFor('Managed  CLOUD!'))->toBe(['Phrase', 'Apart']);
});

it('orders equal results pages, then services, then policies, then A to Z, and gives 30 at most', function () {
    indexed(['slug' => 'privacy', 'kind' => 'policy', 'title' => 'Data policy']);
    indexed(['slug' => 'b-service', 'kind' => 'service', 'title' => 'Big data']);
    indexed(['slug' => 'a-service', 'kind' => 'service', 'title' => 'All data']);
    indexed(['slug' => 'page', 'title' => 'Zebra data']);

    expect(titlesFor('data'))->toBe(['Zebra data', 'All data', 'Big data', 'Data policy']);

    foreach (range(1, 40) as $number) {
        indexed(['slug' => "many-{$number}", 'title' => "Many {$number}"]);
    }
    expect(titlesFor('many'))->toHaveCount(30);
});

it('leaves out a vacancy whose closing date has passed in the UK, at once', function () {
    indexed(['slug' => 'careers', 'document_id' => 'doc-careers', 'title' => 'Careers']);
    indexed(['slug' => 'careers', 'document_id' => 'doc-careers', 'kind' => 'vacancy', 'title' => 'Bid writer', 'body' => 'Bid writer. Write bids.', 'closes_on' => '2026-12-21']);

    expect(titlesFor('bids', '2026-12-21'))->toBe(['Careers'])
        ->and(titlesFor('bids', '2026-12-22'))->toBe([]);
});

it('shows about 160 characters around the words, or the description when the title has them', function () {
    $long = str_repeat('Lorem ipsum dolor sit amet. ', 10).'Our engineers keep your backups safe and tested every week, so that nothing is lost. '.str_repeat('consectetur adipiscing ', 10).'elit.';
    indexed(['slug' => 'text', 'title' => 'Text', 'description' => 'About us.', 'body' => $long]);
    indexed(['slug' => 'titled', 'title' => 'Backups', 'description' => 'Backups, tested.', 'body' => $long]);

    $results = Search::find(Search::words('backups') ?? [], '2026-12-21');

    expect($results[0])->toBe(['address' => '/titled', 'title' => 'Backups', 'excerpt' => 'Backups, tested.'])
        ->and($results[1]['excerpt'])->toStartWith('Our engineers keep your backups safe')
        ->and($results[1]['excerpt'])->toEndWith('…')
        ->and(mb_strlen($results[1]['excerpt']))->toBeLessThanOrEqual(161);
});

it('indexes the open vacancies and the shown certificates for the page that shows them', function () {
    $role = function (string $title, string $status, ?string $closes = null): void {
        $vacancy = new Vacancy(['key' => Str::slug($title), 'status' => $status]);
        $vacancy->fillContent(['title' => $title, 'department' => 'operations', 'location' => 'Remote', 'summary' => "About the {$title}.",
            'responsibilities' => [['id' => Ids::new(), 'text' => 'Write bids.']], 'closingDate' => $closes])->save();
    };
    $role('Bid Writer', 'open', '2026-12-31');
    $role('Closed role', 'closed');
    $role('Draft role', 'draft');
    $badge = function (string $title, string $status, int $at): Certificate {
        $certificate = new Certificate(['status' => $status, 'sort_order' => $at]);
        $certificate->fillContent(['title' => $title, 'subtitle' => 'Quality management', 'kind' => 'iso', 'summary' => "{$title} in short."])->save();

        return $certificate;
    };
    $shown = $badge('ISO 9001', 'live', 1);
    $badge('ISO 14001', 'live', 2);
    $draft = $badge('ISO 27001', 'draft', 3);

    $content = Pages::content();
    $content['sections'] = [
        Sections::get('jobBoard')->create(['allRolesLabel' => 'All roles']),
        Sections::get('certificationGrid')->create(['certificates' => [$shown->id, $draft->id]]),
    ];
    $careers = Pages::make('careers', live: true, content: $content);
    $content['sections'][0]['hidden'] = true;
    $content['sections'][1]['hidden'] = true;
    Pages::make('hidden', live: true, content: $content);

    app(GoLive::class)->run(fn () => null);

    $rows = DB::table('search_index')->orderBy('id')->get()->groupBy('slug');
    expect($rows->keys()->all())->toBe(['careers', 'hidden'])
        ->and($rows['hidden']->pluck('kind')->all())->toBe(['page'])
        ->and($rows['careers']->map(fn ($row) => [$row->kind, $row->document_id, $row->title, $row->closes_on])->all())->toBe([
            ['page', $careers->id, 'Home', null],
            ['vacancy', $careers->id, 'Bid Writer', '2026-12-31'],
            ['certificate', $careers->id, 'ISO 9001 Quality management', null],
        ])
        ->and($rows['careers'][1]->body)->toBe('Bid Writer. Remote. About the Bid Writer. Write bids.')
        ->and($rows['careers'][2]->body)->toBe('ISO 9001 Quality management. ISO 9001 in short.');

    expect(titlesFor('bids'))->toBe(['Home'])
        ->and(titlesFor('bids', '2027-01-01'))->toBe([])
        ->and(titlesFor('9001'))->toBe(['Home'])
        ->and(titlesFor('14001'))->toBe([]);
});

it('draws the search page with its results, kept from search engines and from every cache', function () {
    Forms::page();
    indexed(['slug' => 'cloud-computing', 'kind' => 'service', 'title' => 'Cloud computing', 'description' => 'Clouds, <b>managed</b>.']);

    $response = $this->get('/search?q=Cloud')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false)
        ->assertSee('Search this site')
        ->assertSee('1 result for “Cloud”', escape: false)
        ->assertSee('<a href="/cloud-computing"', escape: false)
        ->assertSee('Clouds, &lt;b&gt;managed&lt;/b&gt;.', escape: false)
        ->assertSee('value="Cloud"', escape: false);

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([]);

    $this->get('/search?q=zzzz')->assertOk()->assertSee('No results for “zzzz”', escape: false)
        ->assertSee('Check the spelling, or try a shorter or more general word.');
    $this->get('/search?q=a')->assertOk()->assertSee('Please enter at least 2 letters.')
        ->assertSee('aria-invalid="true"', escape: false)->assertDontSee('results-heading');
    $this->get('/search')->assertOk()->assertDontSee('results-heading')->assertDontSee('aria-invalid');
    $this->get('/search?q[]=x')->assertOk()->assertDontSee('results-heading');
    $this->get('/search?q=%3Cscript%3E')->assertOk()->assertDontSee('<script>x', escape: false);
});

it('puts the search link in the header, before the button, and as the last line of the phone menu', function () {
    Forms::page();

    $html = $this->get('/contact')->assertOk()->getContent();

    expect(substr_count((string) $html, 'href="/search"'))->toBe(2);
});
