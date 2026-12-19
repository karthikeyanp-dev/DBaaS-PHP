<?php

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Problem;
use App\Cms\Section;
use App\Cms\Sections;

// Section::define and the definitions in app/Cms/Sections/.

/** @return array<string, string> */
function messages(array $problems): array
{
    return array_merge(...array_map(fn (Problem $problem) => [$problem->path => $problem->message], $problems) ?: [[]]);
}

/** Prepared content as the import will store it: every list item with an id, every $ref as a document id. */
function asStored(mixed $value): mixed
{
    if (! is_array($value)) {
        return $value;
    }
    if (isset($value['$ref'])) {
        return ['document' => Ids::new()];
    }

    return array_map(asStored(...), $value);
}

it('finds every definition by its type', function () {
    expect(Sections::all())->toHaveKey('cardsGrid')
        ->and(Sections::get('cardsGrid')->label)->toBe('Cards')
        ->and(Sections::has('carousel'))->toBeFalse();
});

it('makes a new section from its sample, ready to publish', function (string $type) {
    $section = Sections::get($type);
    $new = $section->create();

    expect(Ids::isValid($new['id']))->toBeTrue()
        ->and(array_slice(array_keys($new), 0, 3))->toBe(['id', 'type', 'hidden'])
        ->and($new['type'])->toBe($type)
        ->and($new['hidden'])->toBeFalse()
        ->and(messages($section->check($new, Check::Publish)))->toBe([]);
})->with(fn () => array_keys(Sections::all()));

it('gives a new section the defaults of its options and an id to every card', function () {
    $new = Sections::get('cardsGrid')->create();

    expect($new['variant'])->toBe('icon')
        ->and($new['columns'])->toBe('3')
        ->and($new['background'])->toBe('white')
        ->and(array_filter(array_column($new['cards'], 'id'), Ids::isValid(...)))->toHaveCount(3);
});

it('checks the id, the type and what may be stored', function () {
    $section = Sections::get('cardsGrid');
    $stored = [...$section->create(), 'id' => 'one', 'type' => 'faq', 'hidden' => 'no', 'colour' => 'red'];

    expect(messages($section->check($stored, Check::Save)))->toBe([
        'id' => 'This section has no id.',
        'type' => "This is not a section of the kind 'cardsGrid'.",
        'hidden' => 'This must be yes or no.',
        'colour' => "There is no field called 'colour' here.",
    ]);
});

it('lets a draft be unfinished and lists what is missing at Publish', function () {
    $section = Sections::get('cardsGrid');
    $card = Ids::new();
    $draft = [...$section->create(), 'cards' => [['id' => $card, 'text' => 'No title yet']]];

    expect($section->check($draft, Check::Save))->toBe([])
        ->and(messages($section->check($draft, Check::Publish)))->toBe(["cards.{$card}.title" => 'This is needed before publishing.'])
        // A hidden section is never shown, so it may stay unfinished.
        ->and($section->check([...$draft, 'hidden' => true], Check::Publish))->toBe([]);
});

it('takes every cards grid of the prepared content', function () {
    $content = json_decode((string) file_get_contents(dirname(__DIR__, 3).'/content/site-content.json'), true);
    $section = Sections::get('cardsGrid');
    $checked = 0;

    foreach ([...$content['pages'], ...$content['services']] as $document) {
        foreach ($document['sections'] ?? [] as $prepared) {
            if ($prepared['type'] !== 'cardsGrid') {
                continue;
            }
            $stored = $section->create(asStored($prepared));
            expect(messages($section->check($stored, Check::Publish)))->toBe([], "{$document['slug']}: cards grid");
            $checked++;
        }
    }

    expect($checked)->toBe(56);
});

it('describes its fields and options for the editor', function () {
    $described = Sections::get('cardsGrid')->describe();

    expect(array_keys($described['fields']))->toBe(['intro', 'cards'])
        ->and(array_keys($described['options']))->toBe(['variant', 'columns', 'splitHeading', 'background', 'anchor'])
        ->and($described['fields']['cards'])->toMatchArray(['kind' => 'list', 'min' => 1, 'max' => 12])
        ->and($described['fields']['cards']['item']['title'])->toMatchArray(['kind' => 'text', 'required' => true, 'max' => 120])
        ->and($described['fields']['cards']['item']['link']['styles'])->toBe(['text' => 'Text'])
        ->and($described['options']['columns']['options'])->toBe(['2' => 'Two in a row', '3' => 'Three in a row', '4' => 'Four in a row']);
});

it('refuses names that the stored section already uses', function (string $name) {
    Section::define('example', 'Example')->fields([$name => Field::text()]);
})->with(['id', 'type', 'hidden'])->throws(InvalidArgumentException::class);

it('can be marked to stand once on a page', function () {
    expect(Section::define('jobBoard', 'Job board')->once()->isOnce())->toBeTrue()
        ->and(Sections::get('cardsGrid')->isOnce())->toBeFalse();
});
