<?php

namespace App\Models;

use App\Cms\Ids;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A file that is never public: a certificate PDF now, and from Phase 4 CVs and attachments. It lives in the private
 * store, outside the document root (App\Media\MediaFolders::privateRoot()), and only signed-in admins get it, as a
 * download that is never cached.
 *
 * @property string $id
 * @property string $purpose
 * @property string $name
 * @property string $mime_type
 * @property int $bytes
 * @property string $sha256
 * @property string $path
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PrivateFile extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $guarded = [];

    protected function casts(): array
    {
        return ['bytes' => 'integer'];
    }

    public function newUniqueId(): string
    {
        return Ids::new();
    }

    protected function isValidUniqueId(mixed $value): bool
    {
        return is_string($value) && Ids::isValid($value);
    }
}
