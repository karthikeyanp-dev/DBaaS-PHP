<?php

namespace App\Media;

use GdImage;
use Throwable;

/**
 * The two pictures made from a WebP the first time a page needs them (docs/site-behaviour.md, "Pages, breadcrumbs and
 * SEO"): the JPEG that sites show when a page is shared, 1280 px wide at most, and the PNG in the browser tab. They are
 * written beside the WebP in its public folder (/media/<id>/<version>/), whose files never change, so they are made
 * once; deleting the file's version deletes them with the folder. Sites that show shared links do not all read WebP,
 * and a tab icon should be a PNG or a drawing.
 *
 * Nothing here stops a page: a picture that cannot be read gives no share picture.
 */
final class ShareFiles
{
    /** The widest share picture. */
    public const int SHARE_WIDTH = 1280;

    /** The size of the tab icon: browsers ask for multiples of 48 px. */
    public const int ICON_SIZE = 48;

    /**
     * The JPEG of a picture for sharing, made when it is missing. Null for a drawing or a picture that cannot be read.
     *
     * @param  array<array-key, mixed>  $picture  as App\Media\PictureData gives it
     * @return array{url: string, width: int, height: int, alt: string}|null
     */
    public static function jpeg(array $picture): ?array
    {
        $source = self::source($picture, fn (int $width): bool => $width <= self::SHARE_WIDTH, last: true);
        if ($source === null) {
            return null;
        }

        $url = (string) preg_replace('/\.webp$/', '.jpg', $source['url']);
        $made = self::make($source['url'], $url, function (GdImage $image): GdImage {
            // A JPEG has no see-through parts: they become white.
            $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($flat, 0, 0, (int) imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

            return $flat;
        }, fn (GdImage $image, string $path): bool => imagejpeg($image, $path, 85));

        if ($made === null) {
            return null;
        }

        return ['url' => $url, 'width' => $made[0], 'height' => $made[1], 'alt' => is_string($picture['alt'] ?? null) ? $picture['alt'] : ''];
    }

    /**
     * The tab icon: a drawing as it is, a picture as a square PNG of ICON_SIZE px, made when it is missing.
     *
     * @param  array<array-key, mixed>  $picture  as App\Media\PictureData gives it
     * @return array{url: string, type: string, sizes: string}|null
     */
    public static function icon(array $picture): ?array
    {
        $src = $picture['src'] ?? null;
        if (is_string($src) && str_ends_with($src, '.svg')) {
            return ['url' => $src, 'type' => 'image/svg+xml', 'sizes' => 'any'];
        }

        $source = self::source($picture, fn (int $width): bool => $width >= self::ICON_SIZE, last: false)
            ?? self::source($picture, fn (int $width): bool => true, last: true);
        if ($source === null) {
            return null;
        }

        $url = (string) preg_replace('/\.webp$/', '-icon.png', $source['url']);
        $made = self::make($source['url'], $url, function (GdImage $image): GdImage {
            // The whole picture in a square, centred, the rest see-through.
            $size = self::ICON_SIZE;
            $scale = min($size / imagesx($image), $size / imagesy($image));
            $width = max(1, (int) round(imagesx($image) * $scale));
            $height = max(1, (int) round(imagesy($image) * $scale));
            $square = imagecreatetruecolor($size, $size);
            imagealphablending($square, false);
            imagesavealpha($square, true);
            imagefill($square, 0, 0, (int) imagecolorallocatealpha($square, 0, 0, 0, 127));
            imagealphablending($square, true);
            imagecopyresampled($square, $image, intdiv($size - $width, 2), intdiv($size - $height, 2), 0, 0, $width, $height, imagesx($image), imagesy($image));

            return $square;
        }, fn (GdImage $image, string $path): bool => imagepng($image, $path, 9));

        return $made === null ? null : ['url' => $url, 'type' => 'image/png', 'sizes' => self::ICON_SIZE.'x'.self::ICON_SIZE];
    }

    /**
     * The WebP to start from: of the picture's files that pass $fits, the widest ($last) or the narrowest.
     *
     * @param  array<array-key, mixed>  $picture
     * @param  callable(int): bool  $fits
     * @return array{url: string, width: int}|null
     */
    private static function source(array $picture, callable $fits, bool $last): ?array
    {
        $files = [];
        foreach (is_array($picture['srcset'] ?? null) && $picture['srcset'] !== [] ? $picture['srcset'] : [['url' => $picture['src'] ?? null, 'width' => $picture['width'] ?? null]] as $file) {
            if (is_array($file) && is_string($file['url'] ?? null) && str_ends_with($file['url'], '.webp')
                && str_starts_with($file['url'], '/media/') && is_int($file['width'] ?? null) && $fits($file['width'])) {
                $files[] = ['url' => $file['url'], 'width' => $file['width']];
            }
        }
        usort($files, fn (array $a, array $b): int => $a['width'] <=> $b['width']);

        return $files === [] ? null : ($last ? $files[count($files) - 1] : $files[0]);
    }

    /**
     * Makes $to from $from unless it is there, written to a temporary file first so that no half file is ever served.
     *
     * @param  callable(GdImage): GdImage  $change
     * @param  callable(GdImage, string): bool  $write
     * @return array{0: int, 1: int}|null the size of the file made, or null when it could not be made
     */
    private static function make(string $from, string $to, callable $change, callable $write): ?array
    {
        $source = self::path($from);
        $target = self::path($to);
        if ($source === null || $target === null) {
            return null;
        }

        if (is_file($target)) {
            $size = @getimagesize($target);

            return $size === false ? null : [$size[0], $size[1]];
        }

        try {
            $image = @imagecreatefromwebp($source);
            if ($image === false) {
                return null;
            }
            $made = $change($image);
            $temporary = dirname($target).'/.share-'.bin2hex(random_bytes(6));
            if (! $write($made, $temporary) || ! @rename($temporary, $target)) {
                @unlink($temporary);

                return null;
            }

            return [imagesx($made), imagesy($made)];
        } catch (Throwable $problem) {
            report($problem);

            return null;
        }
    }

    /** The place on disk of a public media address, or null when it is not one. */
    private static function path(string $url): ?string
    {
        if (preg_match('#^/media/([A-Za-z0-9]+/[0-9]+/[^/]+)$#', $url, $match) !== 1) {
            return null;
        }

        return MediaFolders::publicRoot().'/'.$match[1];
    }
}
