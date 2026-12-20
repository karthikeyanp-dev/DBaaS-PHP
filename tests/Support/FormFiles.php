<?php

namespace Tests\Support;

use ZipArchive;

/**
 * The files a form may be sent with, made on the spot: a PDF, an old Word file (a compound file with the streams asked
 * for) and a new one (a ZIP), each also in the shapes that must be refused.
 */
final class FormFiles
{
    public static function pdf(string $tail = "xref\n0 1\ntrailer\n<<>>\nstartxref\n9\n%%EOF\n"): string
    {
        return "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n".$tail;
    }

    /**
     * A compound file of 512-byte sectors: the header, one sector of the allocation table, one of the directory.
     *
     * @param  list<array{0: string, 1: int}>  $entries  name and type (1 storage, 2 stream) after the root entry
     */
    public static function doc(array $entries = [['WordDocument', 2], ['1Table', 2]]): string
    {
        $u32 = fn (int $value): string => pack('V', $value);

        $header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 16)
            .pack('v', 0x3E).pack('v', 3)."\xFE\xFF".pack('v', 9).pack('v', 6).str_repeat("\0", 6)
            .$u32(0)       // directory sectors (none counted in version 3)
            .$u32(1)       // sectors of the allocation table
            .$u32(1)       // the first sector of the directory
            .$u32(0)
            .$u32(4096)
            .$u32(0xFFFFFFFE).$u32(0)   // no small-sector table
            .$u32(0xFFFFFFFE).$u32(0);  // no extension of the allocation table
        $header .= $u32(0).str_repeat($u32(0xFFFFFFFF), 108);

        $table = $u32(0xFFFFFFFD).$u32(0xFFFFFFFE).str_repeat($u32(0xFFFFFFFF), 126);

        $entry = function (string $name, int $type): string {
            $utf16 = mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')."\0\0";

            return str_pad($utf16, 64, "\0").pack('v', strlen($utf16)).chr($type).chr(1)
                .pack('V', 0xFFFFFFFF).pack('V', 0xFFFFFFFF).pack('V', 0xFFFFFFFF)
                .str_repeat("\0", 16 + 4 + 16).pack('V', 0xFFFFFFFE).pack('V', 0).pack('V', 0);
        };
        $directory = $entry('Root Entry', 5);
        foreach (array_slice($entries, 0, 3) as [$name, $type]) {
            $directory .= $entry($name, $type);
        }

        return $header.$table.str_pad($directory, 512, "\0");
    }

    /** @param  array<string, string>  $files */
    public static function docx(array $files = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $files = $files ?: [
            '[Content_Types].xml' => '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>',
            'word/document.xml' => '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>',
        ];
        foreach ($files as $name => $bytes) {
            $zip->addFromString($name, $bytes);
        }
        $zip->close();
        $bytes = (string) file_get_contents($path);
        unlink($path);

        return $bytes;
    }
}
