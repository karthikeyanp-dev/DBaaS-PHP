<?php

use App\Media\Detected;
use App\Media\FileKind;
use App\Media\MediaFolders;
use App\Media\MediaLibrary;
use App\Media\PictureMaker;
use App\Media\RefusedFile;
use App\Models\Media;
use App\Models\MediaVersion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\Support\MediaFiles;

/*
| Storing a file: judged, resized or cleaned, public files under /media/<id>/<version>/, originals of pictures in the
| private store, the same file only once (docs/decisions.md, "Pictures and files").
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function storeFile(string $name, string $bytes, string $alt = 'A description'): Media
{
    return app(MediaLibrary::class)->store(MediaFiles::write($name, $bytes), $name, ['alt' => $alt])->media;
}

/** @return list<string> every file under a folder, relative to it */
function filesUnder(string $folder): array
{
    if (! is_dir($folder)) {
        return [];
    }

    $files = array_map(
        fn (SplFileInfo $file): string => str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1)),
        File::allFiles($folder, hidden: true),
    );
    sort($files);

    return $files;
}

it('stores a picture as WebP widths, with its original kept private', function () {
    $person = User::factory()->editor()->create();
    $stored = app(MediaLibrary::class)->store(
        MediaFiles::write('upload.tmp', MediaFiles::jpeg(700, 350)),
        'Team at Snow Hill.JPG',
        ['alt' => 'The team outside the office', 'caption' => 'Birmingham, 2026'],
        $person,
    );
    $media = $stored->media;
    $version = $media->current;

    expect($stored->alreadyThere)->toBeFalse()
        ->and($media->kind)->toBe(Detected::PICTURE)
        ->and($media->name)->toBe('Team at Snow Hill.jpg')
        ->and($media->alt)->toBe('The team outside the office')
        ->and($media->caption)->toBe('Birmingham, 2026')
        ->and([$media->focal_x, $media->focal_y])->toBe([50, 50])
        ->and($media->created_by)->toBe($person->id)
        ->and($version)->not->toBeNull();

    expect($version->version)->toBe(1)
        ->and($version->mime_type)->toBe('image/jpeg')
        ->and([$version->width, $version->height])->toBe([700, 350])
        ->and($version->pictureWidths())->toBe([160, 320, 480, 640, 700])
        ->and($version->public_name)->toBe('team-at-snow-hill')
        ->and($version->url())->toBe("/media/{$media->id}/1/team-at-snow-hill-700.webp")
        ->and($version->url(320))->toBe("/media/{$media->id}/1/team-at-snow-hill-320.webp")
        ->and($version->url(333))->toBe("/media/{$media->id}/1/team-at-snow-hill-700.webp");

    expect(filesUnder(MediaFolders::publicRoot()))->toBe([
        '.htaccess',
        "{$media->id}/1/team-at-snow-hill-160.webp",
        "{$media->id}/1/team-at-snow-hill-320.webp",
        "{$media->id}/1/team-at-snow-hill-480.webp",
        "{$media->id}/1/team-at-snow-hill-640.webp",
        "{$media->id}/1/team-at-snow-hill-700.webp",
    ]);
    expect(filesUnder(MediaFolders::privateRoot()))->toBe(["{$media->id}/1/original.jpg"])
        ->and($version->original_path)->toBe("{$media->id}/1/original.jpg");
});

it('gives every file an uppercase ULID like every content id', function () {
    $media = storeFile('logo.png', MediaFiles::png(50, 50));

    expect($media->id)->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and(Media::query()->find($media->id))->not->toBeNull();
});

it('stores the seven prepared pictures narrower than 160 px at their own width only', function (string $file, int $width) {
    $media = app(MediaLibrary::class)->store(MediaFiles::prepared($file), basename($file), ['alt' => 'Logo'])->media;
    $version = $media->current;

    expect($version->pictureWidths())->toBe([$width])
        ->and(is_file(MediaFolders::publicRoot().substr($version->url(), strlen('/media'))))->toBeTrue();
})->with([
    ['badges/crown-commercial-service-white.webp', 147],
    ['badges/disability-confident.png', 100],
    ['brand/dbaas-favicon.png', 56],
    ['cloud/aws.png', 100],
    ['cloud/google-cloud.png', 100],
    ['cloud/microsoft-azure.png', 100],
    ['cloud/oracle-cloud.png', 100],
]);

