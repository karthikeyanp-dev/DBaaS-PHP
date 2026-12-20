<?php

use App\Cms\Draw;
use App\Cms\GoLive;
use App\Cms\Ids;
use App\Cms\PageCache;
use App\Cms\SaveDraft;
use App\Cms\Sections;
use App\Media\MediaLibrary;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

// Going live (BUILD-PLAN.md, architecture 5): Publish with the version check, the revision, redirects, search rebuilt in
// full, and the page cache with its generation number.

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function setHeading(Document $page, User $by, string $value, string $batch): array
{
    $page->refresh();

    return app(SaveDraft::class)->save($page->id, $by, $batch, $page->draft_version, [
        ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => $value, 'from' => $page->draft['hero']['heading']],
    ]);
}

it('publishes the draft that was shown, with a revision, and visitors see it', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();
    $saved = setHeading($page, $editor, 'Published heading', 'batch-golive-01');

    $answer = app(GoLive::class)->publish([$page->id => $saved['version']], $editor);

    $page->refresh();
    expect($answer['published'])->toBeTrue()
        ->and($answer['documents'])->toBe([$page->id => ['version' => 2, 'isPublished' => true]])
        ->and($answer['milliseconds'])->toBeInt()
        ->and($page->published['hero']['heading'])->toBe('Published heading')
        ->and($page->published_version)->toBe(2)
        ->and($page->published_by)->toBe($editor->id)
        ->and($page->isPublished())->toBeTrue()
        ->and(DB::table('revisions')->where('document_id', $page->id)->where('reason', 'publish')->value('draft_version'))->toBe(2);

    $this->get('/')->assertOk()->assertSee('Published heading');
});

it('publishes nothing when a draft changed after the Publish window was opened', function () {
    $page = Pages::make(live: true);
    [$one, $two] = User::factory()->editor()->count(2)->create()->all();
    $shown = setHeading($page, $one, 'Seen in the window', 'batch-golive-02')['version'];
    setHeading($page, $two, 'Changed meanwhile', 'batch-golive-03');
    $generation = PageCache::generation();

    $answer = app(GoLive::class)->publish([$page->id => $shown], $one);

    expect($answer)->toMatchArray(['published' => false, 'stale' => [$page->id]])
        ->and($page->fresh()?->published['hero']['heading'])->toBe('Tech powerhouse.')
        ->and(PageCache::generation())->toBe($generation);
});

it('publishes nothing that is not finished, and says what is missing', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();
    $saved = setHeading($page, $editor, '', 'batch-golive-04');

    $answer = app(GoLive::class)->publish([$page->id => $saved['version']], $editor);

    expect($answer['published'])->toBeFalse()
        ->and($answer['problems'][$page->id])->toContain(['path' => 'hero.heading', 'message' => 'This is needed before publishing.'])
        ->and($page->fresh()?->published['hero']['heading'])->toBe('Tech powerhouse.');
});

it('publishes nothing that points at a picture which is not a picture or not there, however it got into the draft', function (string $which) {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();
    $library = app(MediaLibrary::class);
    $files = [
        'pdf' => $library->store(MediaFiles::write('brochure.pdf', MediaFiles::pdf()), 'brochure.pdf')->media->id,
        'picture' => $library->store(MediaFiles::write('team.png', MediaFiles::png(300, 100)), 'team.png')->media->id,
        'gone' => Ids::new(),
    ];

    // Written straight into the draft, as an older save or an import could have left it.
    $draft = $page->draft;
    $draft['hero']['beside'] = 'image';
    $draft['hero']['image'] = ['file' => $files[$which], 'alt' => 'The team'];
    $draft['hero']['buttons'][0]['link']['to'] = ['file' => $files['gone']];
    $page->draft = $draft;
    $page->draft_version = 2;
    $page->save();
    $generation = PageCache::generation();

    $answer = app(GoLive::class)->publish([$page->id => 2], $editor);
    $problems = $answer['problems'][$page->id] ?? [];

    // The link to a file that is not there is refused in every case; the picture only when it is wrong.
    expect($answer['published'])->toBeFalse()
        ->and($problems)->toContain(['path' => 'hero.buttons.'.$page->draft['hero']['buttons'][0]['id'].'.link.to', 'message' => 'Choose a file of Pictures & files that fits here.'])
        ->and(in_array(['path' => 'hero.image.file', 'message' => 'Choose a picture of Pictures & files.'], $problems, true))->toBe($which !== 'picture')
        ->and($page->fresh()?->published['hero']['heading'])->toBe('Tech powerhouse.')
        ->and(PageCache::generation())->toBe($generation);
})->with(['a PDF' => 'pdf', 'a file that is not there' => 'gone', 'a real picture' => 'picture']);

