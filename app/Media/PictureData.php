<?php

namespace App\Media;

use App\Models\Media;

/**
 * What <x-cms.picture> needs to draw a picture, as a plain array, so templates stay pure (CLAUDE.md, "Templates are
 * pure"). The page loader builds it from the media it loaded; the description and focus point of a place on the page
 * start from those of the file (docs/content-model.md, "picture").
 *
 * @phpstan-type Picture array{src: string, width: int, height: int, srcset: list<array{url: string, width: int}>, alt: string, focalX: int, focalY: int}
 */
final class PictureData
{
    /**
     * @return Picture|null null for a file that is not a picture or a drawing, or has no version
     */
    public static function of(Media $media, ?string $alt = null, ?int $focalX = null, ?int $focalY = null): ?array
    {
        $version = $media->current;

        if ($version === null || ! in_array($media->kind, [Detected::PICTURE, Detected::SVG], true)
            || $version->width === null || $version->height === null || $version->width < 1) {
            return null;
        }

        $widths = $version->pictureWidths();
        $top = $widths === [] ? $version->width : $widths[count($widths) - 1];

        return [
            'src' => $version->url(),
            // The size of the largest file, so the browser keeps the room for the picture before it arrives.
            'width' => $top,
            'height' => max(1, (int) round($version->height * $top / $version->width)),
            'srcset' => count($widths) > 1
                ? array_map(fn (int $width): array => ['url' => $version->url($width), 'width' => $width], $widths)
                : [],
            'alt' => $alt ?? $media->alt,
            'focalX' => self::percent($focalX ?? $media->focal_x),
            'focalY' => self::percent($focalY ?? $media->focal_y),
        ];
    }

    private static function percent(int $value): int
    {
        return max(0, min(100, $value));
    }
}
