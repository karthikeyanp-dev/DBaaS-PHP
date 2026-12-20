<?php

use App\Media\PrivateFiles;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\Logo;
use App\Models\Media;
use App\Models\PrivateFile;
use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\MediaFiles;
use Tests\Support\Pages;

/*
| The content import (content:import) and the browser-test site's reset (e2e:reset).
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

/**
 * A copy of the prepared content to import from, changed by $change, with the real assets beside it. The prepared
 * content has no certificate PDF yet, so the copy gives ISO 9001 one.
 */
function preparedFolder(?Closure $change = null): string
{
    $folder = MediaFiles::folder().'/release';
    File::ensureDirectoryExists("{$folder}/content");
    File::ensureDirectoryExists("{$folder}/assets/certificates");
    foreach (File::directories(base_path('assets')) as $directory) {
        symlink($directory, "{$folder}/assets/".basename($directory));
    }

    $pdf = "%PDF-1.4\n% A certificate for the tests\n%%EOF\n";
    file_put_contents("{$folder}/assets/certificates/iso-9001.pdf", $pdf);

    $content = json_decode((string) file_get_contents(base_path('content/site-content.json')), true);
    $content['certificates'][0]['certificate'] = ['$media' => 'certificates/iso-9001.pdf'];
    $media = json_decode((string) file_get_contents(base_path('content/media.json')), true);
    $media[] = ['file' => 'certificates/iso-9001.pdf', 'alt' => 'ISO 9001 certificate', 'mimeType' => 'application/pdf', 'sha256' => hash('sha256', $pdf)];

    if ($change !== null) {
        $change($content, $media);
    }

    file_put_contents("{$folder}/content/site-content.json", json_encode($content));
    file_put_contents("{$folder}/content/media.json", json_encode($media));

    return $folder;
}

