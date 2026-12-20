<?php

use App\Cms\Documents;
use App\Cms\Draw;
use App\Cms\Field;
use App\Cms\Fields\GroupField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\SectionField;
use App\Cms\Hero;
use App\Cms\Ids;
use App\Cms\PageData;
use App\Cms\Sections;
use App\Media\MediaLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

// The same templates draw the website and the editor (BUILD-PLAN.md, architecture 2, and "Verification").

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

const EDIT = ['document' => 'test'];

it('shows the published home page at / to visitors, with no editor marks and no cookies', function () {
    Pages::make(live: true);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<h1 id="page-heading"', false)
        ->assertSeeInOrder(['Future-ready IT services', 'Tech powerhouse.', 'Design visionaries.', 'Engineered for operational excellence.'])
        ->assertSeeInOrder(['Core operational principles', '01', 'Cost-efficient IT outsourcing', '02', '03', 'Proactive 24/7 security'])
        ->assertSeeInOrder(['Ready to modernise your infrastructure?', 'href="tel:+447480080202"', 'Call +44 7480 080202'], false)
        ->assertDontSee('data-cms', false)
        ->assertDontSee('contenteditable', false);

    expect($response->headers->getCookies())->toBe([])
        ->and($response->headers->has('Set-Cookie'))->toBeFalse()
        ->and(substr_count((string) $response->getContent(), '<h1'))->toBe(1);
});

it('keeps addresses exact: /home and other cases are not pages', function () {
    Pages::make(live: true);
    Pages::make('Software-services', live: true);

    $this->get('/Software-services')->assertOk();
    $this->get('/software-services')->assertNotFound();
    $this->get('/home')->assertNotFound();
    $this->get('/Software-services/more')->assertNotFound();
});

it('never shows a draft to visitors', function () {
    $page = Pages::make(live: true);
    $page->draft = [...$page->draft, 'hero' => [...$page->draft['hero'], 'heading' => 'A draft heading']];
    $page->save();
    Pages::make('contact');

    $this->get('/')->assertOk()->assertSee('Tech powerhouse.')->assertDontSee('A draft heading');
    $this->get('/contact')->assertNotFound();
});

it('leaves hidden cards and sections out for visitors and shows them, marked, in the editor', function () {
    $content = Pages::content();
    $content['sections'][0]['cards'][1]['hidden'] = true;
    $content['sections'][1]['hidden'] = true;
    $page = Pages::make(live: true, content: $content);

    $public = Draw::page($page);
    $editor = Draw::page($page, EDIT);

    expect($public)->not->toContain('Precision digital visualisation')->not->toContain('Ready to modernise')
        ->and($editor)->toContain('Precision digital visualisation')->toContain('Ready to modernise')
        ->toContain('data-cms-item="'.$content['sections'][0]['cards'][1]['id'].'" data-cms-hidden')
        ->toContain('data-cms-section="'.$content['sections'][1]['id'].'" data-cms-type="cta" data-cms-hidden');
});

it('links buttons to the address of a live page, and leaves out a button to a page that is not live', function () {
    $contact = Pages::make('contact', live: true);
    $quote = Pages::make('get-quote');
    $content = Pages::content();
    $content['hero']['buttons'] = Documents::get('page')->create(['hero' => ['heading' => 'x', 'buttons' => [
        ['link' => ['to' => ['document' => $contact->id], 'label' => 'Consult our experts', 'style' => 'primary', 'arrow' => true]],
        ['link' => ['to' => ['document' => $quote->id], 'label' => 'Get a quote', 'style' => 'outline']],
    ]]])['hero']['buttons'];
    $page = Pages::make(live: true, content: $content);

    $public = Draw::page($page);
    expect($public)->toContain('href="/contact"')->toContain('Consult our experts')->not->toContain('Get a quote')
        // The editor shows both: the draft page gets its draft address.
        ->and(Draw::page($page, EDIT))->toContain('href="/get-quote"');
});

