<?php

use App\Auth\CodeStep;
use App\Http\Middleware\EndStaleSessions;
use App\Models\Document;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Vite;
use Illuminate\Http\UploadedFile;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

/*
| The editor's page, its canvas and its JSON addresses (App\Http\Controllers\Admin\EditorController). Who may open
| them at all is walked in tests/Feature/Admin/AdminRoutesTest.php; this is what they do.
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function editorSignedIn(): User
{
    $editor = User::factory()->editor()->create();
    test()->actingAs($editor);
    $session = app('session')->driver();
    EndStaleSessions::start($session);
    CodeStep::passed($session, $editor);

    return $editor;
}

/** @return array<string, mixed> a save of the home page's heading */
function headingSave(Document $page, string $value, string $from = 'Tech powerhouse.', int $base = 1, string $batch = 'batch-0001'): array
{
    return ['doc' => $page->id, 'batch' => $batch, 'base' => $base, 'operations' => [
        ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => $value, 'from' => $from],
    ]];
}

it('opens the editor of a page with its draft, its definitions and its addresses', function () {
    $page = Pages::make(live: true);
    $page->draft = [...$page->draft, 'hero' => [...$page->draft['hero'], 'heading' => 'Only in the draft']];
    $page->draft_version = 2;
    $page->save();
    editorSignedIn();

    $response = $this->get('/admin/editor?page=home')->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('<meta name="csrf-token"', false)
        ->assertSee(app(Vite::class)->asset('resources/js/editor.ts'), false);

    preg_match('#<script type="application/json" id="cms-boot">(.*?)</script>#s', (string) $response->getContent(), $boot);
    $boot = json_decode($boot[1], true);

    expect($boot['document'])->toMatchArray(['id' => $page->id, 'version' => 2, 'isPublished' => false, 'live' => url('/')])
        ->and($boot['content']['hero']['heading'])->toBe('Only in the draft')
        ->and($boot['type']['fields']['hero']['section']['fields']['heading']['label'])->toBe('Main heading')
        ->and($boot['sections']['cardsGrid']['fields']['cards']['one'])->toBe('Card')
        ->and($boot['urls']['canvas'])->toBe(url('/admin/editor/canvas?doc='.$page->id))
        ->and(array_keys($boot['icons']))->toBe(['menu', 'arrow-right']);
});

it('finds a page by its exact address only', function () {
    Pages::make('Software-services');
    editorSignedIn();

    $this->get('/admin/editor?page=Software-services')->assertOk();
    $this->get('/admin/editor?page=software-services')->assertNotFound();
    $this->get('/admin/editor?page=../etc')->assertNotFound();
});

it('draws the canvas from the draft, with the marks and the canvas script, never cached', function () {
    $page = Pages::make(live: true);
    $page->draft = [...$page->draft, 'hero' => [...$page->draft['hero'], 'heading' => 'Only in the draft']];
    $page->save();
    editorSignedIn();

    $this->get('/admin/editor/canvas?doc='.$page->id)->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Only in the draft')
        ->assertSee('data-cms-canvas', false)
        ->assertSee('data-cms-path="hero.heading"', false)
        ->assertSee(app(Vite::class)->asset('resources/js/canvas.ts'), false);

    // Visitors still get what is published, with neither marks nor the canvas's script.
    $this->get('/')->assertOk()->assertDontSee('Only in the draft')
        ->assertDontSee(app(Vite::class)->asset('resources/js/canvas.ts'), false)
        ->assertDontSee('data-cms', false);
});

it('saves typed words, and draws again only the sections asked for', function () {
    $page = Pages::make(live: true);
    editorSignedIn();
    $section = $page->draft['sections'][0]['id'];

    $answer = $this->postJson('/admin/editor/save', [...headingSave($page, 'New words'), 'draw' => [$section]])->assertOk()->json();

    expect($answer['version'])->toBe(2)
        ->and($answer['isPublished'])->toBeFalse()
        ->and($answer['conflicts'])->toBe([])
        ->and($answer)->not->toHaveKey('latest')
        ->and(array_keys($answer['html']))->toBe([$section])
        ->and($answer['html'][$section])->toContain('data-cms-section="'.$section.'"')
        ->and($answer['order'])->toBe([$section, $page->draft['sections'][1]['id']])
        ->and($page->refresh()->draft['hero']['heading'])->toBe('New words');
});