function contentRows(): array
{
    return collect(['documents', 'vacancies', 'certificates', 'logos', 'media', 'redirects', 'private_files', 'revisions'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();
}

it('fills an empty site with all the prepared content, live, once', function () {
    $folder = preparedFolder();
    $this->artisan('content:import', ['--from' => $folder])->assertSuccessful();

    expect(Document::query()->pluck('kind')->countBy()->sortKeys()->all())->toBe([
        'menu' => 1, 'page' => 9, 'policy' => 10, 'recipients' => 1, 'service' => 23, 'site' => 1, 'wording' => 1,
    ]);

    // Every document is live at the version it was made with, and History starts with it.
    expect(Document::query()->whereNull('published')->count())->toBe(0)
        ->and(Document::query()->whereColumn('draft_version', '!=', 'published_version')->count())->toBe(0)
        ->and(DB::table('revisions')->count())->toBe(46)
        ->and(DB::table('revisions')->distinct()->pluck('reason')->all())->toBe(['import']);

    // The 42 addresses, in exact case; what has no page of its own has none.
    $addresses = Document::query()->whereNotNull('live_slug')->pluck('live_slug')->all();
    expect($addresses)->toHaveCount(42)
        ->and($addresses)->toContain('home', 'Software-services', 'it-services', 'gdpr-policy')
        ->and($addresses)->not->toContain('software-services')
        ->and(Document::query()->whereIn('kind', ['site', 'menu', 'wording', 'recipients'])->whereNotNull('live_slug')->count())->toBe(0)
        ->and(DB::table('search_index')->whereIn('kind', ['page', 'service', 'policy'])->count())->toBe(42)
        // Careers shows the open roles and Accreditations the certificates: each is a row for that page.
        ->and(DB::table('search_index')->where('kind', 'vacancy')->distinct()->pluck('slug')->all())->toBe(['careers'])
        ->and(DB::table('search_index')->where('kind', 'certificate')->distinct()->pluck('slug')->all())->toBe(['accreditations'])
        ->and(DB::table('search_index')->where('body', '')->pluck('slug')->all())->toBe([])
        // A policy is found by the words of its text, which is long text.
        ->and(DB::table('search_index')->where('slug', 'privacy-policy')->value('body'))->toContain('Cookies are small text files stored on your computer');

    // The lists, in their order, with the certificate PDF in the private store and not among the public files.
    expect(Vacancy::query()->shown()->pluck('key')->all())->toBe(collect(json_decode((string) file_get_contents(base_path('content/site-content.json')), true)['vacancies'])->sortBy('sortOrder')->pluck('slug')->values()->all())
        ->and(Certificate::query()->shown()->count())->toBe(9)
        ->and(Logo::query()->shown()->count())->toBe(15)
        ->and(Media::query()->count())->toBe(63)
        ->and(Media::query()->where('name', 'iso-9001.pdf')->exists())->toBeFalse();

    $iso = Certificate::query()->shown()->firstOrFail();
    $pdf = PrivateFile::query()->findOrFail($iso->certificate_file_id);
    expect($iso->title)->toBe('ISO 9001')
        ->and($pdf->purpose)->toBe('certificate')
        ->and($pdf->mime_type)->toBe('application/pdf')
        ->and(file_get_contents(PrivateFiles::pathOf($pdf)))->toStartWith('%PDF-')
        ->and(PrivateFiles::pathOf($pdf))->toStartWith(MediaFiles::folder().'/files/');

    // The 301s go to their documents, so they follow a later change of address.
    $software = Document::query()->where('live_slug', 'Software-services')->firstOrFail();
    expect(DB::table('redirects')->where('reason', 'import')->count())->toBe(5)
        ->and(DB::table('redirects')->where('from_slug', 'software-services')->value('document_id'))->toBe($software->id);

    $home = Document::query()->where('live_slug', 'home')->firstOrFail();
    expect(array_column($home->published['sections'], 'type'))->toContain('statsCard', 'servicePortfolio', 'logoGrid')
        ->and($home->published['hero']['beside'])->toBe('video');

    $this->get('/')->assertOk()->assertSee('Core operational principles');
    $this->get('/contact')->assertOk();

    // A second run finds the site filled and changes nothing.
    $before = contentRows();
    $this->artisan('content:import', ['--from' => $folder])->assertFailed();
    expect(contentRows())->toBe($before);
});

it('never fills a site that has content already', function (string $table) {
    match ($table) {
        'documents' => Pages::make(live: true),
        'logos' => (new Logo(['status' => 'live']))->fillContent(['title' => 'A client', 'kind' => 'client'])->save(),
    };
    $before = contentRows();

    $this->artisan('content:import')
        ->expectsOutputToContain("The content tables are not empty ({$table})")
        ->assertFailed();

    expect(contentRows())->toBe($before);
})->with(['documents', 'logos']);

it('writes nothing when the prepared content is not ready', function () {
    $folder = preparedFolder(function (array &$content, array &$media): void {
        $content['pages'][0]['hero']['buttons'][0]['to'] = ['$ref' => 'page/not-there'];
        unset($content['services'][0]['title']);
    });

    $this->artisan('content:import', ['--from' => $folder])
        ->expectsOutputToContain('page/not-there is named but not there.')
        ->expectsOutputToContain('service consulting-services, title: This is needed before publishing.')
        ->assertFailed();

    expect(array_sum(contentRows()))->toBe(0);
});

it('refuses a file that is not the one media.json describes', function () {
    $folder = preparedFolder(function (array &$content, array &$media): void {
        $media[array_key_last($media)]['sha256'] = str_repeat('0', 64);
    });

    $this->artisan('content:import', ['--from' => $folder])
        ->expectsOutputToContain('assets/certificates/iso-9001.pdf is not the file content/media.json describes')
        ->assertFailed();

    expect(array_sum(contentRows()))->toBe(0);
});

it('refuses to reset any database whose name does not end in _e2e', function () {
    app()['env'] = 'local';
    Pages::make(live: true);

    expect(fn () => $this->artisan('e2e:reset'))->toThrow(RuntimeException::class, "refuses the database 'dbaas_test'");
    expect(Document::query()->count())->toBe(1);
});
