<?php

namespace App\Media;

/**
 * Reads which way up a JPEG photo was taken (EXIF tag 0x0112), without PHP's exif extension, which neither Docker nor
 * every cPanel host has. 1 is upright; 2 to 8 are the turns and mirror images of the EXIF standard.
 */
final class ExifOrientation
{
    public static function read(string $path): int
    {
        $data = (string) @file_get_contents($path, false, null, 0, 256 * 1024);

        if (! str_starts_with($data, "\xFF\xD8")) {
            return 1;
        }

        $offset = 2;
        $length = strlen($data);

        while ($offset + 4 <= $length && $data[$offset] === "\xFF") {
            $marker = ord($data[$offset + 1]);

            // Start of the picture data: no orientation came before it.
            if ($marker === 0xDA || $marker === 0xD9) {
                return 1;
            }

            $size = self::short($data, $offset + 2, false);

            if ($marker === 0xE1 && substr($data, $offset + 4, 6) === "Exif\0\0") {
                return self::fromTiff(substr($data, $offset + 10, max(0, $size - 8)));
            }

            $offset += 2 + $size;
        }

        return 1;
    }

    private static function fromTiff(string $tiff): int
    {
        $order = substr($tiff, 0, 2);

        if ($order !== 'II' && $order !== 'MM') {
            return 1;
        }

        $little = $order === 'II';

        if (self::short($tiff, 2, $little) !== 42) {
            return 1;
        }

        $ifd = self::long($tiff, 4, $little);
        $entries = self::short($tiff, $ifd, $little);

        for ($i = 0; $i < $entries; $i++) {
            $entry = $ifd + 2 + $i * 12;

            if ($entry + 12 > strlen($tiff)) {
                return 1;
            }

            if (self::short($tiff, $entry, $little) === 0x0112) {
                $value = self::short($tiff, $entry + 8, $little);

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    private static function short(string $data, int $offset, bool $little): int
    {
        if ($offset < 0 || $offset + 2 > strlen($data)) {
            return 0;
        }

        $value = unpack($little ? 'v' : 'n', substr($data, $offset, 2));

        return is_array($value) && is_int($value[1]) ? $value[1] : 0;
    }

    private static function long(string $data, int $offset, bool $little): int
    {
        if ($offset < 0 || $offset + 4 > strlen($data)) {
            return 0;
        }

        $value = unpack($little ? 'V' : 'N', substr($data, $offset, 4));

        return is_array($value) && is_int($value[1]) ? $value[1] : 0;
    }
}
