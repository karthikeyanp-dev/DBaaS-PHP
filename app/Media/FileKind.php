<?php

namespace App\Media;

/**
 * Tells what a file is from its first bytes, never from its name (docs/decisions.md, "Pictures and files"). Allowed:
 * JPEG, PNG, WebP, GIF, AVIF, SVG, PDF, MP4 and WebM. HEIC and QuickTime are refused with a message that says what to do.
 */
final class FileKind
{
    public const UNKNOWN = 'This kind of file does not work here. Use a picture (JPEG, PNG, WebP, GIF, AVIF or SVG), a PDF '
        .'or a video (MP4 or WebM).';

    public const HEIC = 'This is a HEIC picture from a phone, which browsers cannot show. Save it as JPEG and upload that.';

    public const QUICKTIME = 'This is a QuickTime video, which many browsers cannot play. Save it as MP4 and upload that.';

    public const NO_AVIF = 'This website cannot read AVIF pictures on this server. Save it as JPEG or PNG and upload that.';

    public static function detect(string $path): Detected
    {
        $head = is_file($path) && is_readable($path) ? @file_get_contents($path, false, null, 0, 4096) : false;

        if ($head === false) {
            throw new \RuntimeException('The uploaded file cannot be read.');
        }

        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return new Detected(Detected::PICTURE, 'image/jpeg', 'jpg');
        }

        if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
            return new Detected(Detected::PICTURE, 'image/png', 'png', drawing: true);
        }

        if (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
            return new Detected(Detected::PICTURE, 'image/gif', 'gif', drawing: true);
        }

        if (str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
            return new Detected(Detected::PICTURE, 'image/webp', 'webp', drawing: self::isWebpDrawing($head));
        }

        if (str_starts_with($head, '%PDF-')) {
            return new Detected(Detected::PDF, 'application/pdf', 'pdf');
        }

        if (str_starts_with($head, "\x1A\x45\xDF\xA3") && str_contains($head, 'webm')) {
            return new Detected(Detected::VIDEO, 'video/webm', 'webm');
        }

        if (substr($head, 4, 4) === 'ftyp') {
            return self::isoMedia($head);
        }

        if (self::looksLikeSvg($head)) {
            return new Detected(Detected::SVG, 'image/svg+xml', 'svg', drawing: true);
        }

        throw new RefusedFile(self::UNKNOWN);
    }

    /**
     * MP4, AVIF, HEIC and QuickTime all start with an "ftyp" box that names the brands the file follows.
     */
    private static function isoMedia(string $head): Detected
    {
        $size = unpack('N', substr($head, 0, 4));
        $length = is_array($size) && is_int($size[1]) ? min(max($size[1], 16), strlen($head)) : 16;
        $major = substr($head, 8, 4);
        $brands = [$major];

        for ($offset = 16; $offset + 4 <= $length; $offset += 4) {
            $brands[] = substr($head, $offset, 4);
        }

        if (array_intersect($brands, ['avif', 'avis']) !== []) {
            if (! self::canReadAvif()) {
                throw new RefusedFile(self::NO_AVIF);
            }

            return new Detected(Detected::PICTURE, 'image/avif', 'avif');
        }

        if (str_starts_with($major, 'hei') || str_starts_with($major, 'hev') || in_array($major, ['mif1', 'msf1'], true)) {
            throw new RefusedFile(self::HEIC);
        }

        if ($major === 'qt  ') {
            throw new RefusedFile(self::QUICKTIME);
        }

        if (str_starts_with($major, 'iso') || str_starts_with($major, 'mp4')
            || in_array($major, ['avc1', 'M4V ', 'dash', 'MSNV'], true)) {
            return new Detected(Detected::VIDEO, 'video/mp4', 'mp4');
        }

        throw new RefusedFile(self::UNKNOWN);
    }

    /**
     * A lossless WebP, or one with see-through parts, is a drawing rather than a photo.
     */
    private static function isWebpDrawing(string $head): bool
    {
        $chunk = substr($head, 12, 4);

        if ($chunk === 'VP8L') {
            return true;
        }

        return $chunk === 'VP8X' && (ord($head[20] ?? "\0") & 0x10) !== 0;
    }

    private static function looksLikeSvg(string $head): bool
    {
        $text = str_starts_with($head, "\xEF\xBB\xBF") ? substr($head, 3) : $head;

        return preg_match(
            '/^\s*(?:<\?xml[^>]*\?>\s*)?(?:<!--.*?-->\s*)*(?:<!DOCTYPE[^>\[]*(?:\[[^\]]*\])?\s*>\s*)?(?:<!--.*?-->\s*)*<svg[\s>]/is',
            $text,
        ) === 1;
    }

    public static function canReadAvif(): bool
    {
        return function_exists('imagecreatefromavif') && (bool) (gd_info()['AVIF Support'] ?? false);
    }

    /**
     * A picture with more than one frame: an animated GIF is found when it is read; an animated PNG or WebP here.
     */
    public static function isMovingPicture(string $path, Detected $type): bool
    {
        if ($type->mimeType === 'image/webp') {
            $head = (string) @file_get_contents($path, false, null, 0, 64);

            return substr($head, 12, 4) === 'VP8X' && (ord($head[20] ?? "\0") & 0x02) !== 0;
        }

        if ($type->mimeType === 'image/png') {
            // An animated PNG names its frames in an acTL chunk before the picture data.
            $start = (string) @file_get_contents($path, false, null, 0, 1024 * 1024);
            $animation = strpos($start, 'acTL');
            $data = strpos($start, 'IDAT');

            return $animation !== false && ($data === false || $animation < $data);
        }

        return false;
    }
}
