<?php

namespace App\Models;

use App\Media\Detected;
use App\Media\PictureMaker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One version of a file. Its public files live at /media/<id>/<version>/<name> and never change, so browsers keep them
 * for a year (docs/decisions.md, "Pictures and files").
 *
 * @property int $id
 * @property string $media_id
 * @property int $version
 * @property string $mime_type
 * @property int $bytes
 * @property int|null $width
 * @property int|null $height
 * @property string $sha256
 * @property string $public_name
 * @property string $extension
 * @property string|null $widths
 * @property string|null $original_path
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read Media $media
 */
class MediaVersion extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Media, $this>
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /**
     * The WebP widths of a picture, read from JSON in PHP.
     *
     * @return list<int>
     */
    public function pictureWidths(): array
    {
        $widths = json_decode($this->widths ?? '[]', true);

        return is_array($widths) ? array_values(array_filter($widths, 'is_int')) : [];
    }

    public function folder(): string
    {
        return "{$this->media_id}/{$this->version}";
    }

    /**
     * The public address of the file, or of a picture at one of its widths (the largest when none is given).
     */
    public function url(?int $width = null): string
    {
        return '/media/'.$this->folder().'/'.$this->fileName($width);
    }

    /**
     * @return list<string> the public files of this version, in its folder
     */
    public function publicFiles(): array
    {
        if ($this->isPicture()) {
            return array_map(fn (int $width): string => PictureMaker::fileName($this->public_name, $width), $this->pictureWidths());
        }

        return [$this->fileName()];
    }

    public function isPicture(): bool
    {
        return $this->media->kind === Detected::PICTURE;
    }

    private function fileName(?int $width = null): string
    {
        if (! $this->isPicture()) {
            return "{$this->public_name}.{$this->extension}";
        }

        $widths = $this->pictureWidths();
        $chosen = $width !== null && in_array($width, $widths, true) ? $width : ($widths[count($widths) - 1] ?? 0);

        return PictureMaker::fileName($this->public_name, $chosen);
    }
}
