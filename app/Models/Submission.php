<?php

namespace App\Models;

use App\Cms\Ids;
use App\Cms\JsonContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One form a visitor sent: an enquiry, a quote request, a certificate request or a CV (docs/site-behaviour.md, "What an
 * enquiry stores"). The answers are kept in the words the visitor saw. Only signed-in admins see it
 * (App\Policies\SubmissionPolicy).
 *
 * @property string $id
 * @property string $kind
 * @property string $status
 * @property string $name
 * @property string $email
 * @property list<array{field: string, label: string, value: string|list<string>}> $answers
 * @property string|null $ticked_words
 * @property string|null $ticked_means
 * @property string|null $private_file_id
 * @property string|null $page
 * @property string|null $notes
 * @property int $notes_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PrivateFile|null $file
 * @property-read Collection<int, Delivery> $deliveries
 */
class Submission extends Model
{
    use HasUlids;

    /** What each kind of form is called in the admin. */
    public const array KINDS = [
        'contact' => 'Contact',
        'quote' => 'Quote',
        'certificate-request' => 'Certificate request',
        'cv' => 'CV',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'new',
        'notes_version' => 0,
    ];

    /** @var list<string> */
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'answers' => JsonContent::class,
            'notes_version' => 'integer',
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

    /** @return BelongsTo<PrivateFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(PrivateFile::class, 'private_file_id');
    }

    /** @return HasMany<Delivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class)->orderBy('id');
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }
}
