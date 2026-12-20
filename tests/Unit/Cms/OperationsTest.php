<?php

use App\Cms\Documents;
use App\Cms\Ids;
use App\Cms\Operations;
use App\Cms\Sections;

// The four operations: by id, with `from` and the whole item, their inverses and their problems.

function aPage(): array
{
    return Documents::get('page')->create([
        'title' => 'Home',
        'hero' => [
            'heading' => 'Tech powerhouse.',
            'variant' => 'dark',
            'beside' => 'none',
            'buttons' => [['link' => ['to' => '#services', 'label' => 'Explore services', 'style' => 'outline']]],
        ],
        'sections' => [Sections::get('cardsGrid')->create(), Sections::get('cta')->create()],
    ]);
}

function ops(?Closure $fileKinds = null): Operations
{
    return new Operations(Documents::get('page'), $fileKinds);
}

/**
 * The lookup of file kinds that SaveDraft gives the operations, from a list in the test, counting its calls.
 *
 * @param  array<string, string>  $kinds  file id => kind; an id that is not here is a file that does not exist
 */
function kindsFrom(array $kinds, int &$lookups = 0): Closure
{
    return function (array $ids) use ($kinds, &$lookups): array {
        $lookups++;

        return array_intersect_key($kinds, array_flip($ids));
    };
}

function cards(array $page): array
{
    return $page['sections'][0]['cards'];
}

it('sets a value and gives the set that takes it back', function () {
    $page = aPage();
    $applied = ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'Hello', 'from' => 'Tech powerhouse.']);

    expect($applied->problem)->toBeNull()
        ->and($applied->content['hero']['heading'])->toBe('Hello')
        ->and($applied->inverse)->toBe(['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'Tech powerhouse.', 'from' => 'Hello']);

    // The same change again changes nothing, so a save sent twice does no harm.
    $again = ops()->apply($applied->content, ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'Hello', 'from' => 'Tech powerhouse.']);
    expect($again->inverse)->toBeNull()->and($again->content)->toBe($applied->content);
});

it('overwrites nothing that somebody else changed', function () {
    $page = aPage();
    $page['hero']['heading'] = 'Their heading';

    $applied = ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'My heading', 'from' => 'Tech powerhouse.']);

    expect($applied->problem)->toBe(['reason' => 'changed', 'current' => 'Their heading']);
});

it('names cards by id, and says when one is gone', function () {
    $page = aPage();
    $card = cards($page)[1]['id'];

    $applied = ops()->apply($page, ['type' => 'set', 'path' => ['sections', $page['sections'][0]['id'], 'cards', $card, 'title'], 'value' => 'New title', 'from' => 'A short title']);
    expect(cards($applied->content)[1]['title'])->toBe('New title');

    $gone = ops()->apply($page, ['type' => 'set', 'path' => ['sections', $page['sections'][0]['id'], 'cards', Ids::new(), 'title'], 'value' => 'x', 'from' => null]);
    expect($gone->problem)->toBe(['reason' => 'gone']);
});

it('refuses what the definition does not allow, in plain words', function () {
    $page = aPage();

    expect(ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => str_repeat('a', 121), 'from' => 'Tech powerhouse.'])->problem)
        ->toBe(['reason' => 'refused', 'message' => 'Use 120 characters at most.'])
        ->and(ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'buttons'], 'value' => [], 'from' => null])->problem)
        ->toBe(['reason' => 'refused', 'message' => 'This cannot be replaced at once.'])
        ->and(ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'variant'], 'value' => 'pink', 'from' => 'dark'])->problem)
        ->toMatchArray(['reason' => 'refused'])
        ->and(ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'colour'], 'value' => 'pink', 'from' => null])->problem)
        ->toBe(['reason' => 'gone']);
});

it('changes the words of a button on their own', function () {
    $page = aPage();
    $button = $page['hero']['buttons'][0]['id'];

    $applied = ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'buttons', $button, 'link', 'label'], 'value' => 'Our services', 'from' => 'Explore services']);

    expect($applied->content['hero']['buttons'][0]['link'])->toBe(['to' => '#services', 'label' => 'Our services', 'style' => 'outline']);
});

