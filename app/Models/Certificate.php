<?php

namespace App\Models;

use App\Cms\JsonContent;

/**
 * An ISO standard, security accreditation or commitment (app/Cms/Entries/Certificate.php). Draft or live. The
 * certificate PDF is a private file, kept for sending verified copies and never shown publicly.
 *
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $standard_code
 * @property string $kind
 * @property array<array-key, mixed>|null $badge
 * @property string|null $certificate_file_id
 * @property string|null $issuer
 * @property string|null $summary
 * @property string|null $valid_until
 */
class Certificate extends Entry
{
    public const string KIND = 'certificate';

    public const array STATUSES = ['draft' => 'Draft', 'live' => 'Live'];

    protected const array CONTENT = [
        'title' => 'title',
        'subtitle' => 'subtitle',
        'standardCode' => 'standard_code',
        'kind' => 'kind',
        'badge' => 'badge',
        'issuer' => 'issuer',
        'summary' => 'summary',
        'validUntil' => 'valid_until',
    ];

    protected $table = 'certificates';

    protected function casts(): array
    {
        return [...parent::casts(), 'badge' => JsonContent::class];
    }
}
