<?php

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Problems;
use App\Cms\RichText;
use App\Cms\Shape;

// The field kinds of app/Cms: what a save accepts, and what Publish also asks for.

/**
 * @param  array<string, Field>  $fields
 * @param  array<string, mixed>  $value
 * @return array<string, string> path => message
 */
function problems(array $fields, array $value, Check $check = Check::Save): array
{
    $problems = new Problems;
    Shape::object($fields, $value, '', $problems, $check);

    return $problems->messages();
}

describe('text', function () {
    it('keeps to one line and its limit', function () {
        $fields = ['title' => Field::text('Title')->max(10)];

        expect(problems($fields, ['title' => 'Short']))->toBe([])
            ->and(problems($fields, ['title' => 'Much too long']))->toBe(['title' => 'Use 10 characters at most.'])
            ->and(problems($fields, ['title' => "Two\nlines"]))->toBe(['title' => 'Keep this on one line.'])
            ->and(problems($fields, ['title' => 42]))->toBe(['title' => 'This must be text.'])
            ->and(problems($fields, ['title' => "\xC3"]))->toBe(['title' => 'This must be text.']);
    });

    it('counts characters, not bytes', function () {
        expect(problems(['title' => Field::text()->max(5)], ['title' => 'Café£']))->toBe([]);
    });

    it('is needed only before publishing', function () {
        $fields = ['title' => Field::text('Title')->required()];

        expect(problems($fields, []))->toBe([])
            ->and(problems($fields, ['title' => '  ']))->toBe([])
            ->and(problems($fields, [], Check::Publish))->toBe(['title' => 'This is needed before publishing.'])
            ->and(problems($fields, ['title' => '  '], Check::Publish))->toBe(['title' => 'This is needed before publishing.'])
            ->and(problems($fields, ['title' => 'Done'], Check::Publish))->toBe([]);
    });

    it('checks an anchor by its pattern', function () {
        $fields = ['anchor' => Field::anchor()];

        expect(problems($fields, ['anchor' => 'catalogue']))->toBe([])
            ->and(problems($fields, ['anchor' => '']))->toBe([])
            ->and(problems($fields, ['anchor' => '2nd part']))->toHaveKey('anchor');
    });
});

it('lets a paragraph have line breaks, counting each as one character', function () {
    $fields = ['text' => Field::paragraph()->max(7)];

    expect(problems($fields, ['text' => "One\nTwo"]))->toBe([])
        ->and(problems($fields, ['text' => "One\nTwo!"]))->toBe(['text' => 'Use 7 characters at most.'])
        ->and(problems($fields, ['text' => "Bell\x07"]))->toBe(['text' => 'This holds characters that cannot be shown.']);
});

it('takes a choice only from its options, stored as text', function () {
    $fields = ['columns' => Field::choice(['2' => 'Two', '3' => 'Three'])];

    expect(problems($fields, ['columns' => '3']))->toBe([])
        ->and(problems($fields, ['columns' => 3]))->toBe(['columns' => 'Choose one of the options.'])
        ->and(problems($fields, ['columns' => '5']))->toBe(['columns' => 'Choose one of the options.']);
});

it('checks yes or no, numbers and dates', function () {
    $fields = [
        'shown' => Field::toggle(),
        'order' => Field::number()->between(1, 10),
        'closing' => Field::date(),
    ];

    expect(problems($fields, ['shown' => true, 'order' => 3, 'closing' => '2027-02-28']))->toBe([])
        ->and(problems($fields, ['shown' => 'yes', 'order' => 11, 'closing' => '2027-02-30']))->toBe([
            'shown' => 'This must be yes or no.',
            'order' => 'Use a number from 1 to 10.',
            'closing' => 'This must be a date.',
        ])
        ->and(problems($fields, ['order' => '3']))->toBe(['order' => 'This must be a whole number.']);
});

it('offers editors the 31 icons and refuses those of the interface', function () {
    $fields = ['icon' => Field::icon()];

    expect(problems($fields, ['icon' => 'cloud']))->toBe([])
        ->and(problems($fields, ['icon' => '']))->toBe([])
        ->and(problems($fields, ['icon' => 'menu']))->toBe(['icon' => 'Choose one of the icons.'])
        ->and(problems($fields, ['icon' => 'rocket']))->toBe(['icon' => 'Choose one of the icons.'])
        ->and(Field::icon()->describe()['icons'])->toHaveCount(31);
});

