<?php

use App\Media\ExifOrientation;
use App\Media\FileKind;
use App\Media\PictureMaker;
use App\Media\RefusedFile;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\MediaFiles;

/*
| Pictures become WebP once, at upload: the standard widths up to their own, plus one at their own width
| (BUILD-PLAN.md, Phase 1; docs/decisions.md, "Pictures and files").
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

/**
 * @return array{0: array{width: int, height: int, widths: list<int>}, 1: string}
 */
function makePicture(string $bytes, string $name = 'picture'): array
{
    return makePictureFrom(MediaFiles::write("{$name}.bin", $bytes), $name);
}

/**
 * @return array{0: array{width: int, height: int, widths: list<int>}, 1: string}
 */
function makePictureFrom(string $path, string $name): array
{
    $folder = MediaFiles::folder().'/out-'.$name;
    File::ensureDirectoryExists($folder);

    return [PictureMaker::make($path, FileKind::detect($path), $folder, $name), $folder];
}

it('chooses the widths up to the picture\'s own, and always one at its own width', function (int $width, array $widths) {
    expect(PictureMaker::widthsFor($width))->toBe($widths);
})->with([
    'the 56 px favicon' => [56, [56]],
    'a 100 px logo' => [100, [100]],
    'exactly 160 px' => [160, [160]],
    'a 600 px badge' => [600, [160, 320, 480, 600]],
    'exactly 1920 px' => [1920, [160, 320, 480, 640, 960, 1280, 1920]],
    'wider than the largest' => [4000, [160, 320, 480, 640, 960, 1280, 1920, 2560]],
]);

it('writes every width as WebP of that width, keeping the shape', function () {
    [$made, $folder] = makePicture(MediaFiles::jpeg(1000, 500));

    expect($made)->toBe(['width' => 1000, 'height' => 500, 'widths' => [160, 320, 480, 640, 960, 1000]]);

    foreach ($made['widths'] as $width) {
        $size = getimagesize("{$folder}/picture-{$width}.webp");

        expect($size)->not->toBeFalse()
            ->and($size[0])->toBe($width)
            ->and($size[1])->toBe((int) round($width / 2))
            ->and($size['mime'])->toBe('image/webp');
    }

    expect(File::files($folder))->toHaveCount(6);
});

it('makes one picture for each of the seven prepared pictures narrower than 160 px', function (string $file, int $width, int $height) {
    [$made, $folder] = makePictureFrom(MediaFiles::prepared($file), 'logo');

    expect($made)->toBe(['width' => $width, 'height' => $height, 'widths' => [$width]]);

    $size = getimagesize("{$folder}/logo-{$width}.webp");
    expect([$size[0] ?? 0, $size[1] ?? 0])->toBe([$width, $height]);
})->with([
    'Crown Commercial Service badge' => ['badges/crown-commercial-service-white.webp', 147, 60],
    'Disability Confident badge' => ['badges/disability-confident.png', 100, 48],
    'favicon' => ['brand/dbaas-favicon.png', 56, 56],
    'AWS' => ['cloud/aws.png', 100, 100],
    'Google Cloud' => ['cloud/google-cloud.png', 100, 100],
    'Microsoft Azure' => ['cloud/microsoft-azure.png', 100, 100],
    'Oracle Cloud' => ['cloud/oracle-cloud.png', 100, 100],
]);

it('turns photos taken on their side upright', function (int $orientation, array $size) {
    $bytes = MediaFiles::jpegWithOrientation(400, 200, $orientation);
    expect(ExifOrientation::read(MediaFiles::write('side.jpg', $bytes)))->toBe($orientation);

    [$made, $folder] = makePicture($bytes);

    expect([$made['width'], $made['height']])->toBe($size);
    $written = getimagesize("{$folder}/picture-{$size[0]}.webp");
    expect([$written[0] ?? 0, $written[1] ?? 0])->toBe($size);
})->with([
    'upright' => [1, [400, 200]],
    'upside down' => [3, [400, 200]],
    'turned right' => [6, [200, 400]],
    'turned left' => [8, [200, 400]],
]);

