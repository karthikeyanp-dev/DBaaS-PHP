<?php

use App\Models\Document;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// The documents table on MariaDB and on MySQL: exact-case addresses, one owner per live address, the bin freeing it.

function liveDocument(string $slug): Document
{
    $document = new Document;
    $document->kind = 'page';
    $document->draft_slug = $slug;
    $document->live_slug = $slug;
    $document->draft = ['title' => $slug];
    $document->published = ['title' => $slug];
    $document->save();

    return $document;
}

it('keeps /Software-services and /software-services apart', function () {
    liveDocument('Software-services');
    liveDocument('software-services');

    expect(Document::query()->where('live_slug', 'Software-services')->count())->toBe(1)
        ->and(Document::query()->where('draft_slug', 'software-services')->count())->toBe(1);
});

it('refuses a second document at the same live address', function () {
    liveDocument('contact');
    liveDocument('contact');
})->throws(QueryException::class);

it('frees the address of a document in the bin', function () {
    $old = liveDocument('contact');
    $old->deleted_at = now();
    $old->save();

    $new = liveDocument('contact');

    expect(Document::query()->live()->pluck('id')->all())->toBe([$new->id]);
});

it('stores content as JSON read in PHP, letters and slashes as they are', function () {
    $document = liveDocument('about');
    $document->draft = ['title' => 'Café — “quotes” / 99.9%', 'list' => [], 'group' => ['a' => 1]];
    $document->save();

    $raw = (string) DB::table('documents')->where('id', $document->id)->value('draft');

    expect($raw)->toContain('Café — “quotes” / 99.9%')
        ->and($document->fresh()?->draft)->toBe(['title' => 'Café — “quotes” / 99.9%', 'list' => [], 'group' => ['a' => 1]]);
});

it('compares the content, not the order of names, for "everything is live"', function () {
    $document = liveDocument('about');
    $document->draft = ['b' => ['y' => 1, 'x' => 2], 'a' => [1, 2]];
    $document->published = ['a' => [1, 2], 'b' => ['x' => 2, 'y' => 1]];

    expect($document->isPublished())->toBeTrue();

    $document->published = ['a' => [2, 1], 'b' => ['x' => 2, 'y' => 1]];
    expect($document->isPublished())->toBeFalse();
});
