<?php

use App\Media\Detected;
use App\Media\FileKind;
use App\Media\RefusedFile;
use Tests\Support\MediaFiles;

/*
| Files are judged by their content, never by their name (docs/decisions.md, "Pictures and files").
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

it('knows each allowed kind by its first bytes', function (string $bytes, string $kind, string $mimeType, bool $drawing) {
    $type = FileKind::detect(MediaFiles::write('upload.bin', $bytes));

    expect($type->kind)->toBe($kind)
        ->and($type->mimeType)->toBe($mimeType)
        ->and($type->drawing)->toBe($drawing);
})->with([
    'JPEG' => [fn () => MediaFiles::jpeg(10, 10), Detected::PICTURE, 'image/jpeg', false],
    'PNG' => [fn () => MediaFiles::png(10, 10), Detected::PICTURE, 'image/png', true],
    'GIF' => [fn () => MediaFiles::gif(10, 10), Detected::PICTURE, 'image/gif', true],
    'WebP' => [fn () => MediaFiles::webp(10, 10), Detected::PICTURE, 'image/webp', false],
    'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"/>', Detected::SVG, 'image/svg+xml', true],
    'SVG with a declaration and a comment' => ["\xEF\xBB\xBF<?xml version=\"1.0\"?>\n<!-- drawn -->\n<!DOCTYPE svg>\n<svg viewBox=\"0 0 1 1\"/>", Detected::SVG, 'image/svg+xml', true],
    'PDF' => [fn () => MediaFiles::pdf(), Detected::PDF, 'application/pdf', false],
    'MP4' => [fn () => MediaFiles::mp4(), Detected::VIDEO, 'video/mp4', false],
    'WebM' => [fn () => MediaFiles::webm(), Detected::VIDEO, 'video/webm', false],
]);

it('goes by the content, not the name', function () {
    $type = FileKind::detect(MediaFiles::write('photo.jpg', MediaFiles::png(10, 10)));

    expect($type->mimeType)->toBe('image/png');
});

it('refuses HEIC and QuickTime with a message that says what to do', function () {
    expect(fn () => FileKind::detect(MediaFiles::write('phone.heic', MediaFiles::heic())))
        ->toThrow(RefusedFile::class, FileKind::HEIC);

    expect(fn () => FileKind::detect(MediaFiles::write('clip.mov', MediaFiles::quickTime())))
        ->toThrow(RefusedFile::class, FileKind::QUICKTIME);
});

it('refuses anything else', function (string $bytes) {
    expect(fn () => FileKind::detect(MediaFiles::write('upload.bin', $bytes)))
        ->toThrow(RefusedFile::class, FileKind::UNKNOWN);
})->with([
    'a script' => '<?php echo "hello";',
    'a web page' => '<!DOCTYPE html><html><body><svg></svg></body></html>',
    'a Word document' => "PK\x03\x04".str_repeat("\x00", 26),
    'plain text' => 'Hello',
    'an empty file' => '',
]);

it('takes AVIF only where the server can read it', function () {
    $path = MediaFiles::write('photo.avif', MediaFiles::avif());

    if (FileKind::canReadAvif()) {
        expect(FileKind::detect($path)->mimeType)->toBe('image/avif');
    } else {
        expect(fn () => FileKind::detect($path))->toThrow(RefusedFile::class, FileKind::NO_AVIF);
    }
});

it('finds moving pictures before they are read', function (string $bytes, string $mimeType) {
    $path = MediaFiles::write('moving.bin', $bytes);

    expect(FileKind::isMovingPicture($path, FileKind::detect($path)))->toBe($mimeType !== 'still');
})->with([
    'an animated PNG' => [fn () => MediaFiles::movingPng(), 'image/png'],
    'an animated WebP' => [fn () => MediaFiles::movingWebp(), 'image/webp'],
    'a still PNG' => [fn () => MediaFiles::png(10, 10), 'still'],
    'a still WebP' => [fn () => MediaFiles::webp(10, 10), 'still'],
]);
