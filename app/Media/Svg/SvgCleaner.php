<?php

namespace App\Media\Svg;

use App\Media\RefusedFile;
use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMXPath;
use enshrined\svgSanitize\Sanitizer;

/**
 * An SVG is a small program as well as a picture: it can hold scripts and load things from elsewhere. So it is read and
 * written again with only safe elements and attributes (docs/decisions.md, "Pictures and files"):
 * - enshrined/svg-sanitize keeps the elements and attributes of SvgTags and SvgAttributes;
 * - links may only point inside the picture, or be a picture written into it;
 * - styles may only point inside the picture; a style element that does more is refused, because leaving it out would
 *   change the colours without anyone noticing;
 * - the size comes from width and height in pixels or the viewBox, at most 20,000 each way.
 *
 * Anything that cannot be read is refused, never passed on.
 */
final class SvgCleaner
{
    public const UNREADABLE = 'This SVG cannot be read. Export it again, or save it as PNG and upload that.';

    private const MAX_SIZE = 20_000;

    /**
     * @return array{svg: string, width: int, height: int}
     */
    public static function clean(string $source): array
    {
        self::refuseUnsafeStyleElements($source);

        $sanitizer = new Sanitizer;
        $sanitizer->setAllowedTags(new SvgTags);
        $sanitizer->setAllowedAttrs(new SvgAttributes);
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->removeXMLTag(true);

        $clean = $sanitizer->sanitize($source);

        if (! is_string($clean) || trim($clean) === '') {
            throw new RefusedFile(self::UNREADABLE);
        }

        $document = new DOMDocument;

        if (! @$document->loadXML($clean, LIBXML_NONET)) {
            throw new RefusedFile(self::UNREADABLE);
        }

        $svg = $document->documentElement;

        if (! $svg instanceof DOMElement || $svg->localName !== 'svg') {
            throw new RefusedFile(self::UNREADABLE);
        }

        self::removeUnsafeParts($document);
        [$width, $height] = self::size($svg);

        $out = $document->saveXML($svg);

        if ($out === false) {
            throw new RefusedFile(self::UNREADABLE);
        }

        return ['svg' => $out, 'width' => $width, 'height' => $height];
    }

    /**
     * The sanitizer would quietly empty what a style element loads from elsewhere, so it is checked as uploaded.
     */
    private static function refuseUnsafeStyleElements(string $source): void
    {
        $document = new DOMDocument;

        if (trim($source) === '' || ! @$document->loadXML($source, LIBXML_NONET)) {
            throw new RefusedFile(self::UNREADABLE);
        }

        foreach ((new DOMXPath($document))->query('//*[local-name()="style"]') ?: [] as $style) {
            if ($style instanceof DOMElement && ! self::isSafeStyle($style->textContent)) {
                throw new RefusedFile(self::UNREADABLE);
            }
        }
    }

    private static function removeUnsafeParts(DOMDocument $document): void
    {
        $xpath = new DOMXPath($document);

        foreach ($xpath->query('//*') ?: [] as $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }

            if ($element->localName === 'style' && ! self::isSafeStyle($element->textContent)) {
                throw new RefusedFile(self::UNREADABLE);
            }

            /** @var list<DOMAttr> $attributes */
            $attributes = iterator_to_array($element->attributes ?? []);

            foreach ($attributes as $attribute) {
                $name = $attribute->localName;
                $value = $attribute->value;

                $unsafe = match (true) {
                    $name === 'href' => ! self::isSafeLink((string) $element->localName, $value),
                    $name === 'style' => ! self::isSafeStyle($value),
                    default => str_contains(strtolower($value), 'url(') && ! self::isSafeStyle($value),
                };

                if ($unsafe) {
                    $element->removeAttributeNode($attribute);
                }
            }
        }
    }

    /**
     * Styles may only point at parts of the same picture.
     */
    public static function isSafeStyle(string $text): bool
    {
        return preg_match('/[@\\\\<]|\/\/|expression|javascript:|image-set|src\s*\(/i', $text) !== 1
            && preg_match('/url\(\s*(?!["\']?#)/i', $text) !== 1;
    }

    private static function isSafeLink(string $element, string $value): bool
    {
        return preg_match('/^#\S+$/', $value) === 1
            || ($element === 'image' && preg_match('/^data:image\/(png|jpeg|webp|gif);base64,[A-Za-z0-9+\/=\s]+$/', $value) === 1);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function size(DOMElement $svg): array
    {
        $box = preg_split('/[\s,]+/', trim($svg->getAttribute('viewBox'))) ?: [];
        $box = count($box) === 4 && array_filter($box, 'is_numeric') === $box ? array_map('floatval', $box) : null;

        $width = self::pixels($svg->getAttribute('width')) ?: ($box[2] ?? 0.0);
        $height = self::pixels($svg->getAttribute('height')) ?: ($box[3] ?? 0.0);

        if (! ($width > 0 && $height > 0 && $width <= self::MAX_SIZE && $height <= self::MAX_SIZE)) {
            throw new RefusedFile(self::UNREADABLE);
        }

        if ($box === null) {
            $svg->setAttribute('viewBox', '0 0 '.self::number($width).' '.self::number($height));
        }

        $svg->setAttribute('width', self::number($width));
        $svg->setAttribute('height', self::number($height));

        return [max(1, (int) round($width)), max(1, (int) round($height))];
    }

    private static function pixels(string $value): float
    {
        return preg_match('/^\s*(\d*\.?\d+)(px)?\s*$/', $value, $match) === 1 ? (float) $match[1] : 0.0;
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