it('turns a photo wider than the largest width upright from its smaller copy, the same way up as turning it whole', function (int $orientation, array $mark, array $plain) {
    // 2600 × 900 once upright: wider than 2560, so it is made smaller before it is turned (a 24-megapixel photo cannot
    // be turned whole in 256 MB). The test picture has a white square in the corner that is top left as it is stored.
    $stored = $orientation >= 5 ? [900, 2600] : [2600, 900];
    [$made, $folder] = makePicture(MediaFiles::jpegWithOrientation($stored[0], $stored[1], $orientation));

    expect([$made['width'], $made['height']])->toBe([2600, 900])
        ->and($made['widths'])->toBe([160, 320, 480, 640, 960, 1280, 1920, 2560]);

    foreach ($made['widths'] as $width) {
        $size = getimagesize("{$folder}/picture-{$width}.webp");

        // The height follows the width to the nearest pixel (the picture's own rounding may go either way).
        expect($size[0] ?? 0)->toBe($width)
            ->and(abs(($size[1] ?? 0) - 900 * $width / 2600))->toBeLessThan(1.0);
    }

    $webp = imagecreatefromwebp("{$folder}/picture-2560.webp");
    $red = fn (array $at): int => (imagecolorat($webp, $at[0], $at[1]) >> 16) & 0xFF;

    // White is 255 red, the purple ground 145.
    expect($red($mark))->toBeGreaterThan(240)->and($red($plain))->toBeLessThan(200);
})->with([
    'upright' => [1, [50, 50], [2510, 836]],
    'upside down' => [3, [2510, 836], [50, 50]],
    'turned right' => [6, [2510, 50], [50, 50]],
    'turned left' => [8, [50, 836], [2510, 50]],
]);

it('makes photos whichever way up inside a real memory limit, or refuses them in words', function (int $orientation, int $storedWidth, int $storedHeight, string $limit, string $status) {
    // The photo is drawn in a process of its own too: this one has run hundreds of tests and may not have 96 MB left.
    $path = MediaFiles::folder().'/big.jpg';
    $folder = MediaFiles::folder().'/out-big';
    File::ensureDirectoryExists($folder);
    (new Process([PHP_BINARY, '-d', 'memory_limit=1G', base_path('tests/Support/photo-maker.php'), $path, (string) $storedWidth, (string) $storedHeight, (string) $orientation]))
        ->setTimeout(120)
        ->mustRun();

    $run = new Process([PHP_BINARY, '-d', "memory_limit={$limit}", '-d', 'display_errors=0', base_path('tests/Support/picture-probe.php'), $path, $folder]);
    $run->setTimeout(120)->run();

    // No answer at all means PHP ran out of memory and stopped, which is the failure this test is for.
    expect($run->getOutput())->not->toBe('', 'The process stopped without an answer: '.$run->getErrorOutput());

    $answer = json_decode($run->getOutput(), true, 512, JSON_THROW_ON_ERROR);

    expect($answer['status'])->toBe($status)
        ->and(count(File::files($folder)))->toBe($status === 'made' ? 8 : 0);

    if ($status === 'refused') {
        expect($answer['message'])->toBe(PictureMaker::TOO_LARGE);
    }
})->with([
    // 24 megapixels in the 256 MB the host gives PHP.
    '24 MP upright' => [1, 6000, 4000, '256M', 'made'],
    '24 MP upside down' => [3, 6000, 4000, '256M', 'made'],
    '24 MP turned right' => [6, 6000, 4000, '256M', 'made'],
    // 2000 × 8000 upright, narrow and tall: nothing smaller to turn instead. Upright it fits in 200 MB (see the estimate
    // test below); turned it needs three copies of 64 MB, so it is refused in words instead of ending the request.
    'narrow and tall, turned right' => [6, 8000, 2000, '200M', 'refused'],
]);

