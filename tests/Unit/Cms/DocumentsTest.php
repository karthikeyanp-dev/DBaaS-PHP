<?php

use App\Cms\Check;
use App\Cms\Documents;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Cms\Hero;
use App\Cms\Ids;
use App\Cms\Import\Prepared;
use App\Cms\Problems;
use App\Cms\Sections;

// The page document, its top (the hero) and the call to action, against the prepared content.

function preparedContent(): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 3).'/content/site-content.json'), true);
}

/** Prepared content mapped as the import maps it, with a new id for every file and document it names. */
function prepared(): Prepared
{
    return new Prepared(fn (string $path) => Ids::new(), fn (string $ref) => Ids::new());
}

function problemsOf(array $problems): array
{
    return array_merge(...array_map(fn ($problem) => [$problem->path => $problem->message], $problems) ?: [[]]);
}

it('takes the top of every prepared page and service, ready to publish', function () {
    $content = preparedContent();
    $hero = Hero::section();
    $checked = 0;

    foreach ([...$content['pages'], ...$content['services']] as $document) {
        $problems = new Problems;
        $values = Documents::get('page')->create(['hero' => prepared()->hero($document['hero'])])['hero'];
        (new SectionField($hero))->check($values, 'hero', $problems, Check::Publish);

        expect($problems->messages())->toBe([], "{$document['slug']}: hero");
        $checked++;
    }

    expect($checked)->toBe(32);
});

it('maps what stands beside the heading of the home page', function () {
    $home = collect(preparedContent()['pages'])->firstWhere('slug', 'home');
    $hero = prepared()->hero($home['hero']);

    expect($hero['beside'])->toBe('video')
        ->and(Ids::isValid($hero['video']))->toBeTrue()
        ->and(Ids::isValid($hero['poster']['file']))->toBeTrue()
        ->and($hero)->not->toHaveKey('aside')
        ->and($hero['buttons'][0]['link'])->toMatchArray(['label' => 'Get a quote', 'style' => 'primary', 'arrow' => true])
        // "on-dark" became "outline": buttons find their colours on dark backgrounds themselves.
        ->and($hero['buttons'][1]['link'])->toBe(['to' => '#services', 'label' => 'Explore services', 'style' => 'outline']);
});

it('takes every prepared call to action, the download and flipbook as buttons', function () {
    $content = preparedContent();
    $cta = Sections::get('cta');
    $checked = 0;

    foreach ([...$content['pages'], ...$content['services']] as $document) {
        foreach ($document['sections'] ?? [] as $section) {
            if ($section['type'] !== 'cta') {
                continue;
            }
            $stored = prepared()->section($section);
            expect(problemsOf($cta->check($stored, Check::Publish)))->toBe([], "{$document['slug']}: call to action");
            $checked++;

            if ($document['slug'] === 'about' && $section['variant'] === 'panel') {
                expect(array_column(array_column($stored['buttons'], 'link'), 'label'))->toBe(['Download profile (PDF)', 'View flipbook'])
                    ->and($stored['buttons'][1]['link'])->toMatchArray(['to' => 'https://dbaasltd.hflip.co/389e6ed5ab.html', 'newTab' => true])
                    ->and($stored)->not->toHaveKeys(['file', 'fileLabel', 'flipbookUrl', 'flipbookLabel']);
            }
        }
    }

    expect($checked)->toBe(26);
});

it('takes the home page with the kinds of section that have a template', function () {
    $home = collect(preparedContent()['pages'])->firstWhere('slug', 'home');
    $page = prepared()->page($home, ['cardsGrid', 'cta']);

    expect(array_column($page['sections'], 'type'))->toBe(['cardsGrid', 'cta'])
        ->and($page['title'])->toBe('Home')
        ->and(problemsOf(Documents::get('page')->check($page, Check::Publish)))->toBe([]);
});

it('checks each section by the definition of its kind', function () {
    $field = new SectionsField('Sections');
    $cards = Sections::get('cardsGrid')->create();
    $problems = new Problems;

    $field->check([
        $cards,
        [...$cards, 'id' => Ids::new(), 'cards' => 'none'],
        ['id' => $unknown = Ids::new(), 'type' => 'carousel'],
        $cards,
    ], 'sections', $problems, Check::Save);

    $second = array_keys($problems->messages());
    expect($problems->messages())->toMatchArray([
        "sections.{$unknown}.type" => 'There is no section of this kind.',
        "sections.{$cards['id']}" => 'Two sections have the same id.',
    ])->and(collect($second)->contains(fn ($path) => str_ends_with($path, '.cards')))->toBeTrue();
});

it('needs a main heading before publishing, and nothing else at the top', function () {
    $page = Documents::get('page')->create(['title' => 'About', 'hero' => ['variant' => 'tint', 'beside' => 'none']]);

    expect(problemsOf(Documents::get('page')->check($page, Check::Save)))->toBe([])
        ->and(problemsOf(Documents::get('page')->check($page, Check::Publish)))->toBe(['hero.heading' => 'This is needed before publishing.']);
});

it('asks for a picture or a video only when it stands beside the heading', function () {
    $type = Documents::get('page');
    $page = $type->create(['title' => 'Home', 'hero' => ['heading' => 'Hello', 'beside' => 'video', 'poster' => ['file' => 'not an id']]]);

    expect(problemsOf($type->check($page, Check::Save)))->toBe(['hero.poster.file' => 'Choose a file of Pictures & files.']);

    // Kept, but not drawn and not checked as strictly, when something else stands beside the heading.
    $page['hero']['beside'] = 'none';
    expect(problemsOf($type->check($page, Check::Publish)))->toBe(['hero.poster.file' => 'Choose a file of Pictures & files.']);
});
