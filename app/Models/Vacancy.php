<?php

namespace App\Models;

use App\Cms\JsonContent;
use Illuminate\Database\Eloquent\Builder;

/**
 * A role on the Careers page (app/Cms/Entries/Vacancy.php). Its status is draft, open or closed, and an open role is
 * shown until the end of its closing date in the United Kingdom, worked out when the page is read: nobody has to
 * publish for it to go (docs/decisions.md, "Lists, files and settings").
 *
 * @property string $key
 * @property string $title
 * @property string $department
 * @property string|null $location
 * @property string|null $type
 * @property string|null $summary
 * @property array<array-key, mixed>|null $responsibilities
 * @property array<array-key, mixed>|null $requirements
 * @property array<array-key, mixed>|null $description
 * @property string|null $closing_date
 */
class Vacancy extends Entry
{
    public const string KIND = 'vacancy';

    public const array STATUSES = ['draft' => 'Draft', 'open' => 'Open', 'closed' => 'Closed'];

    protected const array CONTENT = [
        'title' => 'title',
        'department' => 'department',
        'location' => 'location',
        'type' => 'type',
        'summary' => 'summary',
        'responsibilities' => 'responsibilities',
        'requirements' => 'requirements',
        'description' => 'description',
        'closingDate' => 'closing_date',
    ];

    protected const string SHOWN = 'open';

    protected $table = 'vacancies';

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'responsibilities' => JsonContent::class,
            'requirements' => JsonContent::class,
            'description' => JsonContent::class,
        ];
    }

    /** @param  string  $today  the day in the United Kingdom, such as 2026-12-20 (App\Support\UkDay) */
    public function isOpenOn(string $today): bool
    {
        return $this->isShown() && ($this->closing_date === null || $this->closing_date >= $today);
    }

    /**
     * Roles that are open on the given day, in the order of the list.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOpenOn(Builder $query, string $today): Builder
    {
        return $query->shown()->where(fn (Builder $query) => $query->whereNull('closing_date')->orWhere('closing_date', '>=', $today));
    }
}
