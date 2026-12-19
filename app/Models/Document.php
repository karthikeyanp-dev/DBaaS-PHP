<?php

namespace App\Models;

use App\Cms\Documents;
use App\Cms\DocumentType;
use App\Cms\Ids;
use App\Cms\JsonContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A page, and later a service, policy, menu, site record or wording (BUILD-PLAN.md, "Database"). The editor changes the
 * draft by operations (app/Cms/Operations.php); only GoLive copies it to `published`, which is all visitors ever get.
 *
 * @property string $id
 * @property string $kind
 * @property string|null $draft_slug
 * @property string|null $live_slug
 * @property array<array-key, mixed> $draft
 * @property array<array-key, mixed>|null $published
 * @property int $schema_version
 * @property int $draft_version
 * @property int|null $published_version
 * @property int|null $changed_by
 * @property Carbon|null $changed_at
 * @property int|null $published_by
 * @property Carbon|null $published_at
 * @property Carbon|null $deleted_at
 * @property int|null $deleted_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Document extends Model
{
    use HasUlids;

    /** The address of the home page, drawn at "/". */
    public const string HOME = 'home';

    /** @var array<string, mixed> */
    protected $attributes = [
        'schema_version' => 1,
        'draft_version' => 1,
    ];

    /** @var list<string> the generated column is written by the database only */
    protected $guarded = ['live_slug_owner'];

    protected function casts(): array
    {
        return [
            'draft' => JsonContent::class,
            'published' => JsonContent::class,
            'schema_version' => 'integer',
            'draft_version' => 'integer',
            'published_version' => 'integer',
            'changed_at' => 'datetime',
            'published_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function newUniqueId(): string
    {
        return Ids::new();
    }

    protected function isValidUniqueId(mixed $value): bool
    {
        return is_string($value) && Ids::isValid($value);
    }

    public function type(): DocumentType
    {
        return Documents::get($this->kind);
    }

    /** True when visitors see exactly the draft: the content is compared, not version numbers. */
    public function isPublished(): bool
    {
        return $this->published !== null && JsonContent::same($this->draft, $this->published);
    }

    public function isLive(): bool
    {
        return $this->published !== null && $this->live_slug !== null && $this->deleted_at === null;
    }

    /** The name people know it by. */
    public function title(): string
    {
        $title = $this->draft['title'] ?? null;

        return is_string($title) && trim($title) !== '' ? $title : 'Untitled page';
    }

    /** The address a slug is drawn at: "/" for the home page. */
    public static function address(?string $slug): ?string
    {
        return match ($slug) {
            null => null,
            self::HOME => '/',
            default => '/'.$slug,
        };
    }

    /**
     * Live documents that visitors may get, at their live address.
     *
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereNull('deleted_at')->whereNotNull('published')->whereNotNull('live_slug');
    }
}
