<?php

use App\Media\MediaLibrary;
use App\Media\PictureData;
use App\Models\Media;
use Illuminate\Support\Facades\Blade;
use Tests\Support\MediaFiles;

// <x-cms.picture>: announces only the widths that exist (BUILD-PLAN.md, Phase 1; docs/decisions.md, "Pictures and files").

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function storedPicture(string $name, string $bytes, string $alt = 'A description'): Media
{
    return app(MediaLibrary::class)->store(MediaFiles::write($name, $bytes), $name, ['alt' => $alt])->media;
}

function drawPicture(?array $picture, string $attributes = ''): string
{
    return trim(Blade::render('<x-cms.picture :picture="$picture" '.$attributes.' />', ['picture' => $picture]));
}

it('announces every width of a large picture, with the size of the largest', function () {
    $media = storedPicture('hero.jpg', MediaFiles::jpeg(1402, 1122));
    $id = $media->id;
    $html = drawPicture(PictureData::of($media), 'sizes="(min-width: 1120px) 560px, 100vw" class="hero"');

    expect($html)->toContain("src=\"/media/{$id}/1/hero-1402.webp\"")
        ->toContain("srcset=\"/media/{$id}/1/hero-160.webp 160w, /media/{$id}/1/hero-320.webp 320w, "
            ."/media/{$id}/1/hero-480.webp 480w, /media/{$id}/1/hero-640.webp 640w, /media/{$id}/1/hero-960.webp 960w, "
            ."/media/{$id}/1/hero-1280.webp 1280w, /media/{$id}/1/hero-1402.webp 1402w\"")
        ->toContain('sizes="(min-width: 1120px) 560px, 100vw"')
        ->toContain('width="1402"')
        ->toContain('height="1122"')
        ->toContain('alt="A description"')
        ->toContain('loading="lazy"')
        ->toContain('class="hero"')
        ->not->toContain('object-position')
        ->not->toContain('data-cms');
});

it('gives a picture narrower than 160 px its one file, without widths that do not exist', function () {
    $media = app(MediaLibrary::class)->store(MediaFiles::prepared('brand/dbaas-favicon.png'), 'dbaas-favicon.png', ['alt' => 'DBaaS'])->media;
    $html = drawPicture(PictureData::of($media));

    expect($html)->toContain("src=\"/media/{$media->id}/1/dbaas-favicon-56.webp\"")
        ->toContain('width="56"')
        ->toContain('height="56"')
        ->not->toContain('srcset')
        ->not->toContain('sizes')
        ->not->toContain('-160.webp');
});

it('keeps the shape of a picture wider than the largest width', function () {
    $media = storedPicture('panorama.png', MediaFiles::png(3000, 1000));

    expect(PictureData::of($media))->toMatchArray(['width' => 2560, 'height' => 853]);
});

it('draws a drawing from its one file', function () {
    $media = storedPicture('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 170 27"><rect width="1" height="1"/></svg>');
    $html = drawPicture(PictureData::of($media));

    expect($html)->toContain("src=\"/media/{$media->id}/1/logo.svg\"")
        ->toContain('width="170"')
        ->toContain('height="27"')
        ->not->toContain('srcset');
});

it('uses the description and focus point of the place, starting from those of the file', function () {
    $media = storedPicture('team.jpg', MediaFiles::jpeg(800, 600), 'The team');

    expect(drawPicture(PictureData::of($media)))->toContain('alt="The team"');

    $html = drawPicture(PictureData::of($media, alt: 'The team at Snow Hill', focalX: 30, focalY: 75));

    expect($html)->toContain('alt="The team at Snow Hill"')
        ->toContain('style="object-position: 30% 75%"');
});

it('loads the main picture of a page at once', function () {
    $html = drawPicture(PictureData::of(storedPicture('hero.jpg', MediaFiles::jpeg(400, 300))), 'priority');

    expect($html)->toContain('fetchpriority="high"')->not->toContain('loading="lazy"');
});

it('escapes the description', function () {
    $html = drawPicture(PictureData::of(storedPicture('a.png', MediaFiles::png(20, 20)), alt: '"><script>alert(1)</script>'));

    expect($html)->not->toContain('<script>')->toContain('alt="&quot;&gt;&lt;script&gt;');
});

it('draws nothing without a picture, and makes none for PDFs and videos', function () {
    expect(drawPicture(null))->toBe('')
        ->and(PictureData::of(storedPicture('doc.pdf', MediaFiles::pdf())))->toBeNull()
        ->and(PictureData::of(storedPicture('clip.mp4', MediaFiles::mp4())))->toBeNull();
});
