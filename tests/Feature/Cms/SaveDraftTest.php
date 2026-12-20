<?php

use App\Cms\Ids;
use App\Cms\SaveDraft;
use App\Media\MediaLibrary;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

// Saving a batch of operations into the draft: applied once, two people on one page, the answer.

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function heading(string $value, string $from): array
{
    return ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => $value, 'from' => $from];
}

/** A file in Pictures & files, by its id. */
function fileInLibrary(string $name, string $bytes): string
{
    return app(MediaLibrary::class)->store(MediaFiles::write($name, $bytes), $name)->media->id;
}

it('saves a batch into the draft and counts the version up', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();

    $answer = app(SaveDraft::class)->save($page->id, $editor, 'batch-0001', 1, [heading('Hello', 'Tech powerhouse.')]);

    $page->refresh();
    expect($answer)->toBe(['version' => 2, 'isPublished' => false, 'conflicts' => []])
        ->and($page->draft['hero']['heading'])->toBe('Hello')
        ->and($page->published['hero']['heading'])->toBe('Tech powerhouse.')
        ->and($page->changed_by)->toBe($editor->id);
});

it('applies a batch sent again after a lost answer once, and gives the same answer', function () {
    $page = Pages::make();
    $editor = User::factory()->editor()->create();
    $path = Pages::cardsPath($page);
    [$first, , $third] = array_column($page->draft['sections'][0]['cards'], 'id');
    $batch = [
        heading('Hello', 'Tech powerhouse.'),
        ['type' => 'move', 'path' => $path, 'id' => $first, 'after' => $third],
    ];

    $answer = app(SaveDraft::class)->save($page->id, $editor, 'batch-lost-answer', 1, $batch);
    $again = app(SaveDraft::class)->save($page->id, $editor, 'batch-lost-answer', 1, $batch);

    $page->refresh();
    expect($again)->toBe([...$answer, 'repeated' => true])
        ->and($page->draft_version)->toBe(2)
        ->and(array_column($page->draft['sections'][0]['cards'], 'id')[2])->toBe($first)
        ->and(DB::table('applied_saves')->where('document_id', $page->id)->count())->toBe(1);
});

it('keeps a PDF or a missing file out of a picture, whether the whole picture or only its file is set', function () {
    $page = Pages::make();
    $editor = User::factory()->editor()->create();
    $picture = fileInLibrary('team.png', MediaFiles::png(300, 100));
    $pdf = fileInLibrary('brochure.pdf', MediaFiles::pdf());
    $refused = ['reason' => 'refused', 'message' => 'Choose a picture of Pictures & files.'];
    $save = fn (string $batch, int $base, array $operation): array => app(SaveDraft::class)->save($page->id, $editor, $batch, $base, [$operation]);

    $whole = $save('batch-files-01', 1, ['type' => 'set', 'path' => ['hero', 'image'], 'value' => ['file' => $pdf], 'from' => null]);
    $nested = $save('batch-files-02', 1, ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $pdf, 'from' => null]);
    $missing = $save('batch-files-03', 1, ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => Ids::new(), 'from' => null]);

    expect($whole['conflicts'][0]['problem'])->toBe($refused)
        ->and($nested['conflicts'][0]['problem'])->toBe($refused)
        ->and($missing['conflicts'][0]['problem'])->toBe($refused)
        ->and($page->fresh()?->draft['hero'])->not->toHaveKey('image')
        ->and($page->fresh()?->draft_version)->toBe(1);

    // A real picture still goes in.
    $saved = $save('batch-files-04', 1, ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $picture, 'from' => null]);

    expect($saved['conflicts'])->toBe([])
        ->and($page->fresh()?->draft['hero']['image'])->toBe(['file' => $picture]);
});

