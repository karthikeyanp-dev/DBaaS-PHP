<?php

namespace App\Media;

/**
 * What a file is, judged by its content.
 */
final readonly class Detected
{
    public const PICTURE = 'image';

    public const SVG = 'svg';

    public const PDF = 'pdf';

    public const VIDEO = 'video';

    /**
     * @param  string  $kind  image, svg, pdf or video, the kinds of App\Cms\Fields\FileField
     * @param  bool  $drawing  a picture with sharp edges or see-through parts (PNG, GIF, lossless or see-through WebP),
     *                         which keeps more detail when it is made smaller
     */
    public function __construct(
        public string $kind,
        public string $mimeType,
        public string $extension,
        public bool $drawing = false,
    ) {}
}