it('stores a drawing cleaned, keeping the original private', function () {
    $media = storeFile('Our logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 40" onload="alert(1)"><rect width="1" height="1"/></svg>');
    $version = $media->current;

    expect($media->kind)->toBe(Detected::SVG)
        ->and([$version->width, $version->height])->toBe([120, 40])
        ->and($version->url())->toBe("/media/{$media->id}/1/our-logo.svg")
        ->and($version->pictureWidths())->toBe([]);

    $public = (string) file_get_contents(MediaFolders::publicFolder($media->id, 1).'/our-logo.svg');
    $private = (string) file_get_contents(MediaFolders::privateRoot()."/{$media->id}/1/original.svg");

    expect($public)->not->toContain('alert')->and($private)->toContain('alert');
});

it('publishes PDFs and videos as they were uploaded, without a private copy', function (string $name, string $bytes, string $kind, string $address) {
    $media = storeFile($name, $bytes);
    $version = $media->current;

    expect($media->kind)->toBe($kind)
        ->and($version->url())->toBe("/media/{$media->id}/1/{$address}")
        ->and([$version->width, $version->height])->toBe([null, null])
        ->and($version->original_path)->toBeNull()
        ->and(file_get_contents(MediaFolders::publicRoot().substr($version->url(), strlen('/media'))))->toBe($bytes)
        ->and(filesUnder(MediaFolders::privateRoot()))->toBe([]);
})->with([
    'a PDF' => ['Modern Slavery Statement.pdf', fn () => MediaFiles::pdf(), Detected::PDF, 'modern-slavery-statement.pdf'],
    'an MP4 video' => ['welcome.mp4', fn () => MediaFiles::mp4(), Detected::VIDEO, 'welcome.mp4'],
    'a WebM video' => ['welcome.webm', fn () => MediaFiles::webm(), Detected::VIDEO, 'welcome.webm'],
]);

it('stores the same file only once', function () {
    $bytes = MediaFiles::png(300, 100);
    $first = app(MediaLibrary::class)->store(MediaFiles::write('a.png', $bytes), 'a.png', ['alt' => 'First']);
    $second = app(MediaLibrary::class)->store(MediaFiles::write('b.png', $bytes), 'b.png', ['alt' => 'Second']);

    expect($second->alreadyThere)->toBeTrue()
        ->and($second->media->id)->toBe($first->media->id)
        ->and($second->media->alt)->toBe('First')
        ->and(Media::query()->count())->toBe(1)
        ->and(MediaVersion::query()->count())->toBe(1);
});

it('makes an upload of the same bytes wait for the one in progress, and says so in words when it cannot', function () {
    config(['media.lock_wait' => 0]);
    $bytes = MediaFiles::png(300, 100);

    // Another request is in the middle of storing these very bytes.
    $theirs = Cache::lock('media-upload:'.hash('sha256', $bytes), 60);
    expect($theirs->get())->toBeTrue();

    expect(fn () => storeFile('mine.png', $bytes))
        ->toThrow(RefusedFile::class, 'This file is being uploaded just now.');
    expect(Media::query()->count())->toBe(0);

    // A different file does not wait for it.
    expect(storeFile('other.png', MediaFiles::png(120, 80))->id)->not->toBeNull();

    // When the other request is done, the same bytes go through.
    $theirs->release();
    expect(storeFile('mine.png', $bytes)->id)->not->toBeNull()
        ->and(Media::query()->count())->toBe(2);
});

it('lets go of the lock when the upload succeeds, is found already there, or is refused', function () {
    config(['media.lock_wait' => 0]);

    $isFree = function (string $bytes): bool {
        $lock = Cache::lock('media-upload:'.hash('sha256', $bytes), 5);

        if (! $lock->get()) {
            return false;
        }

        $lock->release();

        return true;
    };

    $png = MediaFiles::png(300, 100);
    storeFile('a.png', $png);
    expect($isFree($png))->toBeTrue('after a success');

    storeFile('b.png', $png);
    expect($isFree($png))->toBeTrue('after finding it already there');

    $moving = MediaFiles::movingGif();
    expect(fn () => storeFile('moving.gif', $moving))->toThrow(RefusedFile::class);
    expect($isFree($moving))->toBeTrue('after a refusal');
});