it('publishes a draft whose pictures and files are all in Pictures & files and of the right kind', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();
    $library = app(MediaLibrary::class);
    $picture = $library->store(MediaFiles::write('team.png', MediaFiles::png(300, 100)), 'team.png')->media->id;
    $pdf = $library->store(MediaFiles::write('brochure.pdf', MediaFiles::pdf()), 'brochure.pdf')->media->id;

    $draft = $page->draft;
    $draft['hero']['beside'] = 'image';
    $draft['hero']['image'] = ['file' => $picture, 'alt' => 'The team'];
    $draft['hero']['buttons'][0]['link']['to'] = ['file' => $pdf];
    $page->draft = $draft;
    $page->draft_version = 2;
    $page->save();

    expect(app(GoLive::class)->publish([$page->id => 2], $editor)['published'])->toBeTrue();
});

it('refuses a link inside long text to a file that is not in Pictures & files', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();
    $pdf = app(MediaLibrary::class)->store(MediaFiles::write('brochure.pdf', MediaFiles::pdf()), 'brochure.pdf')->media->id;
    $link = fn (string $file) => ['link' => ['file' => $file], 'runs' => [['text' => 'the brochure']]];
    $text = Sections::get('richText')->create(['content' => [
        ['type' => 'paragraph', 'content' => [['text' => 'Read '], $link($pdf)]],
        ['type' => 'list', 'ordered' => false, 'items' => [[$link(Ids::new())]]],
    ]]);

    $draft = $page->draft;
    $draft['sections'][] = $text;
    $page->draft = $draft;
    $page->draft_version = 2;
    $page->save();

    expect(app(GoLive::class)->publish([$page->id => 2], $editor)['problems'][$page->id] ?? [])
        ->toBe([['path' => "sections.{$text['id']}.content", 'message' => 'Choose a file of Pictures & files that fits here.']]);
});

it('keeps a drawn page in the cache, at its own address in exact case', function () {
    Pages::make(live: true);
    Pages::make('Software-services', live: true);

    $this->get('/')->assertOk();
    $this->get('/Software-services')->assertOk();
    $this->get('/?utm_source=mail')->assertOk();
    $this->get('/software-services')->assertNotFound();

    $root = PageCache::root();
    expect(file_get_contents("{$root}/home.html"))->toContain('Tech powerhouse.')->not->toContain('data-cms')
        ->and(is_file("{$root}/pages/Software-services.html"))->toBeTrue()
        ->and(glob("{$root}/pages/*"))->toHaveCount(1)
        ->and(file_get_contents("{$root}/.htaccess"))->toBe(PageCache::HTACCESS);
});

it('empties the whole cache after a publish, and the next visit draws the new page', function () {
    $page = Pages::make(live: true);
    Pages::make('about', live: true);
    $editor = User::factory()->editor()->create();
    $this->get('/');
    $this->get('/about');
    $before = PageCache::generation();

    $saved = setHeading($page, $editor, 'After the publish', 'batch-golive-05');
    // A draft never reaches the cache.
    $this->get('/')->assertSee('Tech powerhouse.');
    app(GoLive::class)->publish([$page->id => $saved['version']], $editor);

    $root = PageCache::root();
    expect(PageCache::generation())->toBe($before + 1)
        ->and(is_file("{$root}/home.html"))->toBeFalse()
        ->and(is_dir("{$root}/pages"))->toBeFalse();

    $this->get('/')->assertSee('After the publish');
    expect(file_get_contents("{$root}/home.html"))->toContain('After the publish');
});