it('gives the same answer to a batch sent again, and applies it once', function () {
    $page = Pages::make();
    editorSignedIn();

    $first = $this->postJson('/admin/editor/save', headingSave($page, 'Once'))->assertOk()->json();
    $again = $this->postJson('/admin/editor/save', headingSave($page, 'Once'))->assertOk()->json();

    expect($again['version'])->toBe($first['version'])->and($again['repeated'])->toBeTrue()
        ->and($page->refresh()->draft_version)->toBe(2);
});

it('asks the second of two people who changed the same heading, and sends every section with the latest draft', function () {
    $page = Pages::make();
    editorSignedIn();
    $this->postJson('/admin/editor/save', headingSave($page, 'From the first', batch: 'first-0001'))->assertOk();

    $answer = $this->postJson('/admin/editor/save', headingSave($page, 'From the second', batch: 'second-001'))->assertOk()->json();

    expect($answer['conflicts'][0]['problem'])->toBe(['reason' => 'changed', 'current' => 'From the first'])
        ->and($answer['latest']['content']['hero']['heading'])->toBe('From the first')
        ->and(array_keys($answer['html']))->toBe(['hero', ...$answer['order']])
        ->and($answer['html']['hero'])->toContain('From the first');
});

it('refuses a save it cannot read, and pages it does not know', function () {
    $page = Pages::make();
    editorSignedIn();

    $this->postJson('/admin/editor/save', ['doc' => $page->id, 'batch' => 'x', 'base' => 1, 'operations' => []])
        ->assertUnprocessable()->assertJson(['message' => 'This save has no batch id.']);
    $this->postJson('/admin/editor/save', [...headingSave($page, 'A'), 'operations' => [['type' => 'drop']]])
        ->assertUnprocessable();
    $this->postJson('/admin/editor/save', [...headingSave($page, 'A'), 'doc' => '01HZZZZZZZZZZZZZZZZZZZZZZZ'])->assertNotFound();
});

it('lists what changed and what is missing for the Publish window, this page first', function () {
    $page = Pages::make(live: true);
    $other = Pages::make('contact');
    $settled = Pages::make('about', live: true);
    editorSignedIn();
    $this->postJson('/admin/editor/save', ['doc' => $page->id, 'batch' => 'batch-0002', 'base' => 1, 'operations' => [
        ['type' => 'set', 'path' => ['hero', 'heading'], 'value' => '', 'from' => 'Tech powerhouse.'],
        ['type' => 'move', 'path' => Pages::cardsPath($page), 'id' => $page->draft['sections'][0]['cards'][0]['id'], 'after' => $page->draft['sections'][0]['cards'][1]['id']],
    ]])->assertOk();

    $documents = $this->getJson('/admin/editor/changes?doc='.$page->id)->assertOk()->json('documents');

    expect(array_column($documents, 'id'))->toBe([$page->id, $other->id])
        ->and($documents[0]['thisPage'])->toBeTrue()
        ->and($documents[0]['version'])->toBe(2)
        ->and(array_column($documents[0]['changes'], 'label'))->toBe([
            'Top of the page › Main heading',
            'Cards “Core operational principles” › Cards: in a new order',
        ])
        ->and($documents[0]['problems'])->toBe([['path' => 'hero.heading', 'message' => 'This is needed before publishing.']])
        ->and($documents[1]['changes'])->toBe([['path' => '', 'label' => 'A new page: nothing of it is live yet.']])
        ->and(array_column($documents, 'id'))->not->toContain($settled->id);
});