it('names the extension after the content, and gives nameless files a plain name', function () {
    $media = storeFile('photo.jpg', MediaFiles::png(20, 20));
    expect($media->name)->toBe('photo.png');

    expect(MediaLibrary::publicName('!!!.png', FileKind::detect(MediaFiles::write('x.png', MediaFiles::png(5, 5)))))->toBe('picture')
        ->and(MediaLibrary::publicName('Ünïcödé Café Menu.pdf', FileKind::detect(MediaFiles::write('x.pdf', MediaFiles::pdf()))))->toBe('unicode-cafe-menu');
});

it('refuses files over the size limits', function (string $kind, string $name, Closure $bytes, string $message) {
    config(["media.max_bytes.{$kind}" => 100]);

    expect(fn () => storeFile($name, $bytes()))->toThrow(RefusedFile::class, $message);
})->with([
    'a picture' => ['image', 'big.png', fn () => MediaFiles::png(200, 200), 'This picture is larger than 0 MB.'],
    'a video' => ['video', 'big.mp4', fn () => MediaFiles::mp4().str_repeat("\0", 200), 'This video is larger than 0 MB.'],
    'a PDF' => ['pdf', 'big.pdf', fn () => MediaFiles::pdf().str_repeat(' ', 200), 'This PDF is larger than 0 MB.'],
]);

it('has the agreed limits: 25 MB for pictures and PDFs, 50 MB for videos', function () {
    expect(config('media.max_bytes'))->toBe([
        'image' => 25 * 1024 * 1024,
        'svg' => 25 * 1024 * 1024,
        'pdf' => 25 * 1024 * 1024,
        'video' => 50 * 1024 * 1024,
    ])->and(config('media.max_megapixels'))->toBe(40);
});

it('leaves nothing behind when a file is refused', function (string $name, Closure $bytes) {
    expect(fn () => storeFile($name, $bytes()))->toThrow(RefusedFile::class);

    expect(Media::query()->count())->toBe(0)
        ->and(array_values(array_filter(filesUnder(MediaFolders::publicRoot()), fn (string $file): bool => $file !== '.htaccess')))->toBe([])
        ->and(filesUnder(MediaFolders::privateRoot()))->toBe([]);
})->with([
    'a moving GIF' => ['moving.gif', fn () => MediaFiles::movingGif()],
    'a damaged JPEG' => ['broken.jpg', fn () => substr(MediaFiles::jpeg(100, 100), 0, 100)],
    'a drawing with no size' => ['nosize.svg', fn () => '<svg xmlns="http://www.w3.org/2000/svg"/>'],
    'a HEIC photo' => ['photo.heic', fn () => MediaFiles::heic()],
]);

it('writes the rules of the public media folder, and writes them again if they were changed', function () {
    storeFile('a.png', MediaFiles::png(10, 10));
    $rules = MediaFolders::publicRoot().'/.htaccess';

    expect(file_get_contents($rules))->toBe(MediaFolders::HTACCESS)
        ->and(MediaFolders::HTACCESS)->toContain('Options -Indexes')
        ->toContain('Require all denied')
        ->toContain('max-age=31536000, immutable')
        ->toContain('nosniff')
        ->toContain("default-src 'none'");

    file_put_contents($rules, 'Options +Indexes');
    storeFile('b.png', MediaFiles::png(11, 11));

    expect(file_get_contents($rules))->toBe(MediaFolders::HTACCESS);
});

it('turns a picture upright before naming its widths', function () {
    $media = storeFile('side.jpg', MediaFiles::jpegWithOrientation(400, 200, 6));

    expect([$media->current->width, $media->current->height])->toBe([200, 400])
        ->and($media->current->pictureWidths())->toBe([160, 200]);
});

it('keeps megapixel and memory checks ahead of the picture being read', function () {
    config(['media.max_megapixels' => 1]);

    expect(fn () => storeFile('big.png', MediaFiles::png(1200, 1000)))->toThrow(RefusedFile::class, 'megapixels');
    expect(PictureMaker::maxMegapixels())->toBe(1);
});