it('keeps both changes when two people change different things', function () {
    $page = Pages::make();
    [$one, $two] = User::factory()->editor()->count(2)->create()->all();

    app(SaveDraft::class)->save($page->id, $one, 'batch-one-0001', 1, [heading('Mine', 'Tech powerhouse.')]);
    $answer = app(SaveDraft::class)->save($page->id, $two, 'batch-two-0001', 1, [
        ['type' => 'set', 'path' => ['hero', 'eyebrow'], 'value' => 'Theirs', 'from' => 'Future-ready IT services'],
    ]);

    $page->refresh();
    expect($page->draft['hero']['heading'])->toBe('Mine')
        ->and($page->draft['hero']['eyebrow'])->toBe('Theirs')
        ->and($answer['conflicts'])->toBe([])
        // The second editor started from version 1, so it is sent the draft as it is now.
        ->and($answer['latest']['version'])->toBe(3)
        ->and($answer['latest']['content']['hero']['heading'])->toBe('Mine');
});

it('asks the second of two people who change the same heading, and overwrites nothing', function () {
    $page = Pages::make();
    [$one, $two] = User::factory()->editor()->count(2)->create()->all();

    app(SaveDraft::class)->save($page->id, $one, 'batch-one-0002', 1, [heading('First', 'Tech powerhouse.')]);
    $answer = app(SaveDraft::class)->save($page->id, $two, 'batch-two-0002', 1, [heading('Second', 'Tech powerhouse.')]);

    expect($page->fresh()?->draft['hero']['heading'])->toBe('First')
        ->and($answer['version'])->toBe(2)
        ->and($answer['conflicts'])->toBe([[
            'operation' => heading('Second', 'Tech powerhouse.'),
            'problem' => ['reason' => 'changed', 'current' => 'First'],
        ]])
        ->and($answer['latest']['content']['hero']['heading'])->toBe('First');

    // The second person chooses to keep their own words: a new set, from what is there now.
    $chosen = app(SaveDraft::class)->save($page->id, $two, 'batch-two-0003', 2, [heading('Second', 'First')]);
    expect($chosen['conflicts'])->toBe([])->and($page->fresh()?->draft['hero']['heading'])->toBe('Second');
});

it('says when visitors see exactly the draft again', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();

    app(SaveDraft::class)->save($page->id, $editor, 'batch-undo-0001', 1, [heading('Hello', 'Tech powerhouse.')]);
    $undone = app(SaveDraft::class)->save($page->id, $editor, 'batch-undo-0002', 2, [heading('Tech powerhouse.', 'Hello')]);

    expect($undone['isPublished'])->toBeTrue()->and($undone['version'])->toBe(3);
});

it('refuses a batch it cannot read, and saves none of it', function (string $batch, array $operations) {
    $page = Pages::make();
    $editor = User::factory()->editor()->create();

    expect(fn () => app(SaveDraft::class)->save($page->id, $editor, $batch, 1, $operations))->toThrow(InvalidArgumentException::class)
        ->and($page->fresh()?->draft_version)->toBe(1);
})->with([
    'no batch id' => ['', [heading('Hello', 'Tech powerhouse.')]],
    'an unreadable change' => ['batch-unread-1', [heading('Hello', 'Tech powerhouse.'), ['type' => 'drop']]],
]);

it('does not save into a page in the bin', function () {
    $page = Pages::make();
    $page->deleted_at = now();
    $page->save();

    app(SaveDraft::class)->save($page->id, User::factory()->editor()->create(), 'batch-binned-1', 1, [heading('Hello', 'Tech powerhouse.')]);
})->throws(ModelNotFoundException::class);

it('forgets batches after a day', function () {
    $page = Pages::make();
    $editor = User::factory()->editor()->create();
    app(SaveDraft::class)->save($page->id, $editor, 'batch-old-0001', 1, [heading('Hello', 'Tech powerhouse.')]);
    DB::table('applied_saves')->update(['created_at' => now()->subHours(25)]);

    app(SaveDraft::class)->save($page->id, $editor, 'batch-new-0001', 2, [heading('Again', 'Hello')]);

    expect(DB::table('applied_saves')->pluck('batch')->all())->toBe(['batch-new-0001'])
        ->and(Document::query()->find($page->id)?->draft_version)->toBe(3);
});
