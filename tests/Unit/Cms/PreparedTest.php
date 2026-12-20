<?php

use App\Cms\Check;
use App\Cms\Documents;
use App\Cms\Entries;
use App\Cms\Ids;
use App\Cms\Import\Markdown;
use App\Cms\Import\Prepared;
use App\Cms\RichText;

// The whole prepared content as the import maps it, with the renames at the top of docs/content-model.md.

function everything(): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 3).'/content/site-content.json'), true);
}

/** The mapping with an id for every file, and the same id for the same document each time it is named. */
function mapping(?array &$named = []): Prepared
{
    $named ??= [];
    $content = everything();

    return new Prepared(
        fn (string $path) => Ids::new(),
        function (string $ref) use (&$named): string {
            return $named[$ref] ??= Ids::new();
        },
        $content['certificates'],
        $content['logos'],
    );
}

function problemsIn(string $kind, array $values, bool $entry = false): array
{
    $type = $entry ? Entries::get($kind) : Documents::get($kind);

    return array_merge(...array_map(fn ($problem) => [$problem->path => $problem->message], $type->check($values, Check::Publish)) ?: [[]]);
}

it('maps every page, service and policy, ready to publish', function (string $list, string $kind) {
    $map = mapping();
    $checked = 0;

    foreach (everything()[$list] as $prepared) {
        $values = $map->{$kind}($prepared);
        expect(problemsIn($kind, $values))->toBe([], "{$kind} {$prepared['slug']}");
        $checked++;
    }

    expect($checked)->toBe(['pages' => 9, 'services' => 23, 'policies' => 10][$list]);
})->with([['pages', 'page'], ['services', 'service'], ['policies', 'policy']]);

it('maps every vacancy, certificate and logo, ready to show', function (string $list, string $kind) {
    $map = mapping();

    foreach (everything()[$list] as $prepared) {
        expect(problemsIn($kind, $map->{$kind}($prepared), entry: true))->toBe([], "{$kind} ".($prepared['key'] ?? $prepared['slug']));
    }
})->with([['vacancies', 'vacancy'], ['certificates', 'certificate'], ['logos', 'logo']]);

it('maps the company details, the menu, the words and who gets the forms, ready to publish', function () {
    $content = everything();
    $map = mapping($named);

    $site = $map->site($content['site']);
    $menu = $map->menu($content['menu'], $content['site']);
    $wording = $map->wording($content['wording']);
    $recipients = $map->recipients($content['site']);

    expect(problemsIn('site', $site))->toBe([])
        ->and(problemsIn('menu', $menu))->toBe([])
        ->and(problemsIn('wording', $wording))->toBe([])
        ->and(problemsIn('recipients', $recipients))->toBe([])
        ->and($site['seo']['titleEnding'])->toBe('| DBaaS Ltd')
        ->and($site['social'][0])->toMatchArray(['network' => 'linkedin', 'address' => 'https://www.linkedin.com/company/dbaasltd-uk'])
        ->and($site['cookies'])->toHaveKeys(['choicesHeading', 'choicesBody'])->not->toHaveKey('preferencesHeading')
        ->and($site['notFound']['buttons'][0]['link'])->toMatchArray(['to' => ['document' => $named['page/home']], 'style' => 'primary'])
        ->and($menu['mainMenu'][1]['link']['label'])->toBe('About')
        ->and($menu['mainMenu'][1]['children'][0]['link']['label'])->toBe('Company profile')
        ->and($menu['phoneBar'])->toMatchArray(['callLabel' => 'Call us'])
        ->and($menu['phoneBar']['button'])->toMatchArray(['to' => ['document' => $named['page/get-quote']], 'label' => 'Get a quote'])
        ->and($menu['spoken']['breadcrumb'])->toBe('You are here')
        ->and($menu['footerCertificates'])->toHaveCount(8)
        ->and($wording['forms']['consentLinks']['privacyPolicy'])->toBe($named['policy/privacy-policy'])
        ->and($recipients)->toMatchArray(['cv' => 'admin@dbaasltd.com', 'certificate' => 'admin@dbaasltd.com']);
});

it('puts each service under the page of its category', function () {
    $map = mapping($named);
    $services = collect(everything()['services'])->keyBy('slug');

    expect($map->service($services['consulting-services'])['parent'])->toBe($named['page/it-services'])
        ->and($map->service($services['web-development'] ?? $services->firstWhere('category', 'web'))['parent'])->toBe($named['page/website-services'])
        ->and($map->service($services->firstWhere('category', 'company')))->not->toHaveKey('parent');
});

it('makes the related services the small cards of the service', function () {
    $map = mapping($named);
    $service = collect(everything()['services'])->firstWhere('slug', 'it-managed-services');
    $cards = collect($map->service($service)['sections'])->firstWhere('type', 'serviceCards');

    expect($cards['style'])->toBe('related')
        ->and($cards['services'])->toBe(array_map(fn ($ref) => $named[$ref['$ref']], $service['relatedServices']))
        ->and($cards)->not->toHaveKeys(['useRelatedServices', 'showLinks']);
});

