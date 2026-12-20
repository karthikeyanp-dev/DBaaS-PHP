<?php

namespace App\Media;

use App\Cms\Ids;
use App\Media\Svg\SvgCleaner;
use App\Models\Media;
use App\Models\MediaVersion;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores an uploaded file under "Pictures & files" (docs/decisions.md, "Pictures and files"):
 * - judged by its content (FileKind), with the size limits of config/media.php;
 * - the same file is stored only once: uploading it again gives back the one already there. Uploads of the same bytes
 *   take turns (a lock per content hash), so two at once cannot both find nothing and both store it;
 * - pictures become WebP widths (PictureMaker) and drawings are cleaned (SvgCleaner); both keep their original in the
 *   private store, because a photo can hold the place where it was taken;
 * - PDFs and videos are public as they were uploaded.
 *
 * Everything is written into a folder of its own first and moved into place at the end, so a refused or failed upload
 * leaves nothing behind.
 */
final class MediaLibrary
{
    private const string LOCK_PREFIX = 'media-upload:';

    /**
     * @param  array{alt?: string, caption?: string|null}  $details
     */
    public function store(string $path, string $clientName, array $details = [], ?User $by = null): StoredFile
    {
        $type = FileKind::detect($path);
        $bytes = (int) filesize($path);
        $this->checkWeight($type, $bytes);

        $sha256 = (string) hash_file('sha256', $path);

        // The same bytes are stored one at a time: the look for "already there" and the write that follows are one step.
        // Without this, two uploads at once both find nothing and make two files. A hash cannot be unique in the
        // database, because an old version of a replaced file keeps its hash and may be uploaded again as a new file.
        // Whatever later replaces a file's current version must take this same lock.
        $lock = Cache::lock(self::LOCK_PREFIX.$sha256, self::lockHold());

        try {
            $lock->block(self::lockWait());
        } catch (LockTimeoutException) {
            throw new RefusedFile('This file is being uploaded just now. Wait a minute, then look in Pictures & files before you try again.');
        }

        try {
            if (($existing = $this->findCurrent($sha256)) !== null) {
                return new StoredFile($existing, alreadyThere: true);
            }

            return $this->write($path, $clientName, $details, $by, $type, $bytes, $sha256);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{alt?: string, caption?: string|null}  $details
     */
    private function write(string $path, string $clientName, array $details, ?User $by, Detected $type, int $bytes, string $sha256): StoredFile
    {
        MediaFolders::prepare();

        $id = Ids::new();
        $version = 1;
        $name = self::publicName($clientName, $type);
        $incoming = MediaFolders::publicRoot().'/.incoming-'.Str::random(16);
        $original = null;

        File::ensureDirectoryExists($incoming);

        try {
            $made = match ($type->kind) {
                Detected::PICTURE => PictureMaker::make($path, $type, $incoming, $name),
                Detected::SVG => $this->writeSvg($path, $incoming, $name),
                default => $this->copyAsUploaded($path, $type, $incoming, $name),
            };

            if (in_array($type->kind, [Detected::PICTURE, Detected::SVG], true)) {
                $original = "{$id}/{$version}/original.{$type->extension}";
                File::ensureDirectoryExists(dirname(MediaFolders::privateRoot().'/'.$original));
                File::copy($path, MediaFolders::privateRoot().'/'.$original);
            }

            File::ensureDirectoryExists(dirname(MediaFolders::publicFolder($id, $version)));

            if (! rename($incoming, MediaFolders::publicFolder($id, $version))) {
                throw new \RuntimeException('The files could not be moved into place.');
            }

            $media = DB::transaction(function () use ($id, $version, $type, $clientName, $details, $by, $bytes, $sha256, $name, $made, $original): Media {
                $media = new Media;
                $media->id = $id;
                $media->kind = $type->kind;
                $media->name = self::displayName($clientName, $type);
                $media->alt = trim((string) ($details['alt'] ?? ''));
                $media->caption = isset($details['caption']) && trim($details['caption']) !== '' ? trim($details['caption']) : null;
                $media->created_by = $by?->id;
                $media->updated_by = $by?->id;
                $media->save();

                $row = new MediaVersion;
                $row->media_id = $id;
                $row->version = $version;
                $row->mime_type = $type->mimeType;
                $row->bytes = $bytes;
                $row->width = $made['width'];
                $row->height = $made['height'];
                $row->sha256 = $sha256;
                $row->public_name = $name;
                $row->extension = $type->kind === Detected::PICTURE ? 'webp' : $type->extension;
                $row->widths = isset($made['widths']) ? json_encode($made['widths'], JSON_THROW_ON_ERROR) : null;
                $row->original_path = $original;
                $row->created_by = $by?->id;
                $row->save();

                return $media;
            });
        } catch (Throwable $exception) {
            File::deleteDirectory($incoming);
            File::deleteDirectory(MediaFolders::publicFolder($id, $version));

            if ($original !== null) {
                File::deleteDirectory(MediaFolders::privateRoot().'/'.$id);
            }

            throw $exception;
        }

        return new StoredFile($media, alreadyThere: false);
    }

    /** How long a second upload of the same file waits for the first (config/media.php). */
    private static function lockWait(): int
    {
        $seconds = config('media.lock_wait');

        return is_int($seconds) && $seconds >= 0 ? $seconds : 60;
    }

    /** After this many seconds a lock left behind by a request that died frees itself (config/media.php). */
    private static function lockHold(): int
    {
        $seconds = config('media.lock_hold');

        return is_int($seconds) && $seconds > 0 ? $seconds : 120;
    }

    private function checkWeight(Detected $type, int $bytes): void
    {
        $limit = config("media.max_bytes.{$type->kind}");
        $limit = is_int($limit) ? $limit : 25 * 1024 * 1024;

        if ($bytes > $limit) {
            $megabytes = (int) round($limit / 1024 / 1024);

            throw new RefusedFile(match ($type->kind) {
                Detected::VIDEO => "This video is larger than {$megabytes} MB. Make it shorter or smaller and upload that.",
                Detected::PDF => "This PDF is larger than {$megabytes} MB. Save a smaller copy and upload that.",
                default => "This picture is larger than {$megabytes} MB. Make it smaller and upload that.",
            });
        }
    }

    private function findCurrent(string $sha256): ?Media
    {
        foreach (MediaVersion::query()->where('sha256', $sha256)->with('media.current')->get() as $version) {
            if ($version->media->current?->is($version)) {
                return $version->media;
            }
        }

        return null;
    }

    /**
     * @return array{width: int, height: int}
     */
    private function writeSvg(string $path, string $folder, string $name): array
    {
        $clean = SvgCleaner::clean((string) file_get_contents($path));
        file_put_contents("{$folder}/{$name}.svg", $clean['svg']);

        return ['width' => $clean['width'], 'height' => $clean['height']];
    }

    /**
     * @return array{width: null, height: null}
     */
    private function copyAsUploaded(string $path, Detected $type, string $folder, string $name): array
    {
        File::copy($path, "{$folder}/{$name}.{$type->extension}");

        return ['width' => null, 'height' => null];
    }

    /**
     * The name in the public address: plain lower-case letters, digits and dashes, from the uploaded file's name.
     */
    public static function publicName(string $clientName, Detected $type): string
    {
        $slug = Str::limit(Str::slug(pathinfo($clientName, PATHINFO_FILENAME)), 80, '');
        $slug = trim($slug, '-');

        if ($slug !== '') {
            return $slug;
        }

        return match ($type->kind) {
            Detected::PICTURE => 'picture',
            Detected::SVG => 'drawing',
            Detected::PDF => 'document',
            default => 'video',
        };
    }

    /**
     * The name shown in "Pictures & files": the uploaded file's name, with the extension that matches its content.
     */
    private static function displayName(string $clientName, Detected $type): string
    {
        $base = trim(pathinfo($clientName, PATHINFO_FILENAME));

        return Str::limit($base === '' ? self::publicName($clientName, $type) : $base, 180, '').'.'.$type->extension;
    }
}