describe('list', function () {
    $cards = fn () => ['cards' => Field::list('Cards')->min(2)->max(3)->item(['title' => Field::text('Title')->required()])];

    it('names every item by its id', function () use ($cards) {
        $a = Ids::new();
        $value = ['cards' => [['id' => $a, 'title' => "Two\nlines"], ['title' => 'No id']]];

        expect(problems($cards(), $value))->toBe([
            "cards.{$a}.title" => 'Keep this on one line.',
            'cards.1' => 'This item has no id.',
        ]);
    });

    it('refuses two items with one id and more items than the limit on every save', function () use ($cards) {
        $a = Ids::new();
        $items = fn (int $count) => array_map(fn () => ['id' => Ids::new(), 'title' => 'T'], range(1, $count));

        expect(problems($cards(), ['cards' => [['id' => $a, 'title' => 'A'], ['id' => $a, 'title' => 'B']]]))
            ->toBe(["cards.{$a}" => 'Two items have the same id.'])
            ->and(problems($cards(), ['cards' => $items(4)]))->toBe(['cards' => 'Use 3 items at most.']);
    });

    it('asks for the least number of visible items before publishing only', function () use ($cards) {
        $one = ['cards' => [['id' => Ids::new(), 'title' => 'A'], ['id' => Ids::new(), 'title' => 'B', 'hidden' => true]]];

        expect(problems($cards(), $one))->toBe([])
            ->and(problems($cards(), $one, Check::Publish))->toBe(['cards' => 'Add at least 2 items before publishing.'])
            ->and(problems($cards(), [], Check::Publish))->toBe(['cards' => 'Add at least 2 items before publishing.']);
    });

    it('lets a hidden item stay unfinished', function () use ($cards) {
        $open = Ids::new();
        $hidden = Ids::new();
        $value = ['cards' => [['id' => Ids::new(), 'title' => 'A'], ['id' => $open, 'title' => ''], ['id' => $hidden, 'hidden' => true]]];

        expect(problems($cards(), $value, Check::Publish))->toBe(["cards.{$open}.title" => 'This is needed before publishing.']);
    });

    it('gives ids to items that have none and keeps those they have', function () use ($cards) {
        $a = Ids::new();
        $value = $cards()['cards']->withIds([['title' => 'New'], ['id' => $a, 'title' => 'Old'], ['id' => 'nonsense', 'title' => 'Bad']]);

        expect(Ids::isValid($value[0]['id']))->toBeTrue()
            ->and(array_key_first($value[0]))->toBe('id')
            ->and($value[1]['id'])->toBe($a)
            ->and(Ids::isValid($value[2]['id']))->toBeTrue();
    });
});

it('refuses fields that the definition does not name', function () {
    expect(problems(['heading' => Field::heading()], ['heading' => ['heading' => 'Hi', 'colour' => 'red'], 'style' => 'x']))->toEqual([
        'heading.colour' => "There is no field called 'colour' here.",
        'style' => "There is no field called 'style' here.",
    ]);
});

it('asks for a field that depends on another only when that one says so', function () {
    $fields = [
        'beside' => Field::choice(['none' => 'Nothing', 'video' => 'Video']),
        'video' => Field::file('Video')->accepts('video')->required()->when('beside', 'video'),
    ];

    expect(problems($fields, ['beside' => 'none'], Check::Publish))->toBe([])
        ->and(problems($fields, ['beside' => 'video'], Check::Publish))->toBe(['video' => 'This is needed before publishing.'])
        ->and(problems($fields, ['beside' => 'none', 'video' => 'not an id']))->toBe(['video' => 'Choose a file of Pictures & files.']);
});

describe('link', function () {
    $fields = fn () => ['link' => Field::link()];

    it('takes a page or a file by id, or a typed address of the allowed kinds', function (mixed $to) use ($fields) {
        expect(problems($fields(), ['link' => ['to' => $to, 'label' => 'Go']]))->toBe([]);
    })->with([
        'a page' => fn () => ['document' => Ids::new()],
        'a file' => fn () => ['file' => Ids::new()],
        'an anchor' => '#catalogue',
        'an address of this site' => '/it-services#catalogue',
        'https' => 'https://www.linkedin.com/company/dbaasltd-uk',
        'http' => 'http://example.com/page?x=1',
        'email' => 'mailto:admin@dbaasltd.com',
        'phone' => 'tel:+447480080202',
    ]);

    it('refuses any other address', function (mixed $to) use ($fields) {
        expect(problems($fields(), ['link' => ['to' => $to, 'label' => 'Go']]))->toHaveKey('link.to');
    })->with([
        'script' => 'javascript:alert(1)',
        'data' => 'data:text/html;base64,PHNjcmlwdD4=',
        'another site without a scheme' => '//evil.example',
        'a name and password' => 'https://user:secret@example.com',
        'a space' => 'https://example.com/a b',
        'a bad email' => 'mailto:nobody',
        'an empty anchor' => '#',
        'an unknown kind of id' => fn () => ['page' => Ids::new()],
        'two targets' => fn () => ['document' => Ids::new(), 'file' => Ids::new()],
    ]);

    it('offers only the text style when it is text only', function () {
        $fields = ['link' => Field::link()->textOnly()];

        expect(problems($fields, ['link' => ['to' => '#a', 'label' => 'Go', 'style' => 'text']]))->toBe([])
            ->and(problems($fields, ['link' => ['to' => '#a', 'label' => 'Go', 'style' => 'primary']]))->toBe(['link.style' => 'Choose one of the looks.']);
    });

    it('must be finished before publishing once it is started', function () use ($fields) {
        expect(problems($fields(), ['link' => []], Check::Publish))->toBe([])
            ->and(problems($fields(), ['link' => ['label' => 'Read more']], Check::Publish))->toBe(['link.to' => 'Choose where this link goes.'])
            ->and(problems($fields(), ['link' => ['to' => '#a']], Check::Publish))->toBe(['link.label' => 'Give this link its words.']);
    });
});