it('renames the sections whose names changed', function () {
    $content = everything();
    $map = mapping($named);
    $pages = collect($content['pages'])->keyBy('slug');
    $services = collect($content['services'])->keyBy('slug');
    $section = fn (array $document, string $type, int $nth = 0) => collect($map->{isset($document['category']) ? 'service' : 'page'}($document)['sections'])
        ->where('type', $type)->values()[$nth];

    $sla = $section($pages['it-services'], 'slaTables');
    expect($sla['tables'][0]['title'])->toBe('Incident response')
        ->and(array_keys($sla['tables'][0]['headings']))->toBe(['first', 'second', 'third'])
        ->and(count($sla['tables']) + count($sla['checklists'] ?? []))->toBe(4)
        ->and($sla)->not->toHaveKey('panels');

    $faq = $section($pages['it-services'], 'faq');
    expect($faq['firstOpen'])->toBeTrue()
        ->and(RichText::problems($faq['items'][0]['answer']))->toBe([]);

    $logos = $section($pages['home'], 'logoGrid');
    expect($logos['clients'])->toHaveCount(9)->and($logos['partners'])->toHaveCount(4)
        ->and($logos)->not->toHaveKeys(['showClients', 'showPartners']);

    $badges = $section($pages['home'], 'badgeStrip');
    expect($badges['certificates'])->toHaveCount(9)
        ->and($badges['link'])->not->toHaveKey('style');

    $panels = $section($pages['accreditations'], 'trustPanels');
    expect($panels['panels'][0])->toHaveKey('certificates')->not->toHaveKeys(['certifications', 'tone']);

    $contact = $section($pages['contact'], 'form');
    expect($contact)->toMatchArray(['formType' => 'contact', 'beside' => true, 'stepsTitle' => 'What happens next', 'detailsTitle' => 'Company details'])
        ->and(Ids::isValid($contact['map']['file']))->toBeTrue();
    expect($section($pages['careers'], 'form'))->toMatchArray(['formType' => 'cv', 'beside' => false])->not->toHaveKey('detailsTitle');

    $steps = collect([
        ...array_map($map->page(...), $content['pages']),
        ...array_map($map->service(...), $content['services']),
    ])->flatMap(fn (array $document) => $document['sections'] ?? [])->where('type', 'processSteps');
    expect($steps->where('variant', 'panel'))->toHaveCount(1)
        ->and($steps->where('variant', 'panel')->first()['aside']['items'])->not->toBeEmpty()
        ->and($steps->pluck('background')->unique()->values()->all())->not->toContain('deep');

    $hero = $map->page($pages['accreditations'])['hero'];
    expect($hero['beside'])->toBe('badges')->and($hero['badges'])->toHaveCount(6);
});

it('turns the Markdown of the prepared content into long text', function () {
    expect(Markdown::toRichText("## A heading\n\nSome **bold** words\nand more.\n\n- One\n- Two **bold**\n\n1. First\n2. Second"))->toBe([
        ['type' => 'heading', 'level' => 2, 'content' => [['text' => 'A heading']]],
        ['type' => 'paragraph', 'content' => [['text' => 'Some '], ['text' => 'bold', 'bold' => true], ['text' => ' words and more.']]],
        ['type' => 'list', 'ordered' => false, 'items' => [[['text' => 'One']], [['text' => 'Two '], ['text' => 'bold', 'bold' => true]]]],
        ['type' => 'list', 'ordered' => true, 'items' => [[['text' => 'First']], [['text' => 'Second']]]],
    ]);
});

it('keeps the words of what long text cannot hold, and never HTML', function () {
    expect(Markdown::toRichText("# Top\n\n> Quoted *words*\n\n<div>raw</div>\n\nA [link](https://example.com) and [a bad one](javascript:alert(1)) and `code`.\n\n##### Small"))->toBe([
        ['type' => 'heading', 'level' => 2, 'content' => [['text' => 'Top']]],
        ['type' => 'paragraph', 'content' => [['text' => 'Quoted '], ['text' => 'words', 'italic' => true]]],
        ['type' => 'paragraph', 'content' => [
            ['text' => 'A '],
            ['link' => 'https://example.com', 'newTab' => true, 'runs' => [['text' => 'link']]],
            ['text' => ' and a bad one and code.'],
        ]],
        ['type' => 'heading', 'level' => 4, 'content' => [['text' => 'Small']]],
    ]);
});

it('converts all the long text of the prepared content', function () {
    $found = 0;
    $walk = function (mixed $value) use (&$walk, &$found): void {
        if (is_array($value) && isset($value['$markdown'])) {
            $tree = Markdown::toRichText($value['$markdown']);
            expect(RichText::problems($tree))->toBe([])->and($tree)->not->toBeEmpty();
            $found++;
        } elseif (is_array($value)) {
            array_map($walk, $value);
        }
    };
    $walk(everything());

    expect($found)->toBe(60);
});