it('leaves out a field that is emptied, and treats empty and missing alike', function () {
    $page = aPage();
    $page['hero']['eyebrow'] = 'A label';

    $emptied = ops()->apply($page, ['type' => 'set', 'path' => ['hero', 'eyebrow'], 'value' => '', 'from' => 'A label']);
    expect($emptied->content['hero'])->not->toHaveKey('eyebrow');

    $filled = ops()->apply($emptied->content, ['type' => 'set', 'path' => ['hero', 'eyebrow'], 'value' => 'Again', 'from' => '']);
    expect($filled->problem)->toBeNull()->and($filled->content['hero']['eyebrow'])->toBe('Again');
});

it('hides a card, "no" and missing being the same', function () {
    $page = aPage();
    $path = ['sections', $page['sections'][0]['id'], 'cards', cards($page)[0]['id'], 'hidden'];

    $hidden = ops()->apply($page, ['type' => 'set', 'path' => $path, 'value' => true, 'from' => false]);
    expect($hidden->problem)->toBeNull()->and(cards($hidden->content)[0]['hidden'])->toBeTrue();

    $shown = ops()->apply($hidden->content, $hidden->inverse);
    expect(cards($shown->content)[0])->not->toHaveKey('hidden');
});

it('moves a card behind another by id, and back', function () {
    $page = aPage();
    [$first, $second, $third] = array_column(cards($page), 'id');
    $path = ['sections', $page['sections'][0]['id'], 'cards'];

    $moved = ops()->apply($page, ['type' => 'move', 'path' => $path, 'id' => $first, 'after' => $third]);
    expect(array_column(cards($moved->content), 'id'))->toBe([$second, $third, $first])
        ->and($moved->inverse)->toBe(['type' => 'move', 'path' => $path, 'id' => $first, 'after' => null]);

    $back = ops()->apply($moved->content, $moved->inverse);
    expect(array_column(cards($back->content), 'id'))->toBe([$first, $second, $third]);

    // Already there: nothing to do.
    expect(ops()->apply($moved->content, ['type' => 'move', 'path' => $path, 'id' => $first, 'after' => $third])->inverse)->toBeNull()
        ->and(ops()->apply($page, ['type' => 'move', 'path' => $path, 'id' => Ids::new(), 'after' => null])->problem)->toBe(['reason' => 'gone']);
});

it('inserts and removes whole items, each the inverse of the other', function () {
    $page = aPage();
    $path = ['sections', $page['sections'][0]['id'], 'cards'];
    $card = ['id' => Ids::new(), 'icon' => 'cloud', 'title' => 'A fourth card'];
    $second = cards($page)[1]['id'];

    $inserted = ops()->apply($page, ['type' => 'insert', 'path' => $path, 'item' => $card, 'after' => $second]);
    expect(array_column(cards($inserted->content), 'title')[2])->toBe('A fourth card')
        ->and($inserted->inverse)->toBe(['type' => 'remove', 'path' => $path, 'item' => $card]);

    $removed = ops()->apply($inserted->content, $inserted->inverse);
    expect(cards($removed->content))->toBe(cards($page))
        ->and($removed->inverse)->toBe(['type' => 'insert', 'path' => $path, 'item' => $card, 'after' => $second]);

    // Removing what is gone already is what the person wanted; removing what somebody changed is asked.
    expect(ops()->apply($page, ['type' => 'remove', 'path' => $path, 'item' => $card])->inverse)->toBeNull();
    $changed = cards($page)[0];
    expect(ops()->apply($page, ['type' => 'remove', 'path' => $path, 'item' => [...$changed, 'title' => 'Old title']])->problem)
        ->toBe(['reason' => 'changed', 'current' => $changed]);
});

