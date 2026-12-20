<?php

namespace App\Models;

use App\Cms\JsonContent;

/**
 * A client, partner or government framework logo (app/Cms/Entries/Logo.php). Draft or live.
 *
 * @property string $title
 * @property string $kind
 * @property array<array-key, mixed>|null $image
 */
class Logo extends Entry
{
    public const string KIND = 'logo';

    public const array STATUSES = ['draft' => 'Draft', 'live' => 'Live'];

    protected const array CONTENT = [
        'title' => 'title',
        'kind' => 'kind',
        'image' => 'image',
    ];

    protected $table = 'logos';

    protected function casts(): array
    {
        return [...parent::casts(), 'image' => JsonContent::class];
    }
}
