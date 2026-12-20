<?php

namespace App\Models;

use App\Cms\DocumentType;
use App\Cms\Entries;
use App\Cms\Ids;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A list entry: a vacancy, certificate or logo (App\Cms\Entries). It changes the website when it is saved, so it has one
 * version, not a draft and a published copy. Its fields are columns named in snake_case after the fields of its
 * definition; content() gives them as the definition names them, and fill content with fillContent().
 *
 * Every entry has a status, a place in the list (sort_order, lowest first) and the bin (deleted_at).
 *
 * @property string $id
 * @property string $status
 * @property int $sort_order
 * @property int|null $changed_by
 * @property Carbon|null $deleted_at
 * @property int|null $deleted_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class Entry extends Model
{
    use HasUlids;

    /** The kind of entry, as App\Cms\Entries knows it. */
    public const string KIND = '';

    /** @var array<string, string> field of the definition => column */
    protected const array CONTENT = [];

    /** The status visitors see it with. */
    protected const string SHOWN = 'live';

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'sort_order' => 100];

    /** @var list<string> */
    protected $guarded = [];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'deleted_at' => 'datetime'];
    }

    public function newUniqueId(): string
    {
        return Ids::new();
    }

    protected function isValidUniqueId(mixed $value): bool
    {
        return is_string($value) && Ids::isValid($value);
    }

    public static function type(): DocumentType
    {
        return Entries::get(static::KIND);
    }

    /**
     * The fields as the definition names them. Empty fields are left out, as in documents.
     *
     * @return array<string, mixed>
     */
    public function content(): array
    {
        $content = ['id' => $this->id];
        foreach (static::CONTENT as $field => $column) {
            $value = $this->getAttribute($column);
            if ($value !== null && $value !== '' && $value !== []) {
                $content[$field] = $value;
            }
        }

        return $content;
    }

    /** @param  array<string, mixed>  $content  fields as the definition names them; those not given are emptied */
    public function fillContent(array $content): static
    {
        foreach (static::CONTENT as $field => $column) {
            $value = $content[$field] ?? null;
            $this->setAttribute($column, $value === '' || $value === [] ? null : $value);
        }

        return $this;
    }

    /** Whether visitors may see it: not in the bin, and of the status that shows. */
    public function isShown(): bool
    {
        return $this->deleted_at === null && $this->status === static::SHOWN;
    }

    /**
     * Entries visitors may see, in the order of the list.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeShown(Builder $query): Builder
    {
        return $query->whereNull('deleted_at')->where('status', static::SHOWN)->orderBy('sort_order')->orderBy('id');
    }
}
