<?php

namespace App\Media;

use App\Cms\Ids;
use App\Forms\FormFile;
use App\Models\PrivateFile;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The private store for files that are never public: certificate PDFs, and the CVs and attachments of forms. It is outside
 * the document root (data/storage/app/private/files/ on the host), and only signed-in admins get its files, through a
 * download that checks sign-in, the code step and the role.
 */
final class PrivateFiles
{
    public static function root(): string
    {
        $root = config('media.files_root');

        return is_string($root) && $root !== '' ? $root : storage_path('app/private/files');
    }

    public static function pathOf(PrivateFile $file): string
    {
        return self::root().'/'.$file->path;
    }

    /**
     * Copies a file into the store, judged by its content. A certificate must be a PDF.
     *
     * @param  'certificate'|'cv'|'attachment'  $purpose
     *
     * @throws RefusedFile
     */
    public function store(string $path, string $name, string $purpose, ?User $by = null): PrivateFile
    {
        $type = FileKind::detect($path);
        if ($purpose === 'certificate' && $type->kind !== Detected::PDF) {
            throw new RefusedFile("{$name} is not a PDF. A certificate must be a PDF.");
        }

        $file = new PrivateFile;
        $file->id = Ids::new();
        $base = Str::slug(pathinfo($name, PATHINFO_FILENAME)) ?: 'file';
        $file->path = "{$file->id}/{$base}.{$type->extension}";
        $file->purpose = $purpose;
        $file->name = mb_substr($name, 0, 200);
        $file->mime_type = $type->mimeType;
        $file->bytes = (int) filesize($path);
        $file->sha256 = (string) hash_file('sha256', $path);
        $file->created_by = $by?->id;

        File::ensureDirectoryExists(self::root().'/'.$file->id);
        File::copy($path, self::pathOf($file));
        $file->save();

        return $file;
    }

    /**
     * Keeps the CV or attachment of a form, which App\Forms\FormFile has judged already: PDF, DOC or DOCX. The name is
     * the cleaned name the visitor's file had; on disk it is only the id and the ending.
     *
     * @param  'cv'|'attachment'  $purpose
     */
    public function storeForm(string $path, string $name, string $purpose, string $ending): PrivateFile
    {
        $file = new PrivateFile;
        $file->id = Ids::new();
        $file->path = "{$file->id}/file.{$ending}";
        $file->purpose = $purpose;
        $file->name = mb_substr($name, 0, 200);
        $file->mime_type = FormFile::TYPES[$ending] ?? 'application/octet-stream';
        $file->bytes = (int) filesize($path);
        $file->sha256 = (string) hash_file('sha256', $path);

        File::ensureDirectoryExists(self::root().'/'.$file->id);
        File::copy($path, self::pathOf($file));
        $file->save();

        return $file;
    }
}
