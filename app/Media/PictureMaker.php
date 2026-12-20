<?php

namespace App\Media;

use Intervention\Image\Collection;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * Makes the WebP versions of a picture, once, at upload (docs/decisions.md, "Pictures and files"):
 * - in the widths of config/media.php up to the picture's own width, plus one at its own width (at most the largest),
 *   so a picture narrower than 160 px gets one too;
 * - decoded once and turned upright; each smaller width is made from the one before, never from the original again;
 * - without the notes a photo carries (place, camera), which stay in the private original only.
 */
final class PictureMaker
{
    public const DAMAGED = 'This picture is damaged and cannot be opened. Export it again and upload that.';

    public const MOVING = 'Moving pictures do not work here. Upload it as a video (MP4) instead.';

    public const TOO_TALL = 'This picture is too tall. Cut it into parts and upload those.';

    public const TOO_LARGE = 'This picture is too large for this website to make smaller. Make it smaller, or cut a tall '
        .'picture into parts, and upload that.';

    /** WebP cannot be taller or wider than this. */
    private const WEBP_MAX = 16383;

    /**
     * @return array{width: int, height: int, widths: list<int>}
     */
    public static function make(string $path, Detected $type, string $folder, string $name): array
    {
        if (FileKind::isMovingPicture($path, $type)) {
            throw new RefusedFile(self::MOVING);
        }

        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw new RefusedFile(self::DAMAGED);
        }

        $limit = self::maxMegapixels();
        $megapixels = $size[0] * $size[1] / 1_000_000;

        if ($megapixels > $limit) {
            throw new RefusedFile(sprintf(
                'This picture has %s megapixels, more than the %d this website can make smaller. Make it smaller and upload that.',
                number_format($megapixels, $megapixels < 100 ? 1 : 0),
                $limit,
            ));
        }

        // A photo taken on its side is stored on its side: 5 to 8 swap width and height.
        $orientation = $type->mimeType === 'image/jpeg' ? ExifOrientation::read($path) : 1;
        [$width, $height] = $orientation >= 5 ? [$size[1], $size[0]] : [$size[0], $size[1]];
        $widths = self::widthsFor($width);
        $top = $widths[count($widths) - 1];

        if ((int) round($height * $top / $width) > self::WEBP_MAX) {
            throw new RefusedFile(self::TOO_TALL);
        }

        if (! self::fitsInMemory($width, $height, $top, self::turns($orientation))) {
            throw new RefusedFile(self::TOO_LARGE);
        }

        $image = self::decode($path);

        if ($image->isAnimated()) {
            throw new RefusedFile(self::MOVING);
        }

        // What the file says it is, as it is stored: on its side for 5 to 8.
        if ($image->width() !== $size[0] || $image->height() !== $size[1]) {
            throw new RefusedFile(self::DAMAGED);
        }

        // Made no larger than the largest width before it is turned. GD turns a picture by holding it three times over
        // (the picture, a turned copy and a copy of that), so turning a 24-megapixel photo first needs more than
        // 256 MB; turning the 4-megapixel picture that is left needs 50. The result is the same either way: the stored
        // height of a photo on its side becomes its upright width.
        if ($top < $width) {
            $orientation >= 5 ? $image->scaleDown(height: $top) : $image->scaleDown(width: $top);
        }

        if ($orientation > 1) {
            $image->setExif(new Collection(['IFD0' => ['Orientation' => $orientation]]));
            $image->orient();
        }

        $quality = $type->drawing ? 90 : 80;

        // Largest first, each made from the one before.
        foreach (array_reverse($widths) as $target) {
            if ($image->width() > $target) {
                $image->scaleDown(width: $target);
            }

            $image->encode(new WebpEncoder(quality: $quality, strip: true))
                ->save($folder.'/'.self::fileName($name, $target));
        }

        return ['width' => $width, 'height' => $height, 'widths' => $widths];
    }

    /**
     * @return list<int> ascending, the last being the picture's own width (at most the largest of config/media.php)
     */
    public static function widthsFor(int $width): array
    {
        /** @var non-empty-list<int> $standard */
        $standard = config('media.widths');
        $top = min($width, max($standard));

        $widths = array_values(array_filter($standard, fn (int $w): bool => $w < $top));
        $widths[] = $top;

        return $widths;
    }

    public static function fileName(string $name, int $width): string
    {
        return "{$name}-{$width}.webp";
    }

    public static function maxMegapixels(): int
    {
        $limit = config('media.max_megapixels');

        return is_int($limit) && $limit > 0 ? $limit : 40;
    }

    /**
     * GD keeps 4 bytes a pixel: the decoded picture, its largest WebP width, and the encoder's copy of that width
     * (measured in docs/decisions.md). A tall picture can need more than its megapixels suggest.
     *
     * A photo that has to be turned (orientation 3 to 8) also costs three copies of the picture as it is when it is
     * turned: the largest width when the picture is wider than that, otherwise the decoded picture itself. Mirroring
     * alone (2) is done in place.
     */
    public static function fitsInMemory(int $width, int $height, int $top, bool $turns = false): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));

        if ($limit <= 0) {
            return true;
        }

        $topHeight = (int) ceil($height * $top / $width);
        $decoded = 4 * $width * $height;
        $largest = 4 * $top * $topHeight;

        $needed = $decoded + ($top < $width ? 8 : 4) * $top * $topHeight;

        if ($turns) {
            $needed = max($needed, 3 * ($top < $width ? $largest : $decoded));
        }

        return memory_get_usage(true) + (int) ($needed * 1.05) + 4 * 1024 * 1024 <= $limit;
    }

    /** Orientations 3 to 8 turn the picture (GD copies it three times); 2 only mirrors it. */
    private static function turns(int $orientation): bool
    {
        return $orientation >= 3;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtoupper(substr($value, -1))) {
            'G' => $number * 1024 * 1024 * 1024,
            'M' => $number * 1024 * 1024,
            'K' => $number * 1024,
            default => $number,
        };
    }

    private static function decode(string $path): ImageInterface
    {
        // Turned upright by ExifOrientation instead, so that it happens the same with or without PHP's exif extension.
        $manager = ImageManager::usingDriver(GdDriver::class, autoOrientation: false, decodeAnimation: true, strip: true);

        try {
            return $manager->decodePath($path);
        } catch (Throwable) {
            throw new RefusedFile(self::DAMAGED);
        }
    }
}