it('keeps lists and sections inside their limits', function () {
    $fresh = aPage();
    $page = $fresh;
    $path = ['sections', $page['sections'][0]['id'], 'cards'];

    for ($i = 0; $i < 9; $i++) {
        $page = ops()->apply($page, ['type' => 'insert', 'path' => $path, 'item' => ['id' => Ids::new(), 'title' => "Card {$i}"], 'after' => null])->content;
    }

    expect(ops()->apply($page, ['type' => 'insert', 'path' => $path, 'item' => ['id' => Ids::new(), 'title' => 'One too many'], 'after' => null])->problem)
        ->toBe(['reason' => 'refused', 'message' => 'Use 12 items at most.'])
        ->and(ops()->apply($page, ['type' => 'insert', 'path' => ['sections'], 'item' => ['id' => Ids::new(), 'type' => 'carousel'], 'after' => null])->problem)
        ->toBe(['reason' => 'refused', 'message' => 'This kind of section does not exist.'])
        ->and(ops()->apply($fresh, ['type' => 'insert', 'path' => $path, 'item' => ['id' => Ids::new(), 'title' => 'x', 'colour' => 'red'], 'after' => null])->problem)
        ->toBe(['reason' => 'refused', 'message' => "There is no field called 'colour' here."]);
});

it('takes a picture only from Pictures & files', function () {
    $picture = Ids::new();
    $pdf = Ids::new();
    $operations = ops(kindsFrom([$picture => 'image', $pdf => 'pdf']));
    $page = aPage();
    $page['hero']['beside'] = 'image';

    expect($operations->apply($page, ['type' => 'set', 'path' => ['hero', 'image'], 'value' => ['file' => $picture, 'alt' => 'Servers'], 'from' => null])->problem)->toBeNull()
        ->and($operations->apply($page, ['type' => 'set', 'path' => ['hero', 'image'], 'value' => ['file' => $pdf], 'from' => null])->problem)
        ->toBe(['reason' => 'refused', 'message' => 'Choose a picture of Pictures & files.'])
        ->and($operations->apply($page, ['type' => 'set', 'path' => ['hero', 'image'], 'value' => ['file' => Ids::new()], 'from' => null])->problem)
        ->toBe(['reason' => 'refused', 'message' => 'Choose a picture of Pictures & files.']);
});

/** A page whose hero shows a picture, with the ids of a picture, a PDF, a video and a file that is not there. */
function aPageWithPictures(): array
{
    $files = ['picture' => Ids::new(), 'other' => Ids::new(), 'pdf' => Ids::new(), 'video' => Ids::new(), 'gone' => Ids::new()];
    $page = aPage();
    $page['hero']['beside'] = 'image';
    $page['hero']['image'] = ['file' => $files['picture'], 'alt' => 'Servers'];

    return [$page, $files, [$files['picture'] => 'image', $files['other'] => 'image', $files['pdf'] => 'pdf', $files['video'] => 'video']];
}

it('takes a picture or file only from Pictures & files, however the change is made', function (Closure $operation, ?string $message) {
    [$page, $files, $kinds] = aPageWithPictures();
    $buttonId = $page['hero']['buttons'][0]['id'];

    $problem = ops(kindsFrom($kinds))->apply($page, $operation($files, $buttonId, $page))->problem;

    expect($problem)->toBe($message === null ? null : ['reason' => 'refused', 'message' => $message]);
})->with([
    'the whole picture, a PDF' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'image'], 'value' => ['file' => $f['pdf']], 'from' => ['file' => $f['picture'], 'alt' => 'Servers']], 'Choose a picture of Pictures & files.'],
    'only the picture\'s file, a PDF' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $f['pdf'], 'from' => $f['picture']], 'Choose a picture of Pictures & files.'],
    'only the picture\'s file, a video' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $f['video'], 'from' => $f['picture']], 'Choose a picture of Pictures & files.'],
    'only the picture\'s file, one that is not there' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $f['gone'], 'from' => $f['picture']], 'Choose a picture of Pictures & files.'],
    'only the picture\'s file, another picture' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $f['other'], 'from' => $f['picture']], null],
    'a file field, a picture where a video goes' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'video'], 'value' => $f['picture'], 'from' => null], 'Choose a file of Pictures & files that fits here.'],
    'a file field, a video' => [fn (array $f) => ['type' => 'set', 'path' => ['hero', 'video'], 'value' => $f['video'], 'from' => null], null],
    'a link\'s target, a file that is not there' => [fn (array $f, string $button) => ['type' => 'set', 'path' => ['hero', 'buttons', $button, 'link', 'to'], 'value' => ['file' => $f['gone']], 'from' => '#services'], 'Choose a file of Pictures & files that fits here.'],
    'a link\'s target, a PDF' => [fn (array $f, string $button) => ['type' => 'set', 'path' => ['hero', 'buttons', $button, 'link', 'to'], 'value' => ['file' => $f['pdf']], 'from' => '#services'], null],
    'a section inserted with a picture that is a PDF' => [fn (array $f) => ['type' => 'insert', 'path' => ['sections'], 'item' => Sections::get('cta')->create(['variant' => 'panel', 'image' => ['file' => $f['pdf']]]), 'after' => null], 'Choose a picture of Pictures & files.'],
    'a section inserted with a picture' => [fn (array $f) => ['type' => 'insert', 'path' => ['sections'], 'item' => Sections::get('cta')->create(['variant' => 'panel', 'image' => ['file' => $f['picture']]]), 'after' => null], null],
]);

