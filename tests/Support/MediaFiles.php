<?php

namespace Tests\Support;

use Illuminate\Support\Facades\File;

/**
 * Files for the media tests, made on the spot so that no test depends on a file someone might change, plus the
 * prepared pictures of assets/ where the real ones matter.
 */
final class MediaFiles
{
    private static ?string $folder = null;

    /**
     * Points the public and private media folders, and the private store, at a new temporary folder.
     */
    public static function useTemporaryFolders(): string
    {
        self::$folder = sys_get_temp_dir().'/dbaas-media-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists(self::$folder.'/in');

        config([
            'media.public_root' => self::$folder.'/public',
            'media.private_root' => self::$folder.'/private',
            'media.files_root' => self::$folder.'/files',
        ]);

        return self::$folder;
    }

    public static function removeTemporaryFolders(): void
    {
        if (self::$folder !== null) {
            File::deleteDirectory(self::$folder);
            self::$folder = null;
        }
    }

    public static function folder(): string
    {
        return self::$folder ?? throw new \LogicException('Call MediaFiles::useTemporaryFolders() first.');
    }

    public static function write(string $name, string $bytes): string
    {
        $path = self::folder().'/in/'.$name;
        file_put_contents($path, $bytes);

        return $path;
    }

    public static function prepared(string $file): string
    {
        return base_path('assets/'.$file);
    }

    public static function png(int $width, int $height, bool $seeThrough = false): string
    {
        return self::draw($width, $height, $seeThrough, fn ($image) => imagepng($image));
    }

    public static function jpeg(int $width, int $height): string
    {
        return self::draw($width, $height, false, fn ($image) => imagejpeg($image, null, 90));
    }

    public static function gif(int $width, int $height): string
    {
        return self::draw($width, $height, false, fn ($image) => imagegif($image));
    }

    public static function webp(int $width, int $height): string
    {
        return self::draw($width, $height, false, fn ($image) => imagewebp($image, null, 80));
    }

    /**
     * A JPEG that says it was taken on its side (EXIF orientation), with a note in its EXIF data, as a phone writes
     * the place a photo was taken.
     */
    public static function jpegWithOrientation(int $width, int $height, int $orientation, string $note = ''): string
    {
        $jpeg = self::jpeg($width, $height);

        // TIFF header (big-endian), one IFD entry: Orientation (0x0112), SHORT, count 1, value; then no next IFD.
        $tiff = "MM\x00\x2A\x00\x00\x00\x08"
            ."\x00\x01"
            ."\x01\x12\x00\x03\x00\x00\x00\x01".pack('n', $orientation)."\x00\x00"
            ."\x00\x00\x00\x00"
            .$note;
        $app1 = "Exif\x00\x00".$tiff;

        return "\xFF\xD8\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
    }

    /**
     * A GIF with two frames: the frames of one GIF written twice.
     */
    public static function movingGif(): string
    {
        $gif = self::gif(20, 20);
        $flags = ord($gif[10]);
        $start = 13 + (($flags & 0x80) !== 0 ? 3 * (2 ** (($flags & 0x07) + 1)) : 0);
        $frames = substr($gif, $start, -1);

        return substr($gif, 0, $start).$frames.$frames.';';
    }

    /**
     * A PNG with an animation chunk (acTL) before its picture data, as an animated PNG has.
     */
    public static function movingPng(): string
    {
        $png = self::png(20, 20);
        $chunk = 'acTL'.pack('NN', 2, 0);
        $acTL = pack('N', 8).$chunk.pack('N', crc32($chunk));

        return substr($png, 0, 33).$acTL.substr($png, 33);
    }

    /**
     * The start of a WebP whose extended header says it is animated.
     */
    public static function movingWebp(): string
    {
        $vp8x = 'VP8X'.pack('V', 10)."\x02\x00\x00\x00".substr(pack('V', 19), 0, 3).substr(pack('V', 19), 0, 3);
        $body = 'WEBP'.$vp8x.'ANIM'.pack('V', 6).str_repeat("\x00", 6);

        return 'RIFF'.pack('V', strlen($body)).$body;
    }

    public static function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\n"
            ."trailer << /Root 1 0 R >>\n%%EOF\n";
    }

    public static function mp4(): string
    {
        return "\x00\x00\x00\x18ftypisom\x00\x00\x02\x00isomiso2".pack('N', 16).'mdat'.str_repeat("\x00", 8);
    }

    public static function webm(): string
    {
        return "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm";
    }

    public static function heic(): string
    {
        return "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic".str_repeat("\x00", 16);
    }

    public static function quickTime(): string
    {
        return "\x00\x00\x00\x14ftypqt  \x00\x00\x02\x00qt  ".str_repeat("\x00", 16);
    }

    public static function avif(): string
    {
        return "\x00\x00\x00\x1Cftypavif\x00\x00\x00\x00avifmif1miaf".str_repeat("\x00", 16);
    }

    /**
     * @param  callable(\GdImage): mixed  $encode
     */
    private static function draw(int $width, int $height, bool $seeThrough, callable $encode): string
    {
        $image = imagecreatetruecolor($width, $height);

        if ($seeThrough) {
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        } else {
            imagefill($image, 0, 0, imagecolorallocate($image, 145, 96, 165));
        }

        // A mark in the top-left corner, to see which way up a picture ends.
        imagefilledrectangle($image, 0, 0, max(0, intdiv($width, 4) - 1), max(0, intdiv($height, 4) - 1), imagecolorallocate($image, 255, 255, 255));

        ob_start();
        $encode($image);

        return (string) ob_get_clean();
    }
}
