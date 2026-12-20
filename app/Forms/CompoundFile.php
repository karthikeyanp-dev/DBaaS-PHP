<?php

namespace App\Forms;

/**
 * Reads the directory of a compound file, the container of old Word, Excel and PowerPoint files ([MS-CFB]): a small
 * file system with its own sectors, an allocation table that chains them, and a directory of 128-byte entries. Only
 * the names and kinds of the entries are read, never their content.
 *
 * Every chain is followed at most as many steps as the file has sectors, so a damaged or hostile file cannot make it
 * loop. Anything that does not add up gives null: the file is then not a compound file.
 */
final class CompoundFile
{
    public const int STORAGE = 1;

    public const int STREAM = 2;

    public const int ROOT = 5;

    private const string SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    /** Free, end of a chain, a sector of the allocation table, a sector of its extension. */
    private const int END_OF_CHAIN = 0xFFFFFFFE;

    private const int LAST_SECTOR = 0xFFFFFFFA;

    /**
     * The entries of the directory, or null when this is not a compound file.
     *
     * @return list<array{name: string, type: int}>|null
     */
    public static function names(string $bytes): ?array
    {
        if (strlen($bytes) < 512 || ! str_starts_with($bytes, self::SIGNATURE) || substr($bytes, 0x1C, 2) !== "\xFE\xFF") {
            return null;
        }

        $shift = self::u16($bytes, 0x1E);
        if (! in_array($shift, [9, 12], true)) {
            return null;
        }
        $size = 1 << $shift;
        $sectors = intdiv(strlen($bytes) - $size, $size) + (((strlen($bytes) - $size) % $size) > 0 ? 1 : 0);
        if ($sectors < 1) {
            return null;
        }

        $table = self::allocationTable($bytes, $size, $sectors);
        if ($table === null) {
            return null;
        }

        $directory = '';
        $sector = self::u32($bytes, 0x30);
        for ($steps = 0; $sector !== self::END_OF_CHAIN; $steps++) {
            if ($steps >= $sectors || $sector > self::LAST_SECTOR || $sector >= $sectors || ! isset($table[$sector])) {
                return null;
            }
            $directory .= substr($bytes, ($sector + 1) * $size, $size);
            $sector = $table[$sector];
        }

        $entries = [];
        for ($at = 0; $at + 128 <= strlen($directory); $at += 128) {
            $type = ord($directory[$at + 66]);
            $length = self::u16($directory, $at + 64);
            if (! in_array($type, [self::STORAGE, self::STREAM, self::ROOT], true) || $length < 2 || $length > 64 || $length % 2 !== 0) {
                continue;
            }
            $name = mb_convert_encoding(substr($directory, $at, $length - 2), 'UTF-8', 'UTF-16LE');
            $entries[] = ['name' => $name, 'type' => $type];
        }

        return $entries === [] ? null : $entries;
    }

    /**
     * The allocation table: for each sector, the next one of its chain. Its own sectors are listed in the header (the
     * first 109) and then in a chain of extension sectors.
     *
     * @return array<int, int>|null
     */
    private static function allocationTable(string $bytes, int $size, int $sectors): ?array
    {
        $count = self::u32($bytes, 0x2C);
        if ($count < 1 || $count > $sectors) {
            return null;
        }

        $places = [];
        for ($index = 0; $index < 109 && count($places) < $count; $index++) {
            $places[] = self::u32($bytes, 0x4C + 4 * $index);
        }

        $extension = self::u32($bytes, 0x44);
        $perSector = intdiv($size, 4);
        for ($steps = 0; count($places) < $count; $steps++) {
            if ($steps >= $sectors || $extension > self::LAST_SECTOR || $extension >= $sectors) {
                return null;
            }
            $start = ($extension + 1) * $size;
            for ($index = 0; $index < $perSector - 1 && count($places) < $count; $index++) {
                $places[] = self::u32($bytes, $start + 4 * $index);
            }
            $extension = self::u32($bytes, $start + 4 * ($perSector - 1));
        }

        $table = [];
        foreach ($places as $place) {
            if ($place > self::LAST_SECTOR || $place >= $sectors) {
                return null;
            }
            $start = ($place + 1) * $size;
            for ($index = 0; $index < $perSector; $index++) {
                $table[] = self::u32($bytes, $start + 4 * $index);
            }
        }

        return $table;
    }

    private static function u16(string $bytes, int $at): int
    {
        $value = unpack('v', substr($bytes, $at, 2) ?: '');

        return is_array($value) && is_int($value[1] ?? null) ? $value[1] : 0;
    }

    private static function u32(string $bytes, int $at): int
    {
        $value = unpack('V', str_pad(substr($bytes, $at, 4), 4, "\xFF"));

        return is_array($value) && is_int($value[1] ?? null) ? $value[1] : self::END_OF_CHAIN;
    }
}