it('lists in the Publish window a picture that Publish would refuse, so it never offers what cannot go live', function () {
    $page = Pages::make(live: true);
    editorSignedIn();
    $pdf = $this->post('/admin/editor/upload', ['file' => UploadedFile::fake()->createWithContent('cover.png', MediaFiles::png(800, 600))])->json('picture.id');
    Media::query()->whereKey($pdf)->update(['kind' => 'pdf']);

    // Written straight into the draft, as an older save or an import could have left it.
    $page->draft = [...$page->draft, 'hero' => [...$page->draft['hero'], 'beside' => 'image', 'image' => ['file' => $pdf, 'alt' => 'Cover']]];
    $page->draft_version = 2;
    $page->save();

    $listed = $this->getJson('/admin/editor/changes?doc='.$page->id)->assertOk()->json('documents.0.problems');
    $refused = $this->postJson('/admin/editor/publish', ['versions' => [$page->id => 2]])->assertOk()->json('problems.'.$page->id);

    expect($listed)->toBe([['path' => 'hero.image.file', 'message' => 'Choose a picture of Pictures & files.']])
        ->and($refused)->toBe($listed);
});

it('publishes the versions the window showed, and refuses a version that is not the latest', function () {
    $page = Pages::make(live: true);
    editorSignedIn();
    $this->postJson('/admin/editor/save', headingSave($page, 'Published words'))->assertOk();

    $this->postJson('/admin/editor/publish', ['versions' => [$page->id => 1]])->assertOk()
        ->assertJson(['published' => false, 'stale' => [$page->id]]);
    $this->get('/')->assertDontSee('Published words');

    $answer = $this->postJson('/admin/editor/publish', ['versions' => [$page->id => 2]])->assertOk()->json();
    expect($answer['published'])->toBeTrue()->and($answer['milliseconds'])->toBeInt();
    $this->get('/')->assertSee('Published words');
});

it('lists the pictures of Pictures & files, and finds them by name', function () {
    editorSignedIn();
    $this->post('/admin/editor/upload', ['file' => UploadedFile::fake()->createWithContent('office.png', MediaFiles::png(800, 600))])->assertOk();
    $this->post('/admin/editor/upload', ['file' => UploadedFile::fake()->createWithContent('team.jpg', MediaFiles::jpeg(640, 480))])->assertOk();

    $all = $this->getJson('/admin/editor/pictures')->assertOk()->json('pictures');
    expect(array_column($all, 'name'))->toEqualCanonicalizing(['office.png', 'team.jpg'])
        ->and($all[0]['src'])->toStartWith('/media/');

    expect(array_column($this->getJson('/admin/editor/pictures?q=tea')->json('pictures'), 'name'))->toBe(['team.jpg']);
});

it('adds a picture from the computer, and refuses anything that is not a picture', function () {
    editorSignedIn();

    $picture = $this->post('/admin/editor/upload', ['file' => UploadedFile::fake()->createWithContent('Wide view.png', MediaFiles::png(1600, 500))], ['Accept' => 'application/json'])
        ->assertOk()->json('picture');
    expect(Media::query()->find($picture['id'])?->kind)->toBe('image')->and($picture['width'])->toBe(1600);

    $this->post('/admin/editor/upload', ['file' => UploadedFile::fake()->createWithContent('price list.pdf', MediaFiles::pdf())], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJson(['message' => 'Choose a picture: a JPEG, PNG, WebP, AVIF or GIF file.']);
    expect(Media::query()->count())->toBe(1);
});

it('replaces a picture with one of Pictures & files, and refuses a file that is not a picture', function () {
    $page = Pages::make(live: true);
    editorSignedIn();
    $picture = $this->post('/admin/editor/upload', ['file' => UploadedFile::fake()->createWithContent('cover.png', MediaFiles::png(800, 600))])->json('picture');
    $page->draft = [...$page->draft, 'hero' => [...$page->draft['hero'], 'beside' => 'image']];
    $page->save();

    $answer = $this->postJson('/admin/editor/save', ['doc' => $page->id, 'batch' => 'picture-01', 'base' => 1, 'draw' => ['hero'], 'operations' => [
        ['type' => 'set', 'path' => ['hero', 'image', 'file'], 'value' => $picture['id'], 'from' => null],
    ]])->assertOk()->json();

    expect($answer['conflicts'])->toBe([])->and($answer['html']['hero'])->toContain('/media/'.$picture['id'].'/');
});