it('leaves the notes a photo carries out of the public pictures', function () {
    [$made, $folder] = makePicture(MediaFiles::jpegWithOrientation(300, 200, 1, 'GPS 51.5072 N 0.1276 W'));

    foreach ($made['widths'] as $width) {
        $webp = (string) file_get_contents("{$folder}/picture-{$width}.webp");

        expect($webp)->not->toContain('GPS')->and($webp)->not->toContain('Exif');
    }
});

it('reads no orientation from files without one', function () {
    expect(ExifOrientation::read(MediaFiles::write('plain.jpg', MediaFiles::jpeg(20, 10))))->toBe(1)
        ->and(ExifOrientation::read(MediaFiles::write('logo.png', MediaFiles::png(20, 10))))->toBe(1)
        ->and(ExifOrientation::read(MediaFiles::write('broken.jpg', "\xFF\xD8\xFF\xE1\x00")))->toBe(1);
});

it('refuses moving pictures', function (string $bytes) {
    expect(fn () => makePicture($bytes))->toThrow(RefusedFile::class, PictureMaker::MOVING);
})->with([
    'GIF' => fn () => MediaFiles::movingGif(),
    'PNG' => fn () => MediaFiles::movingPng(),
    'WebP' => fn () => MediaFiles::movingWebp(),
]);

it('takes a still GIF', function () {
    [$made] = makePicture(MediaFiles::gif(200, 100));

    expect($made['widths'])->toBe([160, 200]);
});

it('refuses damaged pictures', function (string $bytes) {
    expect(fn () => makePicture($bytes))->toThrow(RefusedFile::class, PictureMaker::DAMAGED);
})->with([
    'a JPEG cut short' => fn () => substr(MediaFiles::jpeg(200, 200), 0, 120),
    'a PNG with nothing after its signature' => "\x89PNG\r\n\x1A\n",
    'a WebP with nothing in it' => 'RIFF'.pack('V', 4).'WEBP',
]);

it('refuses pictures over the megapixel limit before reading them', function () {
    config(['media.max_megapixels' => 1]);

    expect(fn () => makePicture(MediaFiles::png(1200, 1000)))
        ->toThrow(RefusedFile::class, 'This picture has 1.2 megapixels, more than the 1 this website can make smaller.');
});

it('refuses pictures too tall for WebP', function () {
    expect(fn () => makePicture(MediaFiles::png(1, 16384)))->toThrow(RefusedFile::class, PictureMaker::TOO_TALL);
});

it('refuses pictures that would not fit in the memory PHP has', function () {
    $limit = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage(true) + 64 * 1024 * 1024));

    try {
        // 2560 × 6000 is 15 megapixels, but its largest width is the whole picture again: about 120 MB.
        expect(PictureMaker::fitsInMemory(2560, 6000, 2560))->toBeFalse()
            ->and(PictureMaker::fitsInMemory(1000, 1000, 1000))->toBeTrue();
    } finally {
        ini_set('memory_limit', (string) $limit);
    }
});

it('counts the three copies GD holds while it turns a picture, at the size the picture has then', function () {
    $limit = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage(true) + 170 * 1024 * 1024));

    try {
        // 2000 × 8000 is 64 MB decoded and is not made smaller: turned it needs 192 MB, not turned about 135 MB.
        expect(PictureMaker::fitsInMemory(2000, 8000, 2000))->toBeTrue()
            ->and(PictureMaker::fitsInMemory(2000, 8000, 2000, turns: true))->toBeFalse()
            // 6000 × 4000 is made 2560 wide first, so turning it costs three 17 MB copies, which changes nothing.
            ->and(PictureMaker::fitsInMemory(6000, 4000, 2560))->toBeTrue()
            ->and(PictureMaker::fitsInMemory(6000, 4000, 2560, turns: true))->toBeTrue();
    } finally {
        ini_set('memory_limit', (string) $limit);
    }
});