it('draws the picture or the video beside the heading', function () {
    $library = app(MediaLibrary::class);
    $picture = $library->store(MediaFiles::write('servers.jpg', MediaFiles::jpeg(1400, 1050)), 'servers.jpg', ['alt' => 'Servers in a row'])->media;
    $video = $library->store(MediaFiles::write('welcome.mp4', MediaFiles::mp4()), 'welcome.mp4', ['alt' => 'Welcome to DBaaS'])->media;

    $content = Pages::content();
    $content['hero'] = [...$content['hero'], 'beside' => 'image', 'image' => ['file' => $picture->id]];
    $withPicture = Draw::page(Pages::make(live: true, content: $content));
    expect($withPicture)->toContain("src=\"/media/{$picture->id}/1/")->toContain('alt="Servers in a row"')->toContain('fetchpriority="high"');

    $content['hero'] = [...$content['hero'], 'beside' => 'video', 'video' => $video->id, 'poster' => ['file' => $picture->id]];
    $withVideo = Draw::page(Pages::make('Other', live: true, content: $content));
    expect($withVideo)
        // Nothing of the video loads before the visitor presses play; the play button carries its description.
        ->not->toContain('<video')
        ->toContain('data-video-src="/media/'.$video->id.'/1/')
        ->toContain('aria-label="Welcome to DBaaS"')
        ->toContain('alt=""');
});

it('draws a page without a single database query once its data is loaded', function () {
    $page = Pages::make(live: true);
    $content = $page->published ?? [];
    $type = Documents::get('page');
    $data = PageData::load($type, $content);
    $resolved = $data->page($type, $content);

    DB::listen(fn () => throw new RuntimeException('A template asked the database.'));

    foreach ([null, EDIT] as $edit) {
        expect(View::make('site.page', ['page' => $resolved, 'edit' => $edit])->render())->toContain('Tech powerhouse.');
    }
});

/**
 * Every path the editor has to find for the values of a section: each field with a value, list items by id.
 *
 * @param  array<string, Field>  $fields
 * @return list<string>
 */
function editablePaths(array $fields, array $values, string $path): array
{
    $paths = [];
    foreach ($fields as $name => $field) {
        $value = $values[$name] ?? null;
        $here = "{$path}.{$name}";

        $paths = [...$paths, ...match (true) {
            $field instanceof GroupField => editablePaths($field->fields, is_array($value) ? $value : [], $here),
            $field instanceof SectionField => editablePaths($field->fields(), is_array($value) ? $value : [], $here),
            $field instanceof ListField => array_merge(...array_map(
                fn (array $item) => editablePaths($field->itemFields(), $item, "{$here}.{$item['id']}"),
                is_array($value) ? $value : [],
            )),
            default => [$here],
        }];
    }

    return $paths;
}

it('marks every field of every section for the editor ("everything is editable")', function (string $type, array $extra) {
    $definition = $type === 'hero' ? Hero::section() : Sections::get($type);
    $section = $definition->create([...$definition->sampleValues(), ...$extra]);
    $fields = $definition->fieldsOnly();
    $path = $type === 'hero' ? 'hero' : "sections.{$section['id']}";

    $html = View::make($type === 'hero' ? 'sections.hero' : Draw::view($type), [
        'section' => PageData::loadFields($definition->all(), $section)->resolve($definition->all(), $section),
        'path' => $path,
        'edit' => EDIT,
    ])->render();

    $missing = [];
    foreach (editablePaths($fields, $section, $path) as $expected) {
        // Fields that depend on an option the sample does not choose are not drawn, so they need no mark.
        $name = explode('.', substr($expected, strlen($path) + 1))[0];
        $field = $fields[$name] ?? null;
        if ($field instanceof Field && ! $field->applies($section)) {
            continue;
        }
        if (! str_contains($html, 'data-cms-path="'.$expected.'"')) {
            $missing[] = $expected;
        }
    }

    expect($missing)->toBe([]);
})->with([
    'top of the page' => ['hero', []],
    'top of the page with a picture' => ['hero', ['beside' => 'image', 'variant' => 'dark']],
    'top of the page with a video' => ['hero', ['beside' => 'video']],
    'cards' => ['cardsGrid', []],
    'numbered cards' => ['cardsGrid', ['variant' => 'numbered']],
    'call to action' => ['cta', []],
    'call to action panel' => ['cta', ['variant' => 'panel']],
]);

it('draws one section of the draft for the editor, by "hero" or by id', function () {
    $page = Pages::make();
    $cards = $page->draft['sections'][0];

    expect(Draw::section($page, 'hero', EDIT))->toStartWith('<section data-cms-section="hero"')->toContain('data-cms-path="hero.heading"')
        ->and(Draw::section($page, $cards['id'], EDIT))->toContain('data-cms-list="sections.'.$cards['id'].'.cards"')
        ->toContain('data-cms-path="sections.'.$cards['id'].'.cards.'.$cards['cards'][0]['id'].'.title"')
        ->and(Draw::section($page, Ids::new(), EDIT))->toBeNull();
});
