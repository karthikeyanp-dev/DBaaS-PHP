<?php

namespace App\Forms;

use ZipArchive;

/**
 * The file of a form, a CV or an attachment (docs/site-behaviour.md, "Files"): PDF, DOC or DOCX, 5 MB at most, judged by
 * its content, which must match its ending. Word files with macros are refused, old ones as well as new ones, because
 * opening one can run a program.
 *
 * - PDF: starts with %PDF- and has xref and %%EOF in its last 1,024 bytes.
 * - DOC: a compound file (the old Office format, a small file system of its own) whose directory has a WordDocument
 *   stream, so not an old Excel or PowerPoint file, and no _VBA_PROJECT (macros). The directory is read the way the
 *   format lays it out (header, allocation table, directory chain), not by searching the bytes.
 * - DOCX: a ZIP, read by ZipArchive, with [Content_Types].xml and word/document.xml and without vbaProject.bin.
 */
final class FormFile
{
    public const int MAX_BYTES = 5 * 1024 * 1024;

    public const int MAX_MEGABYTES = 5;

    /** @var array<string, string> the ending and the type it is sent with */
    public const array TYPES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /** The ending the name says, if it is one of ours. */
    public static function endingOf(string $name): ?string
    {
        $ending = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return array_key_exists($ending, self::TYPES) ? $ending : null;
    }

    /** Whether the content is what the ending says. */
    public static function matches(string $path, string $ending): bool
    {
        return match ($ending) {
            'pdf' => self::isPdf($path),
            'doc' => self::isDoc($path),
            'docx' => self::isDocx($path),
            default => false,
        };
    }

    /**
     * The name to show and to save under: no folder, nothing Windows refuses, none of the signs that turn the direction
     * of reading (they can make "fdp.exe" look like "exe.pdf"), 100 characters at most with its ending.
     */
    public static function cleanName(string $name, string $ending): string
    {
        $base = preg_replace('#^.*[\\\\/]#u', '', $name) ?? '';
        $base = mb_substr($base, 0, max(0, mb_strlen($base) - strlen($ending) - 1));
        $base = preg_replace('/[\p{Cc}\p{Cf}:*?"<>|\\\\\/]/u', '', $base) ?? '';
        $base = preg_replace('/\s+/u', ' ', $base) ?? '';
        $base = preg_replace('/^[ .]+|[ .]+$/u', '', $base) ?? '';
        $base = mb_substr($base, 0, 99 - strlen($ending));

        return ($base === '' ? 'file' : $base).'.'.$ending;
    }

    private static function isPdf(string $path): bool
    {
        $size = (int) @filesize($path);
        $head = @file_get_contents($path, false, null, 0, 5);
        $tail = @file_get_contents($path, false, null, max(0, $size - 1024));

        return $head === '%PDF-' && is_string($tail) && str_contains($tail, 'xref') && str_contains($tail, '%%EOF');
    }

    private static function isDoc(string $path): bool
    {
        $entries = CompoundFile::names((string) @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1));
        if ($entries === null) {
            return false;
        }

        // Names in a compound file do not differ by capitals.
        $streams = $all = [];
        foreach ($entries as $entry) {
            $all[] = mb_strtolower($entry['name']);
            if ($entry['type'] === CompoundFile::STREAM) {
                $streams[] = mb_strtolower($entry['name']);
            }
        }

        return in_array('worddocument', $streams, true) && ! in_array('_vba_project', $all, true);
    }

    private static function isDocx(string $path): bool
    {
        if (@file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            return false;
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }
        try {
            $names = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                if (is_string($name)) {
                    $names[] = $name;
                }
            }
        } finally {
            $zip->close();
        }

        return in_array('[Content_Types].xml', $names, true)
            // Word itself sometimes numbers it.
            && array_filter($names, fn (string $name): bool => preg_match('#^word/document\d*\.xml$#', $name) === 1) !== []
            && array_filter($names, fn (string $name): bool => preg_match('#vbaProject\.bin$#i', $name) === 1) === [];
    }
}