it('never keeps a page that was drawn before a publish and finished after it', function () {
    $page = Pages::make(live: true);
    $editor = User::factory()->editor()->create();

    // A visitor's render notes the number and reads the old page …
    $generation = PageCache::generation();
    $old = Draw::page($page->fresh() ?? $page);

    // … somebody publishes meanwhile …
    $saved = setHeading($page, $editor, 'Newer heading', 'batch-golive-06');
    app(GoLive::class)->publish([$page->id => $saved['version']], $editor);

    // … and the old render finishes last: it is not kept.
    expect(PageCache::store(Document::HOME, $old, $generation))->toBeFalse()
        ->and(is_file(PageCache::root().'/home.html'))->toBeFalse()
        ->and(glob(PageCache::root().'/.writing-*'))->toBe([]);
});

it('stores no page for an address the cache rule would never serve', function (string $slug) {
    expect(PageCache::store($slug, '<p>x</p>', PageCache::generation()))->toBeFalse();
})->with(['../admin', 'a/b', 'café', '']);

it('rebuilds search in full from what is live, without hidden parts or settings', function () {
    $content = Pages::content();
    $content['sections'][0]['cards'][1]['hidden'] = true;
    $content['sections'][0]['anchor'] = 'anchorname';
    $page = Pages::make(live: true, content: $content);
    Pages::make('draft-only');
    DB::table('search_index')->insert(['document_id' => 'gone', 'kind' => 'page', 'slug' => 'gone', 'title' => 'Gone', 'description' => '', 'body' => '']);
    $editor = User::factory()->editor()->create();

    app(GoLive::class)->publish([$page->id => 1], $editor);

    $rows = DB::table('search_index')->get();
    expect($rows)->toHaveCount(1)
        ->and($rows[0]->slug)->toBe('home')
        ->and($rows[0]->title)->toBe('Home')
        ->and($rows[0]->description)->toBe('Engineered for operational excellence.')
        ->and($rows[0]->body)->toContain('Tech powerhouse. Design visionaries.')->toContain('Cost-efficient IT outsourcing')
        ->toContain('Call +44 7480 080202')->not->toContain('Precision digital visualisation')->not->toContain('anchorname');
});

it('leaves a 301 at the old address when the address changes, and takes it back when the page returns', function () {
    $page = Pages::make('about-us', live: true);
    $editor = User::factory()->editor()->create();

    $page->draft_slug = 'about';
    $page->save();
    app(GoLive::class)->publish([$page->id => 1], $editor);

    expect($page->fresh()?->live_slug)->toBe('about')
        ->and(DB::table('redirects')->where('from_slug', 'about-us')->value('document_id'))->toBe($page->id);

    $page->refresh();
    $page->draft_slug = 'about-us';
    $page->save();
    app(GoLive::class)->publish([$page->id => 1], $editor);

    expect(DB::table('redirects')->where('from_slug', 'about-us')->exists())->toBeFalse()
        ->and(DB::table('redirects')->where('from_slug', 'about')->value('document_id'))->toBe($page->id);
});

it('still serves the page when the cache cannot be written', function () {
    Pages::make(live: true);
    // A file where the cache folder should be: nothing can be stored there.
    $blocked = dirname(PageCache::root()).'/blocked';
    @mkdir(dirname($blocked), 0755, true);
    file_put_contents($blocked, '');
    config(['page-cache.root' => $blocked]);

    $this->get('/')->assertOk()->assertSee('Tech powerhouse.');
});
