<?php

/*
 * Makes a test photo in a process of its own: a 24-megapixel picture takes 96 MB to draw, which a test run that has
 * already done a few hundred tests may not have left.
 *
 *     php -d memory_limit=1G tests/Support/photo-maker.php <file> <width> <height> <exif orientation>
 */

use Tests\Support\MediaFiles;

require dirname(__DIR__, 2).'/vendor/autoload.php';

[, $path, $width, $height, $orientation] = $argv;

file_put_contents($path, MediaFiles::jpegWithOrientation((int) $width, (int) $height, (int) $orientation));