it('checks a picture by its parts and asks for the file before publishing', function () {
    $fields = ['picture' => Field::picture()->required()];

    expect(problems($fields, ['picture' => ['file' => Ids::new(), 'alt' => 'A meeting room', 'focalX' => 50, 'focalY' => 30]]))->toBe([])
        ->and(problems($fields, ['picture' => ['file' => 'x.jpg', 'focalX' => 120]]))->toBe([
            'picture.file' => 'Choose a file of Pictures & files.',
            'picture.focalX' => 'Use a number from 0 to 100.',
        ])
        ->and(problems($fields, ['picture' => ['alt' => 'Nothing chosen']], Check::Publish))->toBe(['picture.file' => 'Choose a picture before publishing.']);
});

it('keeps chosen entries in order, each once', function () {
    $fields = ['services' => Field::references('service')->max(2)];
    $a = Ids::new();

    expect(problems($fields, ['services' => [$a, Ids::new()]]))->toBe([])
        ->and(problems($fields, ['services' => [$a, $a]]))->toBe(['services' => 'The same one is chosen twice.'])
        ->and(problems($fields, ['services' => [Ids::new(), Ids::new(), Ids::new()]]))->toBe(['services' => 'Choose 2 at most.']);
});

describe('long text', function () {
    $tree = fn () => [
        ['type' => 'heading', 'level' => 2, 'content' => [['text' => 'Who we are']]],
        ['type' => 'paragraph', 'content' => [
            ['text' => 'We are '],
            ['text' => 'certified', 'bold' => true],
            ['link' => ['document' => Ids::new()], 'runs' => [['text' => ' to ISO 27001']]],
            ['link' => 'https://example.com', 'newTab' => true, 'runs' => [['text' => '.', 'italic' => true]]],
        ]],
        ['type' => 'list', 'ordered' => false, 'items' => [[['text' => 'One']], [['text' => 'Two']]]],
    ];

    it('stores our own tree', function () use ($tree) {
        expect(RichText::problems($tree()))->toBe([])
            ->and(RichText::plainText($tree()))->toBe("Who we are\nWe are certified to ISO 27001.\nOne\nTwo");
    });

    it('stores nothing else', function (mixed $value) {
        expect(RichText::problems($value))->not->toBe([]);
    })->with([
        'HTML' => '<p>Hello</p>',
        'an unknown block' => [['type' => 'table', 'rows' => []]],
        'a level 1 heading' => [['type' => 'heading', 'level' => 1, 'content' => [['text' => 'Hi']]]],
        'a style' => [['type' => 'paragraph', 'content' => [['text' => 'Hi', 'colour' => 'red']]]],
        'bold as no' => [['type' => 'paragraph', 'content' => [['text' => 'Hi', 'bold' => false]]]],
        'an empty run' => [['type' => 'paragraph', 'content' => [['text' => '']]]],
        'a line break' => [['type' => 'paragraph', 'content' => [['text' => "One\nTwo"]]]],
        'a script link' => [['type' => 'paragraph', 'content' => [['link' => 'javascript:alert(1)', 'runs' => [['text' => 'x']]]]]],
        'a link without words' => [['type' => 'paragraph', 'content' => [['link' => '#a', 'runs' => []]]]],
        'an empty list' => [['type' => 'list', 'ordered' => true, 'items' => []]],
    ]);

    it('is empty when it has no words', function () {
        $fields = ['body' => Field::longText()->required()];

        expect(problems($fields, ['body' => [['type' => 'paragraph', 'content' => []]]], Check::Publish))
            ->toBe(['body' => 'This is needed before publishing.']);
    });
});
