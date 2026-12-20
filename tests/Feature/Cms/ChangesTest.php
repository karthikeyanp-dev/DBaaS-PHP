<?php

use App\Cms\Changes;
use App\Cms\Documents;
use App\Cms\Sections;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Pages;

/*
| The lines of the Publish window (App\Cms\Changes): what differs between what visitors see and the draft, in the
| words of the definitions.
*/

/** @return list<string> */
function changeLabels(?array $published, array $draft): array
{
    return array_column(Changes::between(Documents::get('page'), $published, $draft), 'label');
}

it('says a page that was never published is new', function () {
    expect(changeLabels(null, Pages::content()))->toBe(['A new page: nothing of it is live yet.']);
});

it('finds nothing when the draft is what visitors see, even with empty words written differently', function () {
    $content = Pages::content();
    $draft = $content;
    $draft['hero']['eyebrow'] = $content['hero']['eyebrow'];
    $draft['hero']['badge'] = '';

    expect(changeLabels($content, $draft))->toBe([]);
});

it('names each changed field, and the section by its heading', function () {
    $published = Pages::content();
    $draft = $published;
    $draft['hero']['heading'] = 'Changed';
    $draft['hero']['buttons'][0]['link']['label'] = 'Other words';
    $draft['sections'][0]['cards'][1]['title'] = 'Changed too';
    $draft['sections'][1]['heading'] = 'Ready?';

    expect(changeLabels($published, $draft))->toBe([
        'Top of the page › Main heading',
        'Top of the page › Button 1',
        'Cards “Core operational principles” › Card 2 › Title',
        'Call to action “Ready?” › Heading',
    ]);
});

it('says when items were added, deleted or put in a new order', function () {
    $published = Pages::content();
    $draft = $published;
    $cards = $published['sections'][0]['cards'];
    $draft['sections'][0]['cards'] = [$cards[1], $cards[0], [...$cards[2], 'id' => '01JADDEDCARD0000000000000A']];

    expect(changeLabels($published, $draft))->toBe([
        'Cards “Core operational principles” › Card 3: added',
        'Cards “Core operational principles” › Card deleted',
        'Cards “Core operational principles” › Cards: in a new order',
    ]);
});

it('says when a section was added, deleted, moved or hidden', function () {
    $published = Pages::content();
    $draft = $published;
    $draft['sections'] = [[...$published['sections'][1], 'hidden' => true], $published['sections'][0]];

    expect(changeLabels($published, $draft))->toBe([
        'Call to action “Ready to modernise your infrastructure?” › Hidden from visitors',
        'The sections are in a new order',
    ]);

    $draft['sections'] = [$published['sections'][0], Sections::get('cta')->create(['heading' => 'Another'])];
    expect(changeLabels($published, $draft))->toBe(['Call to action “Another”: added', 'Call to action: deleted']);
});

it('lets nobody switched off open, change or publish a page', function () {
    $page = Pages::make();
    $editor = User::factory()->editor()->create();
    $off = User::factory()->editor()->switchedOff()->create();

    foreach (['view', 'update', 'publish'] as $ability) {
        expect(Gate::forUser($editor)->allows($ability, $page))->toBeTrue()
            ->and(Gate::forUser($off)->allows($ability, $page))->toBeFalse();
    }
    expect(Document::query()->count())->toBe(1);
});
