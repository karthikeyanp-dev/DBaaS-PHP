<?php

namespace App\Models;

use App\Cms\Ids;
use App\Media\Detected;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A picture, drawing (SVG), PDF or video under "Pictures & files". Its id is a ULID like every content id, so content
 * points at it as {file: <id>}. Replacing it adds a version and keeps the id.
 *
 * @property string $id
 * @property string $kind
 * @property string $name
 * @property string $alt
 * @property string|null $caption
 * @property int $focal_x
 * @property int $focal_y
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MediaVersion|null $current
 */
class Media extends Model
{
    use HasUlids;

    protected $table = 'media';

    /** @var array<string, mixed> */
    protected $attributes = [
        'alt' => '',
        'focal_x' => 50,
        'focal_y' => 50,
    ];

    public function newUniqueId(): string
    {
        return Ids::new();
    }

    protected function isValidUniqueId(mixed $value): bool
    {
        return is_string($value) && Ids::isValid($value);
    }

    /**
     * @return HasMany<MediaVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(MediaVersion::class);
    }

    /**
     * The version shown on the website: the highest, because versions are only added.
     *
     * @return HasOne<MediaVersion, $this>
     */
    public function current(): HasOne
    {
        return $this->hasOne(MediaVersion::class)->latestOfMany('version');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            Detected::PICTURE => 'Picture',
            Detected::SVG => 'Drawing (SVG)',
            Detected::PDF => 'PDF',
            Detected::VIDEO => 'Video',
            default => 'File',
        };
    }
}
