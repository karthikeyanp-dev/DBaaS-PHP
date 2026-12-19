<?php

namespace App\Media;

use Illuminate\Support\Facades\File;

/**
 * Where files are kept. Public files are static files under media/ in the document root, outside every release; the
 * originals are in the private store, outside the web folder (BUILD-PLAN.md, "Folders on the cPanel host").
 */
final class MediaFolders
{
    /**
     * Rules for the public media folder, written by the website because the folder is not part of a release.
     */
    public const HTACCESS = <<<'APACHE'
        # Written by the website (app/Media/MediaFolders.php). Files here never change: a new version gets a new address.
        Options -Indexes -ExecCGI

        # Nothing whose name starts with a dot: this file, and the folders an upload is put together in.
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteRule (^|/)\. - [F]
        </IfModule>

        <FilesMatch "\.(?i:php[0-9]?|phtml|phar|pl|py|cgi|sh|htaccess)$">
            Require all denied
        </FilesMatch>

        <IfModule mod_mime.c>
            AddType image/webp .webp
            AddType image/svg+xml .svg
            AddType application/pdf .pdf
            AddType video/mp4 .mp4
            AddType video/webm .webm
        </IfModule>

        <IfModule mod_headers.c>
            Header set Cache-Control "public, max-age=31536000, immutable"
            Header set X-Content-Type-Options "nosniff"
            # Drawings get a much stricter content policy than the website: they can never run anything.
            <FilesMatch "\.svg$">
                Header set Content-Security-Policy "default-src 'none'; img-src data:; style-src 'unsafe-inline'; sandbox"
            </FilesMatch>
        </IfModule>

        APACHE;

    public static function publicRoot(): string
    {
        $root = config('media.public_root');

        return is_string($root) && $root !== '' ? $root : public_path('media');
    }

    public static function privateRoot(): string
    {
        $root = config('media.private_root');

        return is_string($root) && $root !== '' ? $root : storage_path('app/private/media');
    }

    public static function publicFolder(string $id, int $version): string
    {
        return self::publicRoot()."/{$id}/{$version}";
    }

    /**
     * Creates the public media folder with its rules, or writes the rules again if they were changed or removed.
     */
    public static function prepare(): void
    {
        File::ensureDirectoryExists(self::publicRoot());
        File::ensureDirectoryExists(self::privateRoot());

        $rules = self::publicRoot().'/.htaccess';

        if (! is_file($rules) || file_get_contents($rules) !== self::HTACCESS) {
            file_put_contents($rules, self::HTACCESS);
        }
    }
}
