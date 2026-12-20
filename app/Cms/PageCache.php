<?php

namespace App\Cms;

use App\Http\Middleware\SecurityHeaders;
use App\Models\Document;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/**
 * Finished pages as files that Apache serves without starting PHP (BUILD-PLAN.md, architecture 5). The first visit after
 * an emptying draws the page and writes it here; public/.htaccess serves it to the next visitors:
 *
 *     /         page-cache/home.html
 *     /about    page-cache/pages/about.html
 *
 * No old page after an emptying: the cache has a generation number, kept with its lock outside the document root. A
 * render notes the number before it reads anything, writes a temporary file, and moves it into place under the lock only
 * when the number has not changed. Emptying takes the same lock, counts the number up and deletes every page. So a page
 * drawn just before a publish can never land in the cache after it.
 */
final class PageCache
{
    /**
     * Rules for the cache folder, written by the website because the folder is not part of a release. Pages here skip
     * PHP, so the rules send the same security headers as App\Http\Middleware\SecurityHeaders. Those depend on SITE_ENV,
     * so prepare() writes the rules again whenever they differ.
     */
    public static function rules(): string
    {
        $headers = SecurityHeaders::all();

        return implode("\n", [
            '# Written by the website (app/Cms/PageCache.php). Pages here are served by public/.htaccess at their own address.',
            'Options -Indexes -ExecCGI',
            '',
            '<IfModule mod_mime.c>',
            '    AddType "text/html; charset=UTF-8" .html',
            '</IfModule>',
            '',
            '<FilesMatch "^(?!.*\.html$)">',
            '    Require all denied',
            '</FilesMatch>',
            '',
            '<IfModule mod_headers.c>',
            "    # Visitors' browsers ask again each time, so a publish shows at once.",
            '    Header set Cache-Control "no-cache"',
            ...array_map(fn (string $name, string $value): string => "    Header set {$name} \"{$value}\"", array_keys($headers), $headers),
            '</IfModule>',
            '',
        ]);
    }

    public static function root(): string
    {
        $root = config('page-cache.root');

        return is_string($root) && $root !== '' ? $root : public_path('page-cache');
    }

    /** The file of the page at a live address ("home" is "/"), or null for an address the cache rule never serves. */
    public static function file(string $slug): ?string
    {
        if ($slug === Document::HOME) {
            return self::root().'/home.html';
        }

        return preg_match('/^[A-Za-z0-9_-]{1,200}$/', $slug) === 1 ? self::root()."/pages/{$slug}.html" : null;
    }

    /**
     * Whether a page may be kept: not one that changes by itself without a publish, which is a page with a job board
     * or a CV form, because a role closes at the end of its day, UK time (BUILD-PLAN.md, architecture 5).
     *
     * @param  array<array-key, mixed>  $content  the published page
     */
    public static function keeps(array $content): bool
    {
        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (! is_array($section) || ($section['hidden'] ?? false) === true) {
                continue;
            }
            if (($section['type'] ?? null) === 'jobBoard' || (($section['type'] ?? null) === 'form' && ($section['formType'] ?? null) === 'cv')) {
                return false;
            }
        }

        return true;
    }

    /** The number to note before a render reads anything. */
    public static function generation(): int
    {
        $number = @file_get_contents(self::stateFolder().'/generation');

        return is_string($number) && ctype_digit(trim($number)) ? (int) trim($number) : 0;
    }

    /**
     * Puts a finished page in place, if nothing was emptied since $generation was noted.
     *
     * @return bool whether it was stored
     */
    public static function store(string $slug, string $html, int $generation): bool
    {
        $file = self::file($slug);
        if ($file === null) {
            return false;
        }

        // A page that cannot be kept is still served: storing never stops a visitor's page.
        try {
            self::prepare();
            File::ensureDirectoryExists(dirname($file));
        } catch (Throwable $problem) {
            report($problem);

            return false;
        }

        $temporary = dirname($file).'/.writing-'.bin2hex(random_bytes(8));
        if (@file_put_contents($temporary, $html) !== strlen($html)) {
            @unlink($temporary);

            return false;
        }

        try {
            return self::locked(function () use ($temporary, $file, $generation): bool {
                if (self::generation() !== $generation || ! @rename($temporary, $file)) {
                    @unlink($temporary);

                    return false;
                }

                return true;
            });
        } catch (RuntimeException $problem) {
            // Emptying, which must never fail quietly, throws instead.
            @unlink($temporary);
            report($problem);

            return false;
        }
    }

    /** Deletes every cached page, so the next visit to each draws it afresh. GoLive calls this after every change. */
    public static function empty(): void
    {
        self::prepare();

        self::locked(function (): void {
            $state = self::stateFolder();
            $temporary = $state.'/generation.'.bin2hex(random_bytes(8));
            file_put_contents($temporary, (string) (self::generation() + 1));
            rename($temporary, $state.'/generation');

            // A render still writing one of the temporary files can no longer move it into place anyway.
            foreach ([...File::glob(self::root().'/home.html'), ...File::glob(self::root().'/.writing-*')] as $file) {
                @unlink($file);
            }
            File::deleteDirectory(self::root().'/pages');
        });
    }

    /** Creates the cache folder with its rules, or writes the rules again if they were changed or removed. */
    public static function prepare(): void
    {
        File::ensureDirectoryExists(self::root());
        File::ensureDirectoryExists(self::stateFolder());

        $rules = self::root().'/.htaccess';
        if (! is_file($rules) || file_get_contents($rules) !== self::rules()) {
            file_put_contents($rules, self::rules());
        }
    }

    private static function stateFolder(): string
    {
        $state = config('page-cache.state');

        return is_string($state) && $state !== '' ? $state : storage_path('framework/page-cache');
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private static function locked(callable $work): mixed
    {
        $lock = @fopen(self::stateFolder().'/lock', 'c');
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            throw new RuntimeException('The page cache could not be locked.');
        }

        try {
            return $work();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