it('looks files up once for what a change brings in, and not at all for anything else', function () {
    [$page, $files, $kinds] = aPageWithPictures();
    $lookups = 0;
    $operations = ops(kindsFrom($kinds, $lookups));

    // Words, and moving a card, bring in no file.
    $operations->apply($page, ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'Hello', 'from' => 'Tech powerhouse.']);
    $operations->apply($page, ['type' => 'set', 'path' => ['hero', 'image', 'alt'], 'value' => 'Racks', 'from' => 'Servers']);
    expect($lookups)->toBe(0);

    // A picture does, with one lookup.
    $operations->apply($page, ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $files['other'], 'from' => $files['picture']]);
    expect($lookups)->toBe(1);
});

it('does not stop somebody editing the words beside a bad reference that is already in the draft', function () {
    [$page, $files, $kinds] = aPageWithPictures();
    $page['hero']['image']['file'] = $files['gone'];

    $applied = ops(kindsFrom($kinds))->apply($page, ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'Hello', 'from' => 'Tech powerhouse.']);

    // Publish is where it is refused (GoLiveTest), so it cannot go live.
    expect($applied->problem)->toBeNull()->and($applied->content['hero']['heading'])->toBe('Hello');
});

it('applies a batch, leaving out what cannot be applied', function () {
    $page = aPage();
    $result = ops()->applyAll($page, [
        ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => 'Mine', 'from' => 'Somebody else saw this'],
        ['type' => 'set', 'path' => ['title'], 'value' => 'Start', 'from' => 'Home'],
    ]);

    expect($result['content']['title'])->toBe('Start')
        ->and($result['content']['hero']['heading'])->toBe('Tech powerhouse.')
        ->and($result['conflicts'])->toHaveCount(1)
        ->and($result['conflicts'][0]['problem'])->toBe(['reason' => 'changed', 'current' => 'Tech powerhouse.']);
});

it('reads only operations of the four kinds, in their exact shape', function (mixed $operation) {
    expect(Operations::read($operation))->toBeString();
})->with([
    'no type' => [['path' => ['title'], 'value' => 'x', 'from' => null]],
    'unknown type' => [['type' => 'replace', 'path' => ['title'], 'value' => 'x', 'from' => null]],
    'set without from' => [['type' => 'set', 'path' => ['title'], 'value' => 'x']],
    'extra key' => [['type' => 'set', 'path' => ['title'], 'value' => 'x', 'from' => null, 'as' => 'admin']],
    'empty path' => [['type' => 'set', 'path' => [], 'value' => 'x', 'from' => null]],
    'odd path' => [['type' => 'set', 'path' => ['../title'], 'value' => 'x', 'from' => null]],
    'item without id' => [['type' => 'insert', 'path' => ['sections'], 'item' => ['type' => 'cta'], 'after' => null]],
    'after not an id' => [['type' => 'move', 'path' => ['sections'], 'id' => Ids::new(), 'after' => 'first']],
]);
